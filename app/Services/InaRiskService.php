<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Membaca indeks bahaya InaRISK BNPB di satu titik koordinat dan
 * menurunkan zona rumah (Merah/Kuning/Hijau) dari indeks tersebut.
 */
class InaRiskService
{
    /**
     * Indeks bahaya (0–1) di titik lat/lng untuk satu layer.
     * Mengembalikan null bila titik berada di luar area bahaya (NoData).
     *
     * @throws RuntimeException bila server InaRISK gagal / timeout (hasil gagal tidak di-cache)
     */
    public function indeksDi(string $layerId, float $lat, float $lng): ?float
    {
        $layer = config("inarisk.layers.$layerId");
        if (!$layer) {
            throw new RuntimeException("Layer InaRISK '$layerId' tidak dikenal.");
        }

        // ±11 m per 4 desimal — titik berdekatan memakai hasil yang sama.
        $key = sprintf('inarisk:%s:%.4f:%.4f', $layerId, $lat, $lng);

        $hasil = Cache::remember($key, now()->addDays(30), function () use ($layer, $lat, $lng) {
            return ['nilai' => $this->identify($layer['indeks'], $lat, $lng)];
        });

        return $hasil['nilai'];
    }

    public function levelDari(?float $indeks): ?string
    {
        if ($indeks === null) return null;
        if ($indeks > config('inarisk.batas_tinggi')) return 'tinggi';
        if ($indeks > config('inarisk.batas_sedang')) return 'sedang';
        return 'rendah';
    }

    public function zonaDari(?string $level): string
    {
        switch ($level) {
            case 'tinggi': return 'Merah';
            case 'sedang': return 'Kuning';
            default:       return 'Hijau'; // rendah / di luar area bahaya
        }
    }

    /**
     * Hitung & simpan zona satu rumah dari koordinatnya.
     *
     * @return array{id:int, zona:?string, indeks:?float, level:?string}
     * @throws RuntimeException bila server InaRISK gagal
     */
    public function perbaruiZonaRumah(int $idRumah): array
    {
        $rumah = DB::table('rumah')->where('id_rumah', $idRumah)->first(['id_rumah', 'latitude', 'longitude']);
        if (!$rumah) {
            throw new RuntimeException("Rumah #$idRumah tidak ditemukan.");
        }
        if (!is_numeric($rumah->latitude) || !is_numeric($rumah->longitude)) {
            return ['id' => $idRumah, 'zona' => null, 'indeks' => null, 'level' => null];
        }

        $indeks = $this->indeksDi(config('inarisk.zona_layer'), (float) $rumah->latitude, (float) $rumah->longitude);
        $level  = $this->levelDari($indeks);
        $zona   = $this->zonaDari($level);

        DB::table('rumah')->where('id_rumah', $idRumah)->update([
            'status_zona_tsunami' => $zona,
            'indeks_bahaya'       => $indeks,
            'zona_dianalisis_at'  => now(),
        ]);

        return ['id' => $idRumah, 'zona' => $zona, 'indeks' => $indeks, 'level' => $level];
    }

    /**
     * Hitung & simpan indeks SEMUA jenis bahaya untuk satu rumah (tabel rumah_bahaya).
     * Layer yang belum ada di cache diminta sekaligus secara paralel. Layer yang gagal dilewati
     * dan akan dicoba lagi pada analisis berikutnya. Hasil layer 'multi' juga memperbarui zona rumah.
     *
     * @return array{id:int, berhasil:int, gagal:string[]}
     */
    public function perbaruiSemuaBahaya(int $idRumah): array
    {
        $rumah = DB::table('rumah')->where('id_rumah', $idRumah)->first(['id_rumah', 'latitude', 'longitude']);
        if (!$rumah) {
            throw new RuntimeException("Rumah #$idRumah tidak ditemukan.");
        }
        if (!is_numeric($rumah->latitude) || !is_numeric($rumah->longitude)) {
            return ['id' => $idRumah, 'berhasil' => 0, 'gagal' => []];
        }
        [$lat, $lng] = [(float) $rumah->latitude, (float) $rumah->longitude];

        $nilai = [];
        $diminta = [];
        foreach (config('inarisk.layers') as $id => $layer) {
            $cache = Cache::get(sprintf('inarisk:%s:%.4f:%.4f', $id, $lat, $lng));
            if (is_array($cache) && array_key_exists('nilai', $cache)) {
                $nilai[$id] = $cache['nilai'];
            } else {
                $diminta[$id] = $layer['indeks'];
            }
        }

        $gagal = [];
        if ($diminta) {
            $respons = Http::pool(function ($pool) use ($diminta, $lat, $lng) {
                foreach ($diminta as $id => $service) {
                    $pool->as($id)->timeout(config('inarisk.timeout'))->get($this->urlIdentify($service), $this->paramIdentify($lat, $lng));
                }
            });
            foreach ($diminta as $id => $service) {
                try {
                    $res = $respons[$id] ?? null;
                    if (!$res instanceof \Illuminate\Http\Client\Response) {
                        throw new RuntimeException('tidak merespons');
                    }
                    $nilai[$id] = $this->bacaNilai($res->json());
                    Cache::put(sprintf('inarisk:%s:%.4f:%.4f', $id, $lat, $lng), ['nilai' => $nilai[$id]], now()->addDays(30));
                } catch (\Throwable $e) {
                    $gagal[] = $id;
                }
            }
        }

        $sekarang = now();
        foreach ($nilai as $id => $indeks) {
            DB::table('rumah_bahaya')->updateOrInsert(
                ['id_rumah' => $idRumah, 'layer' => $id],
                ['indeks' => $indeks, 'level' => $this->levelDari($indeks), 'dianalisis_at' => $sekarang]
            );
        }

        $layerZona = config('inarisk.zona_layer');
        if (array_key_exists($layerZona, $nilai)) {
            DB::table('rumah')->where('id_rumah', $idRumah)->update([
                'status_zona_tsunami' => $this->zonaDari($this->levelDari($nilai[$layerZona])),
                'indeks_bahaya'       => $nilai[$layerZona],
                'zona_dianalisis_at'  => $sekarang,
            ]);
        }

        if ($diminta && count($gagal) === count($diminta) && !$nilai) {
            throw new RuntimeException('Server InaRISK BNPB sedang sibuk.');
        }

        return ['id' => $idRumah, 'berhasil' => count($nilai), 'gagal' => $gagal];
    }

    private function urlIdentify(string $service): string
    {
        return rtrim(config('inarisk.base_url'), '/') . "/$service/ImageServer/identify";
    }

    private function paramIdentify(float $lat, float $lng): array
    {
        return [
            'geometry'           => json_encode(['x' => $lng, 'y' => $lat, 'spatialReference' => ['wkid' => 4326]]),
            'geometryType'       => 'esriGeometryPoint',
            'returnGeometry'     => 'false',
            'returnCatalogItems' => 'false',
            'f'                  => 'json',
        ];
    }

    /** Nilai indeks dari respons identify; null = di luar area bahaya (NoData). */
    private function bacaNilai($json): ?float
    {
        if (!is_array($json) || isset($json['error']) || !array_key_exists('value', $json)) {
            $pesan = $json['error']['message'] ?? 'respons tidak dikenal';
            throw new RuntimeException("Server InaRISK gagal: $pesan");
        }

        return is_numeric($json['value']) ? max(0.0, min(1.0, (float) $json['value'])) : null;
    }

    private function identify(string $service, float $lat, float $lng): ?float
    {
        try {
            $response = Http::timeout(config('inarisk.timeout'))
                ->retry(2, 800)
                ->get($this->urlIdentify($service), $this->paramIdentify($lat, $lng));
        } catch (\Throwable $e) {
            throw new RuntimeException('Server InaRISK tidak merespons: ' . $e->getMessage(), 0, $e);
        }

        return $this->bacaNilai($response->json());
    }
}

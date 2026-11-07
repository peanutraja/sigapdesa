<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Rekap penduduk per tingkat bahaya InaRISK BNPB (tinggi/sedang/rendah) untuk setiap jenis bahaya,
 * dibatasi wilayah akun yang login. Dipakai bagian "Penduduk di Zona Rawan" pada semua dashboard.
 */
class RekapBahaya
{
    private const TINGKAT = ['tinggi', 'sedang', 'rendah', 'luar', 'belum'];

    /**
     * @param array $filter kolom tabel rumah => nilai, untuk filter tambahan (mis. ['id_provinsi' => 36])
     */
    public function hitung(WilayahAkses $akses, array $filter = []): array
    {
        $inaRisk = app(InaRiskService::class);

        $qRumah = $akses->batasi(DB::table('rumah as r'), 'r')
            ->whereNotNull('r.latitude')->where('r.latitude', '!=', '')
            ->whereNotNull('r.longitude')->where('r.longitude', '!=', '');
        foreach (array_filter($filter) as $kolom => $nilai) {
            $qRumah->where("r.$kolom", $nilai);
        }

        $rumah = (clone $qRumah)
            ->leftJoin('warga as w', 'w.id_rumah', '=', 'r.id_rumah')
            ->groupBy('r.id_rumah', 'r.indeks_bahaya', 'r.zona_dianalisis_at')
            ->select(
                'r.id_rumah', 'r.indeks_bahaya', 'r.zona_dianalisis_at',
                DB::raw('COUNT(w.id_warga) as warga'),
                DB::raw('SUM(CASE WHEN TIMESTAMPDIFF(YEAR, w.tanggal_lahir, CURDATE()) >= 60 THEN 1 ELSE 0 END) as lansia'),
                DB::raw('SUM(CASE WHEN TIMESTAMPDIFF(YEAR, w.tanggal_lahir, CURDATE()) <= 5 THEN 1 ELSE 0 END) as balita'),
                DB::raw('SUM(CASE WHEN w.status_kehamilan = 1 THEN 1 ELSE 0 END) as hamil'),
                DB::raw("SUM(CASE WHEN w.kategori_disabilitas IS NOT NULL AND w.kategori_disabilitas != 'Tidak Ada' THEN 1 ELSE 0 END) as disabilitas")
            )
            ->get()
            ->keyBy('id_rumah');

        // [id_rumah][layer] => level ('' = di luar area bahaya)
        $hasil = [];
        DB::table('rumah_bahaya')
            ->whereIn('id_rumah', (clone $qRumah)->select('r.id_rumah'))
            ->select('id_rumah', 'layer', 'level')
            ->orderBy('id_rumah')
            ->chunk(2000, function ($baris) use (&$hasil) {
                foreach ($baris as $b) {
                    $hasil[$b->id_rumah][$b->layer] = (string) $b->level;
                }
            });

        $layers = config('inarisk.layers');
        $layerZona = config('inarisk.zona_layer');
        $kosong = ['rumah' => 0, 'warga' => 0, 'lansia' => 0, 'balita' => 0, 'hamil' => 0, 'disabilitas' => 0];
        $data = ['semua' => array_fill_keys(self::TINGKAT, $kosong)];
        foreach ($layers as $id => $_) {
            $data[$id] = array_fill_keys(self::TINGKAT, $kosong);
        }
        $tambah = function (&$d, $r) {
            $d['rumah']++;
            foreach (['warga', 'lansia', 'balita', 'hamil', 'disabilitas'] as $k) {
                $d[$k] += (int) $r->$k;
            }
        };
        $peringkat = ['luar' => 0, 'rendah' => 1, 'sedang' => 2, 'tinggi' => 3];

        $perluAnalisis = [];
        foreach ($rumah as $idRumah => $r) {
            $kurang = false;
            $tertinggi = null; // "Semua bahaya" = tingkat tertinggi dari jenis bahaya yang sudah dianalisis
            foreach ($layers as $id => $_) {
                if (isset($hasil[$idRumah][$id])) {
                    $tingkat = $hasil[$idRumah][$id] ?: 'luar';
                } elseif ($id === $layerZona && $r->zona_dianalisis_at) {
                    // Rumah yang zonanya sudah dianalisis sebelum fitur ini ada
                    $tingkat = $inaRisk->levelDari($r->indeks_bahaya === null ? null : (float) $r->indeks_bahaya) ?? 'luar';
                } else {
                    $tingkat = 'belum';
                    $kurang = true;
                }
                if ($tingkat !== 'belum' && ($tertinggi === null || $peringkat[$tingkat] > $peringkat[$tertinggi])) {
                    $tertinggi = $tingkat;
                }
                $tambah($data[$id][$tingkat], $r);
            }
            $tambah($data['semua'][$tertinggi ?? 'belum'], $r);
            if ($kurang) {
                $perluAnalisis[] = (int) $idRumah;
            }
        }

        // Penduduk yang rumahnya belum punya titik koordinat tidak bisa dianalisis
        $qTanpaTitik = $akses->batasi(DB::table('warga as w')->join('rumah as r', 'w.id_rumah', '=', 'r.id_rumah'), 'r')
            ->where(fn($q) => $q->whereNull('r.latitude')->orWhere('r.latitude', '')->orWhereNull('r.longitude')->orWhere('r.longitude', ''));
        foreach (array_filter($filter) as $kolom => $nilai) {
            $qTanpaTitik->where("r.$kolom", $nilai);
        }

        // Urutan pilihan: semua bahaya (tingkat tertinggi) dulu, lalu tiap jenis bahaya
        $daftarLayer = [['id' => 'semua', 'label' => 'Semua bahaya']];
        foreach ($layers as $id => $l) {
            $daftarLayer[] = ['id' => $id, 'label' => $id === 'multi' ? 'Multi bahaya (indeks gabungan BNPB)' : $l['label']];
        }

        return [
            'layers'            => $daftarLayer,
            'layer_utama'       => 'semua',
            'data'              => $data,
            'rumah_bertitik'    => $rumah->count(),
            'warga_bertitik'    => (int) $rumah->sum('warga'),
            'warga_tanpa_titik' => $qTanpaTitik->count(),
            'perlu_analisis'    => array_slice($perluAnalisis, 0, 1000),
            'jumlah_perlu_analisis' => count($perluAnalisis),
        ];
    }
}

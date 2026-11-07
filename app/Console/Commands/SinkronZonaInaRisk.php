<?php

namespace App\Console\Commands;

use App\Services\InaRiskService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SinkronZonaInaRisk extends Command
{
    protected $signature = 'inarisk:zona
                            {--semua : Hitung ulang semua rumah, termasuk yang sudah dianalisis}
                            {--bahaya : Hitung indeks SEMUA jenis bahaya per rumah (rekap zona rawan di dashboard)}';

    protected $description = 'Hitung zona Merah/Kuning/Hijau rumah dari indeks bahaya InaRISK BNPB';

    public function handle(InaRiskService $inaRisk)
    {
        if ($this->option('bahaya')) {
            return $this->semuaBahaya($inaRisk);
        }

        $ids = DB::table('rumah')
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->when(!$this->option('semua'), fn($q) => $q->whereNull('zona_dianalisis_at'))
            ->orderBy('id_rumah')
            ->pluck('id_rumah');

        if ($ids->isEmpty()) {
            $this->info('Tidak ada rumah yang perlu dianalisis.');
            return 0;
        }

        $this->info("Layer zona: " . config('inarisk.zona_layer') . " — {$ids->count()} rumah.");
        $gagal = 0;

        foreach ($ids as $id) {
            try {
                $h = $inaRisk->perbaruiZonaRumah($id);
                $indeks = $h['indeks'] === null ? 'di luar area bahaya' : number_format($h['indeks'], 3);
                $this->line("  Rumah #$id → {$h['zona']} ($indeks)");
            } catch (\Throwable $e) {
                $gagal++;
                $this->warn("  Rumah #$id gagal: " . $e->getMessage());
            }
        }

        if ($gagal > 0) {
            $this->warn("$gagal rumah gagal (server InaRISK sibuk). Jalankan ulang perintah ini nanti.");
            return 1;
        }

        $this->info('Selesai.');
        return 0;
    }

    private function semuaBahaya(InaRiskService $inaRisk): int
    {
        $jumlahLayer = count(config('inarisk.layers'));
        $ids = DB::table('rumah as r')
            ->whereNotNull('r.latitude')->where('r.latitude', '!=', '')
            ->whereNotNull('r.longitude')->where('r.longitude', '!=', '')
            ->when(!$this->option('semua'), fn($q) => $q->whereRaw(
                '(SELECT COUNT(*) FROM rumah_bahaya rb WHERE rb.id_rumah = r.id_rumah) < ?', [$jumlahLayer]
            ))
            ->orderBy('r.id_rumah')
            ->pluck('r.id_rumah');

        if ($ids->isEmpty()) {
            $this->info('Semua rumah sudah dianalisis untuk semua jenis bahaya.');
            return 0;
        }

        $this->info("Analisis $jumlahLayer jenis bahaya — {$ids->count()} rumah.");
        $gagal = 0;

        foreach ($ids as $id) {
            try {
                $h = $inaRisk->perbaruiSemuaBahaya($id);
                $this->line("  Rumah #$id → {$h['berhasil']} jenis bahaya" . ($h['gagal'] ? ', gagal: ' . implode(', ', $h['gagal']) : ''));
                $gagal += $h['gagal'] ? 1 : 0;
            } catch (\Throwable $e) {
                $gagal++;
                $this->warn("  Rumah #$id gagal: " . $e->getMessage());
            }
        }

        if ($gagal > 0) {
            $this->warn("$gagal rumah belum lengkap (server InaRISK sibuk). Jalankan ulang perintah ini nanti.");
            return 1;
        }

        $this->info('Selesai.');
        return 0;
    }
}

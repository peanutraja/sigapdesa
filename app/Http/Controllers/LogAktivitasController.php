<?php

namespace App\Http\Controllers;

use App\Services\LogAktivitas;
use App\Services\WilayahAkses;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Log Aktivitas: jejak perubahan data warga oleh RT/GMLS. Hanya untuk GMLS, hanya baca.
 */
class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        if (!WilayahAkses::dariSession()->isGlobal()) {
            return redirect()->route('dashboard')->with('error', 'Log Aktivitas hanya dapat dibuka oleh GMLS.');
        }

        $f = $request->only('aksi', 'role', 'dari', 'sampai', 'cari', 'provinsi', 'kabupaten');

        $logs = DB::table('log_aktivitas')
            ->when($f['aksi'] ?? null, fn($q, $v) => $q->where('aksi', $v))
            ->when($f['role'] ?? null, fn($q, $v) => $v === 'rt' ? $q->whereIn('role', ['ketua_rt', 'rt']) : $q->whereIn('role', ['gmls', 'admin']))
            // Tanggal filter dalam WIB, waktu log tersimpan dalam zona waktu aplikasi
            ->when($f['dari'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $this->keZonaAplikasi("$v 00:00:00")))
            ->when($f['sampai'] ?? null, fn($q, $v) => $q->where('created_at', '<=', $this->keZonaAplikasi("$v 23:59:59")))
            ->when($f['provinsi'] ?? null, fn($q, $v) => $q->where('id_provinsi', $v))
            ->when($f['kabupaten'] ?? null, fn($q, $v) => $q->where('id_kabupaten', $v))
            ->when($f['cari'] ?? null, function ($q, $v) {
                $q->where(fn($w) => $w->where('nama_warga', 'like', "%$v%")->orWhere('nik', 'like', "%$v%")
                    ->orWhere('username', 'like', "%$v%")->orWhere('nama_admin', 'like', "%$v%")->orWhere('wilayah', 'like', "%$v%"));
            })
            ->orderByDesc('id_log')
            ->paginate(25)
            ->withQueryString();

        $ringkasan = DB::table('log_aktivitas')
            ->where('created_at', '>=', now()->subDays(30))
            ->select('aksi', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('aksi')
            ->pluck('jumlah', 'aksi');

        $provinsiList  = DB::table('provinsi')->orderBy('nama_provinsi')->get(['id_provinsi', 'nama_provinsi']);
        $kabupatenList = !empty($f['provinsi'])
            ? DB::table('kabupaten')->where('id_provinsi', $f['provinsi'])->orderBy('nama_kabupaten')->get(['id_kabupaten', 'nama_kabupaten'])
            : collect();

        return view('admin.log_aktivitas', [
            'logs'          => $logs,
            'filter'        => $f,
            'ringkasan'     => $ringkasan,
            'daftarAksi'    => LogAktivitas::AKSI,
            'labelKolom'    => LogAktivitas::KOLOM,
            'provinsiList'  => $provinsiList,
            'kabupatenList' => $kabupatenList,
        ]);
    }

    private function keZonaAplikasi(string $waktuWib): string
    {
        try {
            return Carbon::parse($waktuWib, 'Asia/Jakarta')->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return $waktuWib;
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\LogAktivitas;
use App\Services\WilayahAkses;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Log Aktivitas: jejak perubahan data warga & akun. Hanya untuk GMLS.
 * Isi log tidak dapat diubah. Log hanya bisa *disembunyikan* dari tampilan (mis. log uji coba);
 * barisnya tetap utuh di database dan dapat ditampilkan kembali kapan saja.
 */
class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        if (!WilayahAkses::dariSession()->isGlobal()) {
            return redirect()->route('dashboard')->with('error', 'Log Aktivitas hanya dapat dibuka oleh GMLS.');
        }

        $f = $request->only('aksi', 'role', 'dari', 'sampai', 'cari', 'provinsi', 'kabupaten', 'tersembunyi');
        $lihatTersembunyi = ($f['tersembunyi'] ?? '') === '1';
        $peran = ['rt' => ['ketua_rt', 'rt'], 'gmls' => ['gmls', 'admin'], 'pemdes' => ['pemerintah_desa']];

        $logs = DB::table('log_aktivitas')
            ->when($lihatTersembunyi, fn($q) => $q->whereNotNull('disembunyikan_at'), fn($q) => $q->whereNull('disembunyikan_at'))
            ->when($f['aksi'] ?? null, fn($q, $v) => $q->where('aksi', $v))
            ->when($peran[$f['role'] ?? ''] ?? null, fn($q, $v) => $q->whereIn('role', $v))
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
            ->whereNull('disembunyikan_at')
            ->select('aksi', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('aksi')
            ->pluck('jumlah', 'aksi');
        $jumlahTersembunyi = DB::table('log_aktivitas')->whereNotNull('disembunyikan_at')->count();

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
            'labelKolomAkun'    => LogAktivitas::KOLOM_AKUN,
            'lihatTersembunyi'  => $lihatTersembunyi,
            'jumlahTersembunyi' => $jumlahTersembunyi,
            'provinsiList'  => $provinsiList,
            'kabupatenList' => $kabupatenList,
        ]);
    }

    /** Sembunyikan log terpilih dari tampilan. Data di database tidak dihapus. */
    public function sembunyikan(Request $request)
    {
        return $this->ubahVisibilitas($request, true);
    }

    /** Tampilkan kembali log yang pernah disembunyikan. */
    public function tampilkan(Request $request)
    {
        return $this->ubahVisibilitas($request, false);
    }

    private function ubahVisibilitas(Request $request, bool $sembunyikan)
    {
        if (!WilayahAkses::dariSession()->isGlobal()) {
            return redirect()->route('dashboard')->with('error', 'Log Aktivitas hanya dapat dibuka oleh GMLS.');
        }
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if (!$ids) {
            return redirect()->back()->with('error', 'Pilih minimal satu catatan log terlebih dahulu.');
        }
        $admin = (array) session('admin', []);
        $jumlah = DB::table('log_aktivitas')->whereIn('id_log', $ids)
            ->when($sembunyikan, fn($q) => $q->whereNull('disembunyikan_at'), fn($q) => $q->whereNotNull('disembunyikan_at'))
            ->update($sembunyikan
                ? ['disembunyikan_at' => now(), 'disembunyikan_oleh' => $admin['username'] ?? null]
                : ['disembunyikan_at' => null, 'disembunyikan_oleh' => null]);

        return redirect()->back()->with('success', $sembunyikan
            ? "$jumlah catatan log disembunyikan dari tampilan (tetap tersimpan di database)."
            : "$jumlah catatan log ditampilkan kembali.");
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

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Jejak audit perubahan data warga. Pemakaian:
 *   $sebelum = LogAktivitas::potret($idWarga);   // sebelum diubah/dihapus
 *   ... ubah data ...
 *   LogAktivitas::catat('edit', $sebelum, LogAktivitas::potret($idWarga));
 * Panggil di dalam transaksi yang sama agar log ikut batal bila perubahan gagal.
 */
class LogAktivitas
{
    public const AKSI = [
        'tambah'    => 'Tambah Warga',
        'edit'      => 'Edit Data',
        'hapus'     => 'Hapus Warga',
        'meninggal' => 'Tandai Meninggal',
        'setujui'   => 'Setujui Pengajuan',
        'tolak'     => 'Tolak Pengajuan',
    ];

    /** Kolom yang direkam beserta labelnya (urutan = urutan tampil). */
    public const KOLOM = [
        'nik' => 'NIK', 'nama_lengkap' => 'Nama Lengkap', 'tempat_lahir' => 'Tempat Lahir', 'tanggal_lahir' => 'Tanggal Lahir',
        'jenis_kelamin' => 'Jenis Kelamin', 'golongan_darah' => 'Golongan Darah', 'agama' => 'Agama',
        'status_perkawinan' => 'Status Perkawinan', 'pekerjaan' => 'Pekerjaan', 'nomor_telepon' => 'Nomor Telepon',
        'jenis_penghasilan' => 'Jenis Penghasilan', 'status_domisili' => 'Status Domisili', 'status_kehamilan' => 'Sedang Hamil',
        'perkiraan_lahir' => 'Perkiraan Lahir', 'kategori_disabilitas' => 'Disabilitas', 'keterangan_disabilitas' => 'Keterangan Disabilitas',
        'nomor_kk' => 'Nomor KK', 'is_kepala_keluarga' => 'Kepala Keluarga', 'alamat_lengkap' => 'Alamat',
        'wilayah' => 'Wilayah', 'titik' => 'Titik Lokasi Rumah', 'jenis_konstruksi' => 'Jenis Bangunan',
    ];

    /** Potret data warga saat ini (null bila warga tidak ada). */
    public static function potret($idWarga): ?array
    {
        if (!$idWarga) {
            return null;
        }
        $w = DB::table('warga as w')
            ->leftJoin('rumah as r', 'w.id_rumah', '=', 'r.id_rumah')
            ->leftJoin('rt', 'r.id_rt', '=', 'rt.id_rt')
            ->leftJoin('rw', 'r.id_rw', '=', 'rw.id_rw')
            ->leftJoin('desa as d', 'r.id_desa', '=', 'd.id_desa')
            ->leftJoin('kecamatan as kc', 'r.id_kecamatan', '=', 'kc.id_kecamatan')
            ->leftJoin('kabupaten as kb', 'r.id_kabupaten', '=', 'kb.id_kabupaten')
            ->where('w.id_warga', $idWarga)
            ->first([
                'w.*', 'r.latitude', 'r.longitude', 'r.jenis_konstruksi',
                'r.id_provinsi as r_prov', 'r.id_kabupaten as r_kab', 'r.id_kecamatan as r_kec', 'r.id_desa as r_desa', 'r.id_rw as r_rw', 'r.id_rt as r_rt',
                'rt.nomor_rt', 'rw.nomor_rw', 'd.nama_desa', 'kc.nama_kecamatan', 'kb.nama_kabupaten',
            ]);
        if (!$w) {
            return null;
        }

        $wilayah = implode(', ', array_filter([
            $w->nomor_rt ? "RT {$w->nomor_rt}" : null, $w->nomor_rw ? "RW {$w->nomor_rw}" : null,
            $w->nama_desa ? "Desa {$w->nama_desa}" : null, $w->nama_kecamatan ? "Kec. {$w->nama_kecamatan}" : null, $w->nama_kabupaten,
        ]));

        $data = [];
        foreach (self::KOLOM as $k => $_) {
            $data[$k] = $w->$k ?? null;
        }
        $data['wilayah'] = $wilayah ?: null;
        $data['titik'] = is_numeric($w->latitude) && is_numeric($w->longitude) ? "{$w->latitude}, {$w->longitude}" : null;
        $data['_id'] = [
            'id_warga' => $w->id_warga, 'id_provinsi' => $w->r_prov ?? $w->id_provinsi, 'id_kabupaten' => $w->r_kab ?? $w->id_kabupaten,
            'id_kecamatan' => $w->r_kec ?? $w->id_kecamatan, 'id_desa' => $w->r_desa ?? $w->id_desa, 'id_rw' => $w->r_rw, 'id_rt' => $w->r_rt,
        ];
        return $data;
    }

    /**
     * Simpan satu baris log. Untuk 'edit'/'setujui' hanya kolom yang berubah yang disimpan;
     * edit tanpa perubahan apa pun tidak dicatat.
     */
    public static function catat(string $aksi, ?array $sebelum, ?array $sesudah, ?string $keterangan = null): void
    {
        $acuan = $sesudah ?? $sebelum;
        if (!$acuan) {
            return;
        }
        $id = $acuan['_id'];
        unset($sebelum['_id'], $sesudah['_id']);

        if ($sebelum && $sesudah) {
            $lama = $baru = [];
            foreach ($sesudah as $k => $v) {
                if ((string) ($sebelum[$k] ?? '') !== (string) ($v ?? '')) {
                    $lama[$k] = $sebelum[$k] ?? null;
                    $baru[$k] = $v;
                }
            }
            if (!$baru && in_array($aksi, ['edit', 'setujui'], true)) {
                return;
            }
        } else {
            $lama = $sebelum ? array_filter($sebelum, fn($v) => $v !== null && $v !== '') : null;
            $baru = $sesudah ? array_filter($sesudah, fn($v) => $v !== null && $v !== '') : null;
        }

        $admin = (array) session('admin', []);
        DB::table('log_aktivitas')->insert([
            'id_admin'     => $admin['id_admin'] ?? null,
            'username'     => $admin['username'] ?? null,
            'nama_admin'   => $admin['nama_pengguna'] ?? $admin['nama_lengkap'] ?? null,
            'role'         => $admin['role'] ?? null,
            'aksi'         => $aksi,
            'id_warga'     => $id['id_warga'],
            'nik'          => $acuan['nik'],
            'nama_warga'   => $acuan['nama_lengkap'],
            'id_provinsi'  => $id['id_provinsi'],
            'id_kabupaten' => $id['id_kabupaten'],
            'id_kecamatan' => $id['id_kecamatan'],
            'id_desa'      => $id['id_desa'],
            'id_rw'        => $id['id_rw'],
            'id_rt'        => $id['id_rt'],
            'wilayah'      => $acuan['wilayah'],
            'data_lama'    => $lama ? json_encode($lama, JSON_UNESCAPED_UNICODE) : null,
            'data_baru'    => $baru ? json_encode($baru, JSON_UNESCAPED_UNICODE) : null,
            'keterangan'   => $keterangan ? mb_substr($keterangan, 0, 500) : null,
            'ip'           => request()->ip(),
            'created_at'   => now(),
        ]);
    }
}

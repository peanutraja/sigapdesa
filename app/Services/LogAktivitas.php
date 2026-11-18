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
        'akun_buat' => 'Buat Akun',
        'akun_edit' => 'Edit Akun',
        'akun_hapus' => 'Hapus Akun',
    ];

    /** Kolom potret akun admin (aksi akun_*) beserta labelnya. */
    public const KOLOM_AKUN = [
        'nama_pengguna' => 'Nama Pengguna', 'username' => 'Username', 'jabatan' => 'Jabatan', 'wilayah' => 'Wilayah Akses',
        'hak_buat_akun' => 'Hak Buat Akun', 'status_aktif' => 'Status Akun', 'password' => 'Password',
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

    /**
     * Potret akun admin saat ini, untuk aksi akun_buat / akun_edit / akun_hapus.
     * Hash password tidak pernah disimpan; perubahan password dicatat lewat $passwordDiubah.
     */
    public static function potretAkun($idAdmin, bool $passwordDiubah = false): ?array
    {
        $a = DB::table('admin as a')
            ->leftJoin('kabupaten as kb', 'a.id_kabupaten', '=', 'kb.id_kabupaten')
            ->leftJoin('kecamatan as kc', 'a.id_kecamatan', '=', 'kc.id_kecamatan')
            ->leftJoin('desa as d', 'a.id_desa', '=', 'd.id_desa')
            ->leftJoin('rw', 'a.id_rw', '=', 'rw.id_rw')
            ->leftJoin('rt', 'a.id_rt', '=', 'rt.id_rt')
            ->where('a.id_admin', $idAdmin)
            ->first(['a.*', 'kb.id_provinsi', 'kb.nama_kabupaten', 'kc.nama_kecamatan', 'd.nama_desa', 'rw.nomor_rw', 'rt.nomor_rt']);
        if (!$a) {
            return null;
        }
        $jabatan = [
            'gmls' => 'GMLS', 'bpbd' => 'BPBD', 'bupati' => 'Bupati', 'camat' => 'Camat', 'pemerintah_desa' => 'Pemerintah Desa',
            'kepala_desa' => 'Kepala Desa', 'ketua_rw' => 'Ketua RW', 'ketua_rt' => 'Ketua RT',
        ];
        $wilayah = in_array($a->role, ['gmls', 'bpbd'], true) ? 'Seluruh Indonesia' : implode(', ', array_filter([
            $a->nomor_rt ? "RT {$a->nomor_rt}" : null, $a->nomor_rw ? "RW {$a->nomor_rw}" : null,
            $a->nama_desa ? "Desa {$a->nama_desa}" : null, $a->nama_kecamatan ? "Kec. {$a->nama_kecamatan}" : null, $a->nama_kabupaten,
        ]));

        return [
            'nama_pengguna' => $a->nama_pengguna ?? $a->nama_lengkap,
            'username'      => $a->username,
            'jabatan'       => $jabatan[$a->role] ?? $a->role,
            'wilayah'       => $wilayah ?: null,
            'hak_buat_akun' => $a->role === 'pemerintah_desa' ? ((int) $a->can_create_akun ? 'Ya' : 'Tidak') : null,
            'status_aktif'  => (int) $a->status_aktif ? 'Aktif' : 'Nonaktif',
            'password'      => $passwordDiubah ? '(diubah)' : null,
            '_subjek'       => ['nik' => null, 'nama' => 'Akun ' . ($a->nama_pengguna ?? $a->username) . ' (' . $a->username . ')'],
            '_id'           => [
                'id_warga' => null, 'id_provinsi' => $a->id_provinsi, 'id_kabupaten' => $a->id_kabupaten,
                'id_kecamatan' => $a->id_kecamatan, 'id_desa' => $a->id_desa, 'id_rw' => $a->id_rw, 'id_rt' => $a->id_rt,
            ],
        ];
    }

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
        $subjek = $acuan['_subjek'] ?? ['nik' => $acuan['nik'] ?? null, 'nama' => $acuan['nama_lengkap'] ?? null];
        unset($sebelum['_id'], $sesudah['_id'], $sebelum['_subjek'], $sesudah['_subjek']);

        if ($sebelum && $sesudah) {
            $lama = $baru = [];
            foreach ($sesudah as $k => $v) {
                if ((string) ($sebelum[$k] ?? '') !== (string) ($v ?? '')) {
                    $lama[$k] = $sebelum[$k] ?? null;
                    $baru[$k] = $v;
                }
            }
            if (!$baru && in_array($aksi, ['edit', 'setujui', 'akun_edit'], true)) {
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
            'nik'          => $subjek['nik'],
            'nama_warga'   => $subjek['nama'],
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

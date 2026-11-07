@extends('layouts.admin')

@section('title', 'Log Aktivitas - SIGAPDESA')

@section('content')
@php
    $warnaAksi = [
        'tambah'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'edit'      => 'bg-amber-50 text-amber-700 border-amber-200',
        'hapus'     => 'bg-rose-50 text-rose-700 border-rose-200',
        'meninggal' => 'bg-slate-100 text-slate-700 border-slate-300',
        'setujui'   => 'bg-sky-50 text-sky-700 border-sky-200',
        'tolak'     => 'bg-violet-50 text-violet-700 border-violet-200',
    ];
    $ikonAksi = ['tambah' => 'fa-user-plus', 'edit' => 'fa-pen', 'hapus' => 'fa-trash-alt', 'meninggal' => 'fa-dove', 'setujui' => 'fa-check', 'tolak' => 'fa-times'];
    $labelRole = ['gmls' => 'GMLS', 'admin' => 'GMLS', 'ketua_rt' => 'Ketua RT', 'rt' => 'Ketua RT'];
    $tampil = function ($kolom, $nilai) {
        if ($nilai === null || $nilai === '') return '—';
        if (in_array($kolom, ['status_kehamilan', 'is_kepala_keluarga'], true)) return $nilai ? 'Ya' : 'Tidak';
        if ($kolom === 'jenis_kelamin') return $nilai === 'L' ? 'Laki-laki' : ($nilai === 'P' ? 'Perempuan' : $nilai);
        if (in_array($kolom, ['tanggal_lahir', 'perkiraan_lahir'], true)) return \Carbon\Carbon::parse($nilai)->format('d/m/Y');
        return $nilai;
    };
@endphp

<div class="space-y-6">
    <!-- HEADER -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-violet-50 text-violet-700 border border-violet-200 uppercase tracking-wider">
            <i class="fas fa-shield-alt"></i> Khusus GMLS · Hanya Baca
        </span>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight uppercase mt-2">Log Aktivitas Data Warga</h1>
        <p class="text-xs text-slate-500 mt-1">Catatan setiap penambahan, perubahan, penghapusan, dan verifikasi data warga oleh Ketua RT maupun GMLS, beserta data sebelum &amp; sesudahnya. Log tidak dapat diubah atau dihapus.</p>
    </div>

    <!-- RINGKASAN 30 HARI -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($daftarAksi as $kunci => $label)
            <a href="{{ route('admin.log.index', array_merge($filter, ['aksi' => $kunci])) }}"
               class="rounded-2xl border p-4 bg-white hover:shadow-md transition {{ ($filter['aksi'] ?? '') === $kunci ? 'ring-2 ring-rose-300' : 'border-slate-200' }}">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 flex items-center gap-1.5"><i class="fas {{ $ikonAksi[$kunci] }}"></i> {{ $label }}</p>
                <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($ringkasan[$kunci] ?? 0, 0, ',', '.') }}</p>
                <p class="text-[10px] text-slate-400 font-semibold">30 hari terakhir</p>
            </a>
        @endforeach
    </div>

    <!-- FILTER -->
    <form method="GET" class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <label class="space-y-1 lg:col-span-2">
            <span class="font-bold uppercase text-[10px] text-slate-500">Cari</span>
            <input type="text" name="cari" value="{{ $filter['cari'] ?? '' }}" placeholder="Nama/NIK warga, username, nama RT, atau wilayah"
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-200">
        </label>
        <label class="space-y-1">
            <span class="font-bold uppercase text-[10px] text-slate-500">Jenis aksi</span>
            <select name="aksi" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800">
                <option value="">Semua aksi</option>
                @foreach($daftarAksi as $kunci => $label)
                    <option value="{{ $kunci }}" {{ (($filter['aksi'] ?? '') === $kunci) ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="font-bold uppercase text-[10px] text-slate-500">Dilakukan oleh</span>
            <select name="role" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800">
                <option value="">Semua</option>
                <option value="rt" {{ (($filter['role'] ?? '') === 'rt') ? 'selected' : '' }}>Ketua RT</option>
                <option value="gmls" {{ (($filter['role'] ?? '') === 'gmls') ? 'selected' : '' }}>GMLS</option>
            </select>
        </label>
        <label class="space-y-1">
            <span class="font-bold uppercase text-[10px] text-slate-500">Provinsi</span>
            <select name="provinsi" onchange="this.form.kabupaten.value=''; this.form.submit()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800">
                <option value="">Semua provinsi</option>
                @foreach($provinsiList as $p)
                    <option value="{{ $p->id_provinsi }}" {{ ((string) ($filter['provinsi'] ?? '') === (string) $p->id_provinsi) ? 'selected' : '' }}>{{ $p->nama_provinsi }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="font-bold uppercase text-[10px] text-slate-500">Kabupaten/Kota</span>
            <select name="kabupaten" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800" {{ $kabupatenList->isEmpty() ? 'disabled' : '' }}>
                <option value="">Semua kabupaten</option>
                @foreach($kabupatenList as $k)
                    <option value="{{ $k->id_kabupaten }}" {{ ((string) ($filter['kabupaten'] ?? '') === (string) $k->id_kabupaten) ? 'selected' : '' }}>{{ $k->nama_kabupaten }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="font-bold uppercase text-[10px] text-slate-500">Dari tanggal</span>
            <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800">
        </label>
        <label class="space-y-1">
            <span class="font-bold uppercase text-[10px] text-slate-500">Sampai tanggal</span>
            <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-800">
        </label>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4 justify-end">
            <a href="{{ route('admin.log.index') }}" class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 px-4 py-2 font-bold">Reset</a>
            <button type="submit" class="rounded-xl bg-brandRed hover:bg-brandDarkRed text-white px-5 py-2 font-bold shadow-sm"><i class="fas fa-filter mr-1"></i> Terapkan</button>
        </div>
    </form>

    <!-- DAFTAR LOG -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between text-xs">
            <span class="font-extrabold text-slate-800">{{ number_format($logs->total(), 0, ',', '.') }} catatan</span>
            <span class="text-slate-400 font-semibold">Tekan baris untuk melihat detail perubahan</span>
        </div>

        @forelse($logs as $log)
            @php
                $lama = json_decode($log->data_lama ?? 'null', true) ?: [];
                $baru = json_decode($log->data_baru ?? 'null', true) ?: [];
                $kolom = array_values(array_intersect(array_keys($labelKolom), array_unique(array_merge(array_keys($lama), array_keys($baru)))));
            @endphp
            <div x-data="{ buka: false }" class="border-b border-slate-100 last:border-0">
                <button type="button" @click="buka = !buka" class="w-full text-left px-5 py-3.5 hover:bg-slate-50 transition flex flex-col md:flex-row md:items-center gap-2 md:gap-4 text-xs">
                    <div class="md:w-36 shrink-0">
                        @php $waktu = \Carbon\Carbon::parse($log->created_at, config('app.timezone'))->setTimezone('Asia/Jakarta'); @endphp
                        <p class="font-bold text-slate-800">{{ $waktu->format('d/m/Y') }}</p>
                        <p class="text-slate-400 font-semibold">{{ $waktu->format('H:i:s') }} WIB</p>
                    </div>
                    <div class="md:w-32 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[10px] font-extrabold uppercase {{ $warnaAksi[$log->aksi] ?? 'bg-slate-50 text-slate-600 border-slate-200' }}">
                            <i class="fas {{ $ikonAksi[$log->aksi] ?? 'fa-circle' }}"></i> {{ $daftarAksi[$log->aksi] ?? $log->aksi }}
                        </span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-slate-900 truncate">{{ $log->nama_warga ?? '-' }} <span class="font-mono font-semibold text-slate-400 text-[11px]">{{ $log->nik }}</span></p>
                        <p class="text-slate-500 truncate">{{ $log->wilayah ?: 'Wilayah tidak tercatat' }}</p>
                    </div>
                    <div class="md:w-52 shrink-0">
                        <p class="font-bold text-slate-800 truncate"><i class="fas fa-user-shield text-slate-400 mr-1"></i>{{ $log->nama_admin ?? $log->username ?? '-' }}</p>
                        <p class="text-slate-400 font-semibold truncate">{{ $labelRole[$log->role] ?? strtoupper(str_replace('_', ' ', (string) $log->role)) }} · {{ $log->username }}</p>
                    </div>
                    <i class="fas fa-chevron-down text-slate-300 transition-transform hidden md:block" :class="buka && 'rotate-180'"></i>
                </button>

                <div x-show="buka" x-transition class="px-5 pb-5 text-xs space-y-3" style="display: none;">
                    @if($log->keterangan)
                        <p class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700"><b>Keterangan:</b> {{ $log->keterangan }}</p>
                    @endif

                    @if($kolom)
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left">
                                <thead class="bg-slate-900 text-white text-[10px] uppercase tracking-wider">
                                    <tr>
                                        <th class="px-3 py-2">Kolom</th>
                                        @if($lama)<th class="px-3 py-2">{{ $baru ? 'Sebelum' : 'Data yang ' . ($log->aksi === 'meninggal' ? 'diarsipkan' : 'dihapus') }}</th>@endif
                                        @if($baru)<th class="px-3 py-2">{{ $lama ? ($log->aksi === 'tolak' ? 'Diminta warga (ditolak)' : 'Sesudah') : 'Data yang ditambahkan' }}</th>@endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($kolom as $k)
                                        <tr>
                                            <td class="px-3 py-2 font-bold text-slate-500 whitespace-nowrap">{{ $labelKolom[$k] }}</td>
                                            @if($lama)<td class="px-3 py-2 {{ $baru ? 'text-rose-700 bg-rose-50/50 line-through decoration-rose-300' : 'text-slate-800' }}">{{ $tampil($k, $lama[$k] ?? null) }}</td>@endif
                                            @if($baru)<td class="px-3 py-2 {{ $lama ? 'text-emerald-700 bg-emerald-50/50 font-semibold' : 'text-slate-800' }}">{{ $tampil($k, $baru[$k] ?? null) }}</td>@endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <p class="text-[10px] text-slate-400 font-semibold">ID log #{{ $log->id_log }} · IP {{ $log->ip ?? '-' }} · ID warga {{ $log->id_warga ?? '-' }}</p>
                </div>
            </div>
        @empty
            <div class="px-5 py-14 text-center text-slate-400 text-xs">
                <i class="fas fa-history text-3xl mb-2 block"></i>
                Belum ada catatan aktivitas{{ array_filter($filter) ? ' yang sesuai filter' : '' }}.
            </div>
        @endforelse

        @if($logs->hasPages())
            <div class="px-5 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-slate-500 font-semibold">Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</span>
                <div class="flex gap-2">
                    @if($logs->onFirstPage())
                        <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-300 font-bold">‹ Sebelumnya</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold">‹ Sebelumnya</a>
                    @endif
                    @if($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold">Berikutnya ›</a>
                    @else
                        <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-300 font-bold">Berikutnya ›</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

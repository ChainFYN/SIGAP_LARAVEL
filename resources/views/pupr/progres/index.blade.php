@extends('pupr.layouts.app')

@section('content')
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 relative">

    @php
        $initPersen = $currentPersen ?? 0;
        $spec = $parsedSpec ?? [];
    @endphp

    <!-- HEADER -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 bg-slate-900 text-white text-[11px] font-bold px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-eye text-[10px]"></i> VIEW ONLY — PANTAU PROGRES MANDOR
                </span>
                @if($laporan->timLapangan)
                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-users text-[10px]"></i> {{ $laporan->timLapangan->nama_tim }}
                </span>
                @endif
                @if($laporan->status_bast === 'DIVERIFIKASI' || $laporan->id_status == 3)
                <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-circle-check text-[10px]"></i> ACC Kecamatan (Selesai)
                </span>
                @elseif($laporan->status_bast === 'DITOLAK')
                <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-triangle-exclamation text-[10px]"></i> Ditolak Kecamatan (Revisi Mandor)
                </span>
                @elseif($laporan->status_bast === 'MENUNGGU_VERIFIKASI' && $currentPersen >= 100)
                <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-hourglass-half text-[10px]"></i> Menunggu Verifikasi Kecamatan
                </span>
                @endif
            </div>
            <h2 class="text-2xl font-bold text-slate-900">Detail Penanganan Lapangan: {{ $laporan->jalan->nama_jalan ?? '-' }}</h2>
            <p class="text-sm text-slate-500 mt-1 flex items-center gap-2">
                <span><i class="fa-solid fa-location-dot text-slate-400 mr-1"></i> Kec. {{ $laporan->jalan->desa->kecamatan->nama_kecamatan ?? '-' }}, Kab. Jember</span>
                <span>•</span>
                <span><i class="fa-regular fa-clock text-slate-400 mr-1"></i> Update Terakhir: {{ $laporan->updated_at->format('d M Y, H:i') }} WIB</span>
            </p>
        </div>

        <a href="{{ route('pupr.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-blue-200 hover:bg-blue-50 text-blue-700 text-xs font-bold rounded-xl shadow-2xs transition shrink-0">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    <!-- INFO BANNER -->
    <div class="mb-6 p-4 rounded-xl bg-blue-50/70 border border-blue-200 text-blue-900 text-xs flex items-center gap-3">
        <i class="fa-solid fa-mobile-screen-button text-blue-600 text-base shrink-0"></i>
        <span>
            Halaman ini bersifat <strong>View Only (Pantau)</strong> untuk Admin PUPR. Seluruh pengisian dan pembaruan progres fisik lapangan diinput langsung oleh <strong>Mandor Tim Lapangan</strong> melalui aplikasi mobile Flutter.
        </span>
    </div>

    <!-- PESAN VERIFIKASI KECAMATAN (JIKA ADA) -->
    @if($laporan->id_status == 3 || in_array($laporan->status_bast, ['DIVERIFIKASI', 'DITOLAK'], true) || ($laporan->status_bast === 'MENUNGGU_VERIFIKASI' && $currentPersen >= 100))
    <div class="mb-6 p-4 rounded-xl border text-xs {{ $laporan->status_bast === 'DITOLAK' ? 'bg-rose-50 border-rose-200 text-rose-900' : (($laporan->status_bast === 'DIVERIFIKASI' || $laporan->id_status == 3) ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900') }}">
        <div class="font-bold mb-1 flex items-center gap-2">
            <i class="fa-solid {{ $laporan->status_bast === 'DITOLAK' ? 'fa-circle-xmark text-rose-600' : (($laporan->status_bast === 'DIVERIFIKASI' || $laporan->id_status == 3) ? 'fa-circle-check text-emerald-600' : 'fa-clock text-amber-600') }}"></i>
            <span>
                @if($laporan->status_bast === 'DIVERIFIKASI' || $laporan->id_status == 3)
                    Verifikasi Kecamatan: Disetujui (ACC)
                @elseif($laporan->status_bast === 'DITOLAK')
                    Verifikasi Kecamatan: Ditolak (Menunggu Revisi Mandor)
                @else
                    Verifikasi Kecamatan: Menunggu Pemeriksaan
                @endif
            </span>
        </div>
        @if($laporan->catatan_bast)
            <p class="mt-1 leading-relaxed">{{ $laporan->catatan_bast }}</p>
        @endif
    </div>
    @endif

    <!-- GRID LAYOUT UTAMA (2 Kolom Kiri, 1 Kolom Kanan) — VIEW ONLY -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- ================= KOLOM KIRI (Tahapan & Catatan Mandor) ================= -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                <div class="flex justify-between items-center border-b border-slate-100 pb-4 mb-6">
                    <h3 class="font-bold text-lg text-slate-800">Log Progres Lapangan (Dari Mandor)</h3>
                    <span class="text-[10px] font-bold uppercase px-2.5 py-1 rounded bg-slate-100 text-slate-500">Read-Only</span>
                </div>

                <!-- GRID 2 KOLOM: Tahapan & Persentase -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                    <!-- Status Tahapan (Disabled / View Only) -->
                    <div class="flex flex-col">
                        <label class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Status Tahapan Pekerjaan</label>

                        <div class="space-y-3 bg-slate-50 p-5 rounded-xl border border-slate-200 flex-1">
                            @php
                                $steps = [
                                    ['persen' => 25, 'label' => 'Pengecekan Lokasi (25%)'],
                                    ['persen' => 50, 'label' => 'Persiapan Material & Alat (50%)'],
                                    ['persen' => 75, 'label' => 'Pengerjaan Fisik / Eksekusi (75%)'],
                                    ['persen' => 100, 'label' => 'Selesai & Publikasi Progres (100%)'],
                                ];
                            @endphp
                            @foreach($steps as $step)
                            <div class="flex items-center space-x-3">
                                <input type="checkbox" disabled {{ $initPersen >= $step['persen'] ? 'checked' : '' }}
                                       class="h-5 w-5 text-teal-600 rounded border-slate-300 bg-white cursor-not-allowed">
                                <span class="text-sm font-medium {{ $initPersen >= $step['persen'] ? 'text-slate-900 font-semibold' : 'text-slate-400' }}">
                                    {{ $step['label'] }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Kotak Persentase -->
                    <div class="flex flex-col">
                        <label class="block text-xs font-bold text-transparent mb-2 uppercase tracking-wide select-none">Spacer</label>

                        <div class="bg-orange-50/80 border border-orange-100 rounded-xl p-6 flex flex-col items-center justify-center text-center flex-1">
                            <p class="text-sm font-bold text-orange-800 mb-3 uppercase tracking-wider">Persentase Capaian</p>
                            <p class="text-6xl font-black text-orange-600 drop-shadow-sm">{{ $initPersen }}%</p>
                        </div>
                    </div>
                </div>

                <!-- Catatan Teknis Terbaru (View Only) -->
                <div class="mb-2">
                    <label class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Catatan Teknis Lapangan Terbaru</label>
                    <div class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 text-sm text-slate-700 min-h-24 leading-relaxed">
                        {{ $spec['catatan'] ?? 'Belum ada catatan teknis yang dikirim oleh mandor lapangan.' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= KOLOM KANAN (Spesifikasi & Visual View Only) ================= -->
        <div class="space-y-6">

            <!-- Card: Spesifikasi Teknis (Read-Only) -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                <div class="flex justify-between items-center mb-4 border-b border-slate-100 pb-3">
                    <h3 class="font-bold text-lg text-slate-800">Spesifikasi Teknis</h3>
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-500">Read-Only</span>
                </div>

                <div class="space-y-4">
                    <div>
                        <span class="block text-xs font-bold text-slate-500 mb-1">Metode Penanganan</span>
                        <div class="w-full bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-sm font-semibold text-slate-800">
                            {{ $spec['metode'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <span class="block text-xs font-bold text-slate-500 mb-1">Volume Kerusakan & Dimensi</span>
                        <div class="w-full bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-sm font-semibold text-slate-800">
                            {{ $spec['volume'] ?? '-' }}
                        </div>
                    </div>

                    <!-- Material & Agregat Digunakan -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-2.5">
                        <span class="block text-xs font-bold text-slate-700 uppercase tracking-wide">Material & Agregat Digunakan</span>

                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-600 font-medium">Aspal Hotmix Laston AC-WC</span>
                            <span class="font-bold text-slate-900">{{ $spec['asphalt'] ?? '0' }} Ton</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-600 font-medium">Emulsi Tack Coat CRS-1</span>
                            <span class="font-bold text-slate-900">{{ $spec['emulsi'] ?? '0' }} Liter</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-600 font-medium">Lapis Pondasi Agregat Kelas A</span>
                            <span class="font-bold text-slate-900">{{ $spec['agregat'] ?? '0' }} M³</span>
                        </div>
                    </div>

                    <!-- Estimasi Anggaran & Target Selesai -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div class="bg-sky-50/70 border border-sky-200 rounded-lg p-3">
                            <span class="block text-[11px] font-bold text-slate-500 mb-1">Estimasi Anggaran</span>
                            <span class="text-xs font-extrabold text-slate-900">{{ $spec['anggaran'] ?? '-' }}</span>
                        </div>
                        <div class="bg-sky-50/70 border border-sky-200 rounded-lg p-3">
                            <span class="block text-[11px] font-bold text-slate-500 mb-1">Target Selesai</span>
                            <span class="text-xs font-extrabold text-slate-900">{{ $spec['target'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card: Komparasi Visual Pengerjaan (View Only) -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
                <h3 class="font-bold text-lg text-slate-800 mb-4">Komparasi Visual Pengerjaan</h3>
                <div class="grid grid-cols-2 gap-4">

                    <!-- Kiri: Foto Progres Terbaru dari Mandor -->
                    <div class="flex flex-col">
                        <span class="block text-xs font-bold text-slate-700 mb-2">Foto Progres Mandor</span>
                        <div class="flex-1 bg-slate-100 rounded-xl flex items-center justify-center text-xs text-slate-400 font-medium border border-slate-200 overflow-hidden relative h-32">
                            @if(!empty($latestFotoProgres))
                                <img src="{{ asset('storage/' . $latestFotoProgres) }}" alt="Foto Progres" class="absolute inset-0 w-full h-full object-cover">
                            @else
                                <div class="flex flex-col items-center justify-center text-center px-2">
                                    <i class="fa-solid fa-camera text-2xl mb-1 opacity-50"></i>
                                    <span class="text-[10px]">Belum ada foto progres</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Kanan: Foto Awal Warga -->
                    <div class="flex flex-col">
                        <span class="block text-xs font-bold text-slate-700 mb-2">Foto Awal Lapangan</span>
                        <div class="flex-1 bg-slate-100 rounded-xl flex items-center justify-center text-xs text-slate-400 font-medium border border-slate-200 overflow-hidden relative h-32">
                            @if($laporan->url_foto)
                                <img src="{{ asset('storage/' . $laporan->url_foto) }}" alt="Foto Awal" class="absolute inset-0 w-full h-full object-cover">
                            @else
                                <div class="flex flex-col items-center justify-center">
                                    <i class="fa-solid fa-image text-3xl mb-1 opacity-50"></i>
                                    <span>Tidak ada foto</span>
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- PANEL AKSI ADMIN PUPR (PENGAJUAN BAST KE KECAMATAN) -->
    <div class="mt-6 bg-white p-6 rounded-xl shadow-sm border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Status Input Mandor Lapangan</p>
            <p class="text-sm font-bold text-slate-800 mt-1">
                @if($currentPersen >= 100)
                    <span class="text-emerald-600"><i class="fa-solid fa-circle-check mr-1"></i> Fisik Lapangan Telah Rampung 100%</span>
                @else
                    <span class="text-orange-600"><i class="fa-solid fa-person-digging mr-1"></i> Mandor Sedang Mengerjakan Fisik (Progres: {{ $currentPersen }}%)</span>
                @endif
            </p>
        </div>

        <div>
            @if($currentPersen >= 100 && $laporan->status_bast === 'SIAP_DIAJUKAN')
                <form action="{{ route('pupr.progres.ajukan-bast', $laporan->id_laporan) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin data fisik sudah sesuai dan siap diantarkan ke Kecamatan?')">
                    @csrf
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-xl font-bold text-sm shadow-md transition-all flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-paper-plane"></i> Ajukan Berkas BAST ke Kecamatan
                    </button>
                </form>
            @elseif($laporan->status_bast === 'MENUNGGU_VERIFIKASI' && $currentPersen >= 100)
                <span class="px-4 py-2 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-hourglass-half"></i> Sedang Ditinjau oleh Camat (Menunggu Verifikasi BAST)
                </span>
            @elseif($laporan->status_bast === 'DITOLAK')
                <span class="px-4 py-2 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-triangle-exclamation"></i> Ditolak Camat — Menunggu Revisi Mandor di Mobile
                </span>
            @elseif($laporan->status_bast === 'DIVERIFIKASI' || $laporan->id_status == 3)
                <span class="px-4 py-2 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i> Proyek Telah Disetujui Camat &amp; Resmi Selesai
                </span>
            @else
                <span class="text-xs text-slate-400 font-medium italic">
                    *Tombol pengajuan BAST ke Kecamatan akan aktif setelah mandor menyelesaikan fisik 100% di mobile.
                </span>
            @endif
        </div>
    </div>

    <!-- RIWAYAT LOG PROGRES LAPANGAN -->
    <div class="mt-8 bg-white p-6 rounded-xl shadow-sm border border-slate-100">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="font-bold text-base text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-teal-600"></i> Riwayat Log Progres Lapangan
            </h3>
            <span class="text-xs text-slate-500 font-semibold">{{ $laporan->logProses ? $laporan->logProses->count() : 0 }} Entri Tercatat</span>
        </div>

        @if($laporan->logProses && $laporan->logProses->count() > 0)
        <div class="space-y-4">
            @foreach($laporan->logProses->sortByDesc('created_at') as $log)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800">
                            {{ $log->pengguna->nama_lengkap ?? ($log->timLapangan->nama_tim ?? 'Mandor Lapangan') }}
                        </span>
                        <span class="text-xs font-bold text-slate-700">
                            {{ $log->catatan_update }}
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-400 font-medium shrink-0">
                        <i class="fa-regular fa-calendar-check mr-1"></i> {{ $log->created_at->format('d M Y, H:i') }} WIB ({{ $log->time_ago }})
                    </span>
                </div>
                @if($log->url_foto_selesai)
                <div class="mt-3">
                    <img src="{{ asset('storage/' . $log->url_foto_selesai) }}" alt="Foto Progres" class="w-48 h-32 object-cover rounded-lg border border-slate-200">
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-8 text-slate-400 text-xs">
            <i class="fa-solid fa-clipboard-list text-3xl mb-2 text-slate-300 block"></i>
            Belum ada log progres yang dikirim oleh mandor tim lapangan untuk laporan ini.
        </div>
        @endif
    </div>

</main>
@endsection

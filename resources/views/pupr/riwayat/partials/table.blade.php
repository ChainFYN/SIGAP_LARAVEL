<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    @if($riwayatLaporan->isEmpty())
        <div class="p-12 text-center text-slate-400">
            <i class="fa-solid fa-clipboard-list text-4xl mb-3 text-slate-300"></i>
            <p class="font-medium text-slate-600">
                @if(isset($timeFilter) && $timeFilter !== 'all')
                    Belum ada riwayat laporan pada rentang waktu ini.
                @elseif(isset($filterStatus) && $filterStatus !== 'semua')
                    Belum ada riwayat laporan dengan filter progres ini.
                @else
                    Belum ada riwayat laporan penanganan.
                @endif
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase font-extrabold text-slate-500 tracking-wider">
                        <th class="py-4 px-6">Tiket & Lokasi</th>
                        <th class="py-4 px-6">Capaian Progres</th>
                        <th class="py-4 px-6">Status Validasi (100%)</th>
                        <th class="py-4 px-6">Update Terakhir</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @foreach($riwayatLaporan as $laporan)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <!-- Tiket & Jalan -->
                        <td class="py-4 px-6">
                            <div class="font-bold text-slate-900">{{ $laporan->kode_tiket }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                <i class="fa-solid fa-location-dot text-amber-500 mr-1"></i>
                                {{ $laporan->jalan->nama_jalan ?? 'Lokasi tidak terdata' }}
                            </div>
                        </td>

                        <!-- Progres Bar & Badge -->
                        <td class="py-4 px-6">
                            <div class="w-48">
                                <div class="flex justify-between items-center mb-1 text-xs font-bold">
                                    <span class="text-slate-700">{{ $laporan->progres_persen }}%</span>
                                    <span class="text-[11px] text-slate-400">
                                        @if($laporan->progres_persen < 100)
                                            @if($laporan->progres_persen == 25)
                                                Pengecekan
                                            @elseif($laporan->progres_persen == 50)
                                                Persiapan Material
                                            @elseif($laporan->progres_persen == 75)
                                                Pengerjaan Fisik
                                            @elseif($laporan->progres_persen == 0)
                                                Siap Dikerjakan
                                            @else
                                                Pengerjaan Lapangan
                                            @endif
                                        @elseif($laporan->status_validasi_100 === 'tervalidasi')
                                            Selesai (ACC)
                                        @elseif($laporan->status_validasi_100 === 'tidak_tervalidasi')
                                            Revisi Kecamatan
                                        @else
                                            Menunggu ACC
                                        @endif
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                    @php
                                        $barColor = 'bg-amber-500';
                                        if ($laporan->progres_persen == 0) {
                                            $barColor = 'bg-slate-300';
                                        } elseif ($laporan->progres_persen >= 100) {
                                            if ($laporan->status_validasi_100 === 'tervalidasi') {
                                                $barColor = 'bg-emerald-500';
                                            } elseif ($laporan->status_validasi_100 === 'tidak_tervalidasi') {
                                                $barColor = 'bg-rose-500';
                                            } else {
                                                $barColor = 'bg-sky-500';
                                            }
                                        }
                                    @endphp
                                    <div class="h-2.5 rounded-full transition-all duration-300 {{ $barColor }}"
                                         @style(['width: ' . max(4, (int) $laporan->progres_persen) . '%'])></div>
                                </div>
                            </div>
                        </td>

                        <!-- Status Validasi Khusus 100% -->
                        <td class="py-4 px-6">
                            @if($laporan->progres_persen >= 100)
                                @if($laporan->status_validasi_100 === 'menunggu_validasi')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fa-solid fa-clock-rotate-left animate-spin text-[10px]"></i>
                                        Menunggu Validasi
                                    </span>
                                @elseif($laporan->status_validasi_100 === 'tervalidasi')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                        Tervalidasi
                                    </span>
                                @elseif($laporan->status_validasi_100 === 'tidak_tervalidasi')
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                                            Tidak Tervalidasi
                                        </span>
                                        @if($laporan->catatan_bast)
                                            <span class="text-[11px] text-rose-600 italic">"{{ \Illuminate\Support\Str::limit($laporan->catatan_bast, 35) }}"</span>
                                        @endif
                                    </div>
                                @endif
                            @elseif($laporan->progres_persen == 0)
                                <span class="text-xs text-slate-400 italic">Siap Dikerjakan</span>
                            @else
                                <span class="text-xs text-slate-400 italic">Tahap Pengerjaan</span>
                            @endif
                        </td>

                        <!-- Update Terakhir -->
                        <td class="py-4 px-6 text-xs text-slate-500">
                            {{ $laporan->updated_at ? $laporan->updated_at->diffForHumans() : '-' }}
                        </td>

                        <!-- Aksi Pantau (View Only) -->
                        <td class="py-4 px-6 text-right">
                            <a href="{{ route('pupr.progres.show', $laporan->id_laporan) }}"
                               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all shadow-xs {{ $laporan->status_validasi_100 === 'tidak_tervalidasi' ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-slate-900 hover:bg-slate-800 text-white' }}">
                                <i class="fa-solid fa-eye"></i>
                                {{ $laporan->status_validasi_100 === 'tidak_tervalidasi' ? 'Lihat Revisi' : 'Lihat Progres' }}
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="flex flex-col gap-4">
    @forelse($recentLaporan as $item)
        @php
            $isTerverifikasi = $item->id_status == 3
                || in_array($item->status_bast ?? '', ['DIVERIFIKASI', 'DITERIMA'], true);

            $logs = $item->relationLoaded('logProses') ? $item->logProses : collect();
            $latestLog = $logs->sortByDesc('id_log')->sortByDesc('created_at')->first();
            $fotoHasilPupr = $logs->whereNotNull('url_foto_selesai')
                ->where('url_foto_selesai', '!=', '')
                ->sortByDesc('id_log')
                ->sortByDesc('created_at')
                ->first()?->url_foto_selesai;

            $fotoTampil = ($isTerverifikasi && !empty($fotoHasilPupr))
                ? $fotoHasilPupr
                : $item->url_foto;
        @endphp

        <div class="bg-white rounded-2xl p-4 border {{ $isTerverifikasi ? 'border-emerald-200' : ($item->tingkat_bahaya === 'Bahaya Tinggi' ? 'border-red-200 ring-1 ring-red-500/20' : 'border-slate-200') }} shadow-xs flex flex-col sm:flex-row gap-5 relative overflow-hidden transition-all hover:shadow-md">
            @if($isTerverifikasi)
                <div class="absolute top-0 left-0 w-1.5 h-full bg-emerald-500"></div>
            @elseif($item->tingkat_bahaya === 'Bahaya Tinggi')
                <div class="absolute top-0 left-0 w-1.5 h-full bg-red-500"></div>
            @endif

            <!-- Foto Thumbnail -->
            <div class="w-full sm:w-44 h-32 rounded-xl overflow-hidden relative shrink-0 bg-slate-100">
                @if($fotoTampil)
                    <img src="{{ asset('storage/' . $fotoTampil) }}" alt="Foto kondisi jalan" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-slate-400 flex-col gap-1">
                        <i class="fa-solid fa-image text-2xl"></i>
                        <span class="text-[10px]">Foto tidak ada</span>
                    </div>
                @endif
                <div class="absolute top-2 left-2 {{ $item->tingkat_bahaya === 'Bahaya Tinggi' ? 'bg-red-600' : ($item->tingkat_bahaya === 'Sedang' ? 'bg-amber-500' : 'bg-slate-700') }} text-white text-[10px] font-extrabold px-2 py-0.5 rounded uppercase tracking-wider">
                    {{ $item->tingkat_bahaya }}
                </div>
                @if($isTerverifikasi && !empty($fotoHasilPupr))
                    <div class="absolute bottom-2 right-2 bg-emerald-600/95 text-white text-[9px] font-bold px-2 py-0.5 rounded">
                        Hasil PUPR
                    </div>
                @endif
            </div>

            <!-- Laporan Info -->
            <div class="flex-1 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <div class="text-[11px] font-mono font-bold text-slate-500">
                            LP-{{ $item->created_at->format('Y') }}-{{ str_pad($item->id_laporan, 4, '0', STR_PAD_LEFT) }}
                        </div>

                        <!-- Status Badge -->
                        @php
                            $badgeBg = 'bg-slate-100 text-slate-700 border-slate-200';
                            $dotColor = 'bg-slate-400';
                            $statusLabel = $item->status->nama_status ?? 'Menunggu';
                            if($isTerverifikasi) {
                                $badgeBg = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                                $dotColor = 'bg-emerald-500';
                                $statusLabel = 'Selesai & Terverifikasi';
                            } elseif($item->id_status == 1) {
                                $badgeBg = 'bg-amber-50 text-amber-800 border-amber-200';
                                $dotColor = 'bg-amber-500';
                            } elseif($item->id_status == 2) {
                                $badgeBg = 'bg-blue-50 text-blue-800 border-blue-200';
                                $dotColor = 'bg-blue-500';
                            } elseif($item->id_status == 4) {
                                $badgeBg = 'bg-red-50 text-red-800 border-red-200';
                                $dotColor = 'bg-red-500';
                            }
                        @endphp
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border {{ $badgeBg }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }}"></span>
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <h3 class="text-sm font-extrabold text-slate-900 mb-1">
                        {{ $item->jalan->nama_jalan ?? '-' }}
                        <span class="font-normal text-slate-500 text-xs">
                            ({{ $item->jalan->desa->nama_desa ?? '-' }}, Kec. {{ $item->jalan->desa->kecamatan->nama_kecamatan ?? '-' }})
                        </span>
                    </h3>

                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded border border-slate-200">
                            <i class="fa-solid fa-tag text-[9px] mr-1"></i>{{ $item->kategori->nama_kategori ?? 'Umum' }}
                        </span>
                        <span class="text-[10px] text-slate-400">
                            <i class="fa-regular fa-calendar mr-1"></i>{{ $item->created_at->format('d M Y, H:i') }} WIB
                        </span>
                        @if($isTerverifikasi)
                            <span class="text-[10px] font-bold bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded border border-emerald-200">
                                <i class="fa-solid fa-circle-check text-[9px] mr-1"></i>Diverifikasi Kecamatan
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                        {{ $item->deskripsi }}
                    </p>

                    @if($isTerverifikasi)
                        <div class="mt-2.5 px-3 py-2 rounded-xl bg-emerald-50/80 border border-emerald-200/80 text-[11px] text-emerald-950 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    <i class="fa-solid fa-helmet-safety mr-1 text-emerald-600"></i>
                                    Pelaksana: <strong>{{ $item->timLapangan->nama_tim ?? 'Tim PUPR' }}</strong>
                                    @if(!empty($item->no_bast))
                                        • No. BAST: <span class="font-mono font-bold">{{ $item->no_bast }}</span>
                                    @endif
                                </span>
                                @if(!empty($item->tgl_verifikasi_bast))
                                    <span class="text-[10px] text-emerald-700 font-semibold">
                                        ACC {{ \Carbon\Carbon::parse($item->tgl_verifikasi_bast)->format('d M Y') }}
                                    </span>
                                @elseif($latestLog?->created_at)
                                    <span class="text-[10px] text-emerald-700 font-semibold">
                                        Update {{ \Carbon\Carbon::parse($latestLog->created_at)->format('d M Y') }}
                                    </span>
                                @endif
                            </div>
                            @if(!empty($item->catatan_bast))
                                <div class="text-[11px] text-emerald-800 line-clamp-1">
                                    Catatan Kecamatan: {{ $item->catatan_bast }}
                                </div>
                            @elseif(!empty($latestLog?->catatan_update))
                                <div class="text-[11px] text-emerald-800 line-clamp-1">
                                    Hasil Pekerjaan: {{ $latestLog->catatan_update }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <div class="text-[11px] text-slate-500">
                        @if($item->latitude && $item->longitude)
                            <span class="text-emerald-700 font-semibold"><i class="fa-solid fa-location-dot mr-1"></i>GPS Terdata</span>
                        @else
                            <span class="text-slate-400"><i class="fa-solid fa-location-crosshairs mr-1"></i>Tanpa GPS</span>
                        @endif
                    </div>
                    <a href="{{ route('warga.laporan.show', $item->id_laporan) }}" class="text-xs font-bold text-slate-900 hover:text-brand-600 flex items-center gap-1.5 group">
                        <span>Detail Penanganan</span>
                        <i class="fa-solid fa-chevron-right text-[10px] transition-transform group-hover:translate-x-1"></i>
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl p-10 border border-slate-200 text-center">
            <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                <i class="fa-regular fa-folder-open text-2xl"></i>
            </div>
            <h4 class="text-base font-extrabold text-slate-900 mb-1">Belum Ada Laporan</h4>
            <p class="text-xs text-slate-500 max-w-sm mx-auto mb-5 leading-relaxed">
                Belum ada riwayat laporan atau hasil pekerjaan PUPR yang terverifikasi.
            </p>
        </div>
    @endforelse
</div>

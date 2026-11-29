@extends('pupr.layouts.app')

@section('title', 'Riwayat Penanganan Laporan - PUPR')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- TOP HEADER & TIME FILTER -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Riwayat Penanganan Laporan</h1>
        </div>

        <!-- Filter Hari / Waktu (Pojok Kanan Atas seperti di Dashboard) -->
        <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl self-start md:self-auto overflow-x-auto max-w-full text-xs">
            <span class="px-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider hidden sm:inline-flex items-center gap-1">
                <i class="fa-regular fa-calendar text-[11px]"></i> Filter:
            </span>
            <button type="button" onclick="filterWaktu('all', this)"
               class="filter-waktu-btn px-3 py-1.5 rounded-lg font-bold transition-all whitespace-nowrap {{ $timeFilter === 'all' || !$timeFilter ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                Semua
            </button>
            <button type="button" onclick="filterWaktu('hari_ini', this)"
               class="filter-waktu-btn px-3 py-1.5 rounded-lg font-bold transition-all whitespace-nowrap {{ $timeFilter === 'hari_ini' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                Hari Ini
            </button>
            <button type="button" onclick="filterWaktu('1_minggu', this)"
               class="filter-waktu-btn px-3 py-1.5 rounded-lg font-bold transition-all whitespace-nowrap {{ $timeFilter === '1_minggu' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                1 Minggu Terakhir
            </button>
            <button type="button" onclick="filterWaktu('1_bulan', this)"
               class="filter-waktu-btn px-3 py-1.5 rounded-lg font-bold transition-all whitespace-nowrap {{ $timeFilter === '1_bulan' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                Sebulan Terakhir
            </button>
        </div>
    </div>

    <!-- FILTER PROGRES (DROPDOWN DI SEBELAH KANAN) -->
    <div class="flex items-center justify-end mb-6">
        <div class="flex items-center gap-2">
            <label for="filter-status-select" class="text-xs font-bold text-slate-500 whitespace-nowrap flex items-center gap-1.5">
                <i class="fa-solid fa-filter text-slate-400"></i> Filter Progres:
            </label>
            <div class="relative min-w-[240px]">
                <select id="filter-status-select" onchange="filterRiwayat(this.value)"
                    class="w-full appearance-none bg-white border border-slate-200 hover:border-slate-300 text-slate-800 text-xs font-bold rounded-xl pl-3.5 pr-8 py-2.5 shadow-xs focus:outline-hidden focus:ring-2 focus:ring-[#0B4F6C]/20 focus:border-[#0B4F6C] transition-all cursor-pointer">
                    <option value="semua" {{ $filterStatus === 'semua' || !$filterStatus ? 'selected' : '' }}>Semua Progres</option>
                    <option value="0" {{ $filterStatus === '0' ? 'selected' : '' }}>0% (Siap Dikerjakan)</option>
                    <option value="25" {{ $filterStatus === '25' ? 'selected' : '' }}>25% (Pengecekan Lokasi)</option>
                    <option value="50" {{ $filterStatus === '50' ? 'selected' : '' }}>50% (Persiapan Material)</option>
                    <option value="75" {{ $filterStatus === '75' ? 'selected' : '' }}>75% (Pengerjaan Fisik)</option>
                    <option value="100_belum_acc" {{ $filterStatus === '100_belum_acc' ? 'selected' : '' }}>100% Belum di-ACC</option>
                    <option value="100_sudah_acc" {{ $filterStatus === '100_sudah_acc' || $filterStatus === '100' ? 'selected' : '' }}>100% Sudah di-ACC</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400">
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel / List Riwayat (Container AJAX) -->
    <div id="riwayat-table-container">
        @include('pupr.riwayat.partials.table')
    </div>
</div>

<script>
let currentStatus = '{{ $filterStatus ?? "semua" }}';
let currentWaktu = '{{ $timeFilter ?? "all" }}';

function loadRiwayatData() {
    const container = document.getElementById('riwayat-table-container');
    if (!container) return;

    container.style.opacity = '0.5';

    const url = new URL(window.location.origin + window.location.pathname);
    if (currentStatus && currentStatus !== 'semua') {
        url.searchParams.set('status', currentStatus);
    }
    if (currentWaktu && currentWaktu !== 'all') {
        url.searchParams.set('waktu', currentWaktu);
    }

    const currentParams = new URL(window.location).searchParams;
    const search = currentParams.get('search');
    if (search) {
        url.searchParams.set('search', search);
    }

    window.history.replaceState({}, '', url);

    fetch(url.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.text())
    .then(html => {
        container.innerHTML = html;
        container.style.opacity = '1';
    })
    .catch(error => {
        console.error('Error filter riwayat:', error);
        container.style.opacity = '1';
    });
}

function filterWaktu(waktu, el) {
    currentWaktu = waktu;
    document.querySelectorAll('.filter-waktu-btn').forEach(btn => {
        btn.className = 'filter-waktu-btn px-3 py-1.5 rounded-lg font-bold transition-all whitespace-nowrap text-slate-600 hover:text-slate-900';
    });
    el.className = 'filter-waktu-btn px-3 py-1.5 rounded-lg font-bold transition-all whitespace-nowrap bg-white text-slate-900 shadow-xs';
    loadRiwayatData();
}

function filterRiwayat(status) {
    currentStatus = status;
    const select = document.getElementById('filter-status-select');
    if (select && select.value !== status) {
        select.value = status;
    }
    loadRiwayatData();
}
</script>
@endsection

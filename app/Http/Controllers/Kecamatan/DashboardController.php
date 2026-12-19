<?php

namespace App\Http\Controllers\Kecamatan;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const PRIORITY_QUEUE_LIMIT = 6;

    private const SLA_ALERT_LIMIT = 3;

    /**
     * Menampilkan dashboard admin kecamatan beserta ringkasan KPI dan antrean prioritas.
     */
    public function index(Request $request): View
    {
        $timeFilter = (string) $request->query('waktu', 'all');
        $priorityReports = $this->getPriorityReports($timeFilter);

        if ($request->ajax()) {
            return view('kecamatan.partials.antrean_list', compact('priorityReports'));
        }

        $metrics = $this->getDashboardMetrics($timeFilter);
        $slaAlerts = $this->getSlaAlerts($timeFilter);
        $filterLabel = Laporan::timeFilterLabel($timeFilter);

        return view('kecamatan.dashboard', [
            'perluTindakanCount' => $metrics['perluTindakanCount'],
            'menungguValidasiCount' => $metrics['menungguValidasiCount'],
            'terverifikasiCount' => $metrics['terverifikasiCount'],
            'ditolakCount' => $metrics['ditolakCount'],
            'totalResolvedRuas' => $metrics['totalResolvedRuas'],
            'priorityReports' => $priorityReports,
            'slaAlerts' => $slaAlerts,
            'timeFilter' => $timeFilter,
            'filterLabel' => $filterLabel,
        ]);
    }

    /**
     * Menghitung ringkasan angka KPI pada dashboard kecamatan sesuai filter waktu.
     *
     * @return array{
     *     menungguValidasiCount: int,
     *     terverifikasiCount: int,
     *     ditolakCount: int,
     *     perluTindakanCount: int,
     *     totalResolvedRuas: int
     * }
     */
    private function getDashboardMetrics(string $timeFilter): array
    {
        $menungguValidasiCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_MENUNGGU)
            ->count()
            + Laporan::createdWithinTimeFilter($timeFilter)
                ->where('status_bast', Laporan::BAST_MENUNGGU)
                ->count();

        $terverifikasiCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_DIPROSES)
            ->where(function ($query): void {
                $query->whereNull('status_bast')
                    ->orWhere('status_bast', Laporan::BAST_DITOLAK);
            })
            ->count();

        $ditolakCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_DITOLAK)
            ->count();

        $perluTindakanCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('tingkat_bahaya', Laporan::BAHAYA_TINGGI)
            ->where('id_status', Laporan::STATUS_MENUNGGU)
            ->count();

        $totalResolvedRuas = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_SELESAI)
            ->where(function ($query): void {
                $query->where('status_bast', Laporan::BAST_DIVERIFIKASI)
                    ->orWhereNull('status_bast');
            })
            ->count();

        return [
            'menungguValidasiCount' => $menungguValidasiCount,
            'terverifikasiCount' => $terverifikasiCount,
            'ditolakCount' => $ditolakCount,
            'perluTindakanCount' => $perluTindakanCount,
            'totalResolvedRuas' => $totalResolvedRuas,
        ];
    }

    /**
     * Mengambil daftar antrean validasi prioritas yang diurutkan berdasarkan tingkat bahaya.
     *
     * @return Collection<int, Laporan>
     */
    private function getPriorityReports(string $timeFilter): Collection
    {
        return Laporan::with(['pengguna', 'jalan.desa', 'kategori', 'status'])
            ->createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_MENUNGGU)
            ->orderByUrgency()
            ->take(self::PRIORITY_QUEUE_LIMIT)
            ->get();
    }

    /**
     * Mengambil daftar laporan bahaya tinggi yang masih menunggu validasi untuk peringatan SLA.
     *
     * @return Collection<int, Laporan>
     */
    private function getSlaAlerts(string $timeFilter): Collection
    {
        return Laporan::with(['pengguna', 'jalan', 'kategori'])
            ->createdWithinTimeFilter($timeFilter)
            ->where('tingkat_bahaya', Laporan::BAHAYA_TINGGI)
            ->where('id_status', Laporan::STATUS_MENUNGGU)
            ->take(self::SLA_ALERT_LIMIT)
            ->get();
    }
}

<?php

namespace App\Http\Controllers\Pupr;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\TimLapangan;
use App\Notifications\LaporanPUPRNotification;
use App\Notifications\LaporanWargaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class TimLapanganController extends Controller
{
    public function index()
    {
        if (! session()->has('pupr_id')) {
            return redirect()->route('warga.login')->withErrors(['login' => 'Silakan login terlebih dahulu.']);
        }

        // Pastikan 4 tim standar tersedia di database
        if (TimLapangan::count() < 4) {
            $defaultTeams = [
                ['nama_tim' => 'Tim 1', 'jumlah_personel' => 5, 'status' => 'Di Lapangan'],
                ['nama_tim' => 'Tim 2', 'jumlah_personel' => 4, 'status' => 'Di Lapangan'],
                ['nama_tim' => 'Tim 3', 'jumlah_personel' => 6, 'status' => 'Tersedia'],
                ['nama_tim' => 'Tim 4', 'jumlah_personel' => 5, 'status' => 'Tersedia'],
            ];

            foreach ($defaultTeams as $dTeam) {
                TimLapangan::firstOrCreate(
                    ['nama_tim' => $dTeam['nama_tim']],
                    [
                        'jumlah_personel' => $dTeam['jumlah_personel'],
                        'status' => $dTeam['status'],
                    ]
                );
            }
        }

        // Ambil data seluruh tim lapangan beserta relasi laporan
        $timLapangan = TimLapangan::with(['laporan' => function ($q) {
            $q->with(['kategori', 'jalan.desa.kecamatan', 'logProses', 'status', 'pengguna']);
        }])->orderBy('id_tim', 'asc')->get();

        // Cari laporan aktif yang sedang ditangani oleh masing-masing tim
        foreach ($timLapangan as $tim) {
            $activeLaporan = $tim->laporan
                ->whereIn('id_status', [1, 2])
                ->where('status_bast', '!=', 'DIVERIFIKASI')
                ->sortByDesc('created_at')
                ->first();

            if (! $activeLaporan && $tim->status === 'Di Lapangan') {
                $tim->update(['status' => 'Tersedia']);
                $tim->status = 'Tersedia';
            }

            if ($activeLaporan) {
                $latestLog = $activeLaporan->logProses->sortByDesc('created_at')->first();
                $persen = 0;

                if ($activeLaporan->id_status == 3 || $activeLaporan->status_bast === 'DIVERIFIKASI' || $activeLaporan->status_bast === 'MENUNGGU_VERIFIKASI') {
                    $persen = 100;
                } elseif ($latestLog && preg_match('/Progres\s*(\d+)%/i', $latestLog->catatan_update, $matches)) {
                    $persen = (int) $matches[1];
                } else {
                    $persen = 0;
                }

                $statusName = $activeLaporan->status->nama_status ?? 'Menunggu Validasi';
                if ($activeLaporan->id_status == 1) {
                    $persen = 0;
                    $statusName = 'Menunggu Validasi';
                } elseif ($activeLaporan->status_bast === 'DITOLAK') {
                    $statusName = 'Revisi Kecamatan';
                } elseif ($activeLaporan->status_bast === 'MENUNGGU_VERIFIKASI') {
                    $statusName = 'Menunggu ACC Kecamatan';
                } elseif ($activeLaporan->id_status == 3 || $activeLaporan->status_bast === 'DIVERIFIKASI') {
                    $statusName = 'Selesai (ACC)';
                }

                $activeLaporan->progres_persen = $persen;
                $activeLaporan->label_status_penanganan = "{$persen}% - {$statusName}";
                $tim->active_laporan = $activeLaporan;
            } else {
                $tim->active_laporan = null;
            }
        }

        $totalTim = $timLapangan->count();
        $timPenugasan = $timLapangan->filter(function ($t) {
            return $t->active_laporan !== null || $t->status === 'Di Lapangan';
        })->count();
        $timSiaga = max(0, $totalTim - $timPenugasan);

        $laporanTersedia = Laporan::with(['jalan.desa.kecamatan', 'kategori'])
            ->whereIn('id_status', [1, 2])
            ->whereNull('id_tim')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pupr.tim-lapangan.index', compact(
            'timLapangan',
            'totalTim',
            'timPenugasan',
            'timSiaga',
            'laporanTersedia'
        ));
    }

    public function tugaskan(Request $request, $id)
    {
        $request->validate([
            'id_laporan' => 'required|exists:laporan,id_laporan',
        ]);

        $tim = TimLapangan::findOrFail($id);
        $tim->update(['status' => 'Di Lapangan']);

        $laporan = Laporan::with(['jalan.desa.kecamatan', 'pengguna'])->findOrFail($request->id_laporan);
        $laporan->update([
            'id_tim' => $tim->id_tim,
            'id_status' => 2, // Diproses PUPR
        ]);

        DB::table('log_proses')->insert([
            'id_laporan' => $laporan->id_laporan,
            'id_pengguna' => session('pupr_id'),
            'id_tim' => $tim->id_tim,
            'id_status' => 2,
            'catatan_update' => 'Penugasan '.$tim->nama_tim.' ke ruas jalan.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kodeTiket = $this->formatKodeTiket($laporan);
        $this->kirimNotifikasiPenugasan($laporan, $tim, $kodeTiket);

        return back()->with('success', "{$tim->nama_tim} berhasil ditugaskan untuk penanganan {$kodeTiket}.");
    }

    public function tugaskanLaporan(Request $request, $id)
    {
        $request->validate([
            'id_tim' => 'required|exists:tim_lapangan,id_tim',
        ]);

        $tim = TimLapangan::findOrFail($request->id_tim);
        $laporan = Laporan::with(['jalan.desa.kecamatan', 'pengguna'])->findOrFail($id);

        $tim->update(['status' => 'Di Lapangan']);

        $laporan->update([
            'id_tim' => $tim->id_tim,
            'id_status' => 2, // Diproses PUPR
        ]);

        DB::table('log_proses')->insert([
            'id_laporan' => $laporan->id_laporan,
            'id_pengguna' => session('pupr_id'),
            'id_tim' => $tim->id_tim,
            'id_status' => 2,
            'catatan_update' => 'Penugasan '.$tim->nama_tim.' ke ruas jalan dari Dashboard PUPR.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kodeTiket = $this->formatKodeTiket($laporan);
        $this->kirimNotifikasiPenugasan($laporan, $tim, $kodeTiket);

        return back()->with('success', "{$tim->nama_tim} berhasil ditugaskan untuk penanganan {$kodeTiket}.");
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:Tersedia,Di Lapangan,Standby',
        ]);

        $tim = TimLapangan::findOrFail($id);
        $tim->update([
            'status' => $request->status,
        ]);

        if ($request->status === 'Tersedia' || $request->status === 'Standby') {
            Laporan::where('id_tim', $tim->id_tim)
                ->whereIn('id_status', [1, 2])
                ->update(['id_tim' => null]);
        }

        return back()->with('success', 'Status tim berhasil diupdate.');
    }

    public function updatePersonel(Request $request, $id)
    {
        $request->validate([
            'jumlah_personel' => 'required|integer|min:1',
        ]);

        $tim = TimLapangan::findOrFail($id);
        $tim->update([
            'jumlah_personel' => $request->jumlah_personel,
        ]);

        return back()->with('success', 'Jumlah personel berhasil diupdate.');
    }

    private function formatKodeTiket(Laporan $laporan): string
    {
        $tahun = $laporan->created_at ? $laporan->created_at->format('Y') : date('Y');

        return 'LP-'.$tahun.'-'.str_pad((string) $laporan->id_laporan, 4, '0', STR_PAD_LEFT);
    }

    private function kirimNotifikasiPenugasan(Laporan $laporan, TimLapangan $tim, string $kodeTiket): void
    {
        $namaJalan = $laporan->jalan->nama_jalan
            ?? $laporan->nama_jalan
            ?? $laporan->lokasi_patokan
            ?? 'Ruas Jalan';

        $mandorList = Pengguna::where('id_tim', $tim->id_tim)
            ->where('id_peran', 5)
            ->get();

        if ($mandorList->isNotEmpty()) {
            Notification::send(
                $mandorList,
                new LaporanPUPRNotification(
                    tipe: 'disposisi_baru',
                    judul: "Disposisi Baru: {$kodeTiket}",
                    pesan: "{$tim->nama_tim} ditugaskan menangani {$namaJalan}.",
                    idLaporan: (int) $laporan->id_laporan,
                    url: route('pupr.dashboard'),
                )
            );
        }

        if ($laporan->pengguna && class_exists(LaporanWargaNotification::class)) {
            $laporan->pengguna->notify(
                new LaporanWargaNotification(
                    tipe: 'diproses_pupr',
                    judul: "Penanganan Dimulai: {$kodeTiket}",
                    pesan: "Laporan di {$namaJalan} telah ditugaskan ke {$tim->nama_tim} PUPR.",
                    idLaporan: (int) $laporan->id_laporan,
                    url: route('warga.laporan.show', $laporan->id_laporan),
                )
            );
        }
    }
}

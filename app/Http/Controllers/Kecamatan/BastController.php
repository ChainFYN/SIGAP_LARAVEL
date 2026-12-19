<?php

namespace App\Http\Controllers\Kecamatan;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\LogProses;
use App\Models\Pengguna;
use App\Models\TimLapangan;
use App\Notifications\LaporanPUPRNotification;
use App\Notifications\LaporanWargaNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class BastController extends Controller
{
    /**
     * Menampilkan halaman verifikasi berkas hasil pekerjaan PUPR (BAST) oleh kecamatan.
     */
    public function index(Request $request): View
    {
        $timeFilter = (string) $request->query('waktu', 'all');
        $tab = $request->query('tab', 'antrean') === 'selesai' ? 'selesai' : 'antrean';
        $search = (string) $request->query('search', '');
        $selectedId = $request->query('ticket');

        $antreanScope = function (Builder $query): Builder {
            return $query->where(function (Builder $subQuery): void {
                $subQuery->where('status_bast', Laporan::BAST_MENUNGGU)
                    ->orWhere(function (Builder $legacyQuery): void {
                        $legacyQuery->where('id_status', Laporan::STATUS_SELESAI)
                            ->whereNull('status_bast');
                    });
            });
        };

        $selesaiScope = function (Builder $query): Builder {
            return $query->where('id_status', Laporan::STATUS_SELESAI)
                ->where('status_bast', Laporan::BAST_DIVERIFIKASI);
        };

        $antreanCount = $antreanScope(Laporan::activityWithinTimeFilter($timeFilter))->count();
        $selesaiCount = $selesaiScope(Laporan::activityWithinTimeFilter($timeFilter))->count();

        $query = Laporan::with(['jalan.desa.kecamatan', 'kategori', 'pengguna', 'logProses'])
            ->activityWithinTimeFilter($timeFilter);
        $query = $tab === 'selesai' ? $selesaiScope($query) : $antreanScope($query);

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('id_laporan', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('pengguna', fn ($userQuery) => $userQuery->where('nama_lengkap', 'like', "%{$search}%"))
                    ->orWhereHas('jalan', fn ($roadQuery) => $roadQuery->where('nama_jalan', 'like', "%{$search}%"));
            });
        }

        $laporan_bast = $query->orderBy('updated_at', 'desc')->get();

        $activeBast = $selectedId
            ? $laporan_bast->firstWhere('id_laporan', (int) $selectedId)
            : null;

        if (! $activeBast && $laporan_bast->isNotEmpty()) {
            $activeBast = $laporan_bast->first();
        }

        $filterLabel = Laporan::timeFilterLabel($timeFilter);

        $viewData = compact(
            'laporan_bast',
            'activeBast',
            'tab',
            'antreanCount',
            'selesaiCount',
            'timeFilter',
            'filterLabel',
            'search'
        );

        if ($request->ajax()) {
            return view('kecamatan.bast.partials.workspace', $viewData);
        }

        return view('kecamatan.bast.index', $viewData);
    }

    /**
     * Memproses keputusan akhir verifikasi Laporan PUPR (ACC selesai atau tolak untuk revisi).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $kecamatanId = (int) session('kecamatan_id');
        abort_if($kecamatanId <= 0, 403, 'Sesi verifikator kecamatan tidak valid.');

        $validated = $request->validate([
            'action' => ['nullable', 'in:acc,reject'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $laporan = Laporan::with(['jalan', 'pengguna'])->findOrFail($id);
        $action = $validated['action'] ?? 'acc';
        $catatan = trim((string) ($validated['catatan'] ?? ''));

        if ($action === 'acc') {
            $this->approveBastReport($laporan, $kecamatanId, $catatan);

            return redirect()->route('kecamatan.bast.index')
                ->with('status', "Laporan PUPR LP-{$laporan->id_laporan} berhasil diverifikasi & dikirim ke warga!")
                ->with('status_type', 'success');
        }

        $this->rejectBastReport($laporan, $kecamatanId, $catatan);

        return redirect()->route('kecamatan.bast.index')
            ->with('status', "Laporan PUPR LP-{$laporan->id_laporan} ditolak dan dikembalikan ke Dinas PUPR untuk perbaikan.")
            ->with('status_type', 'warning');
    }

    /**
     * Mengesahkan pekerjaan 100% dari PUPR, membebaskan tim lapangan, dan mengirim notifikasi.
     */
    private function approveBastReport(Laporan $laporan, int $kecamatanId, string $catatan): void
    {
        $resolvedNote = $catatan !== ''
            ? $catatan
            : 'Telah dilakukan uji petik lapangan dan disetujui Laporan PUPR.';

        DB::transaction(function () use ($laporan, $kecamatanId, $catatan, $resolvedNote): void {
            $laporan->update([
                'id_status' => Laporan::STATUS_SELESAI,
                'status_bast' => Laporan::BAST_DIVERIFIKASI,
                'catatan_bast' => $resolvedNote,
                'tgl_verifikasi_bast' => now(),
            ]);

            if ($laporan->id_tim) {
                TimLapangan::where('id_tim', $laporan->id_tim)
                    ->update(['status' => TimLapangan::STATUS_TERSEDIA]);
            }

            LogProses::create([
                'id_laporan' => $laporan->id_laporan,
                'id_pengguna' => $kecamatanId,
                'id_status' => Laporan::STATUS_SELESAI,
                'catatan_update' => 'Laporan PUPR diverifikasi Camat & diterbitkan ke warga. Catatan: '
                    .($catatan !== '' ? $catatan : 'Lolos uji petik & spesifikasi teknis.'),
            ]);
        });

        $this->notifyPuprOfficers(
            $laporan,
            'bast_disetujui',
            'Laporan PUPR Diverifikasi Camat (Selesai)',
            "Laporan PUPR LP-{$laporan->id_laporan} di ".($laporan->jalan->nama_jalan ?? 'jalan desa').' telah diverifikasi & disetujui oleh Camat.',
            route('pupr.riwayat', ['status' => '100'])
        );

        if ($laporan->pengguna) {
            $laporan->pengguna->notify(new LaporanWargaNotification(
                'laporan_selesai',
                'Jalan Selesai Diperbaiki & Laporan PUPR Sah',
                'Kabar baik! Perbaikan jalan di '.($laporan->jalan->nama_jalan ?? 'lokasi laporan Anda').' telah selesai 100% dan disahkan melalui Laporan PUPR.',
                $laporan->id_laporan,
                route('warga.laporan.show', $laporan->id_laporan)
            ));
        }
    }

    /**
     * Menolak berkas BAST dan mengembalikan laporan ke Dinas PUPR untuk perbaikan lapangan.
     */
    private function rejectBastReport(Laporan $laporan, int $kecamatanId, string $catatan): void
    {
        $rejectedNote = $catatan !== ''
            ? $catatan
            : 'Diminta perbaikan minor oleh Kecamatan.';

        DB::transaction(function () use ($laporan, $kecamatanId, $catatan, $rejectedNote): void {
            $laporan->update([
                'id_status' => Laporan::STATUS_DIPROSES,
                'status_bast' => Laporan::BAST_DITOLAK,
                'catatan_bast' => $rejectedNote,
                'tgl_verifikasi_bast' => now(),
            ]);

            LogProses::create([
                'id_laporan' => $laporan->id_laporan,
                'id_pengguna' => $kecamatanId,
                'id_status' => Laporan::STATUS_DIPROSES,
                'catatan_update' => 'Laporan PUPR ditolak oleh Camat. Diminta perbaikan lapangan: '
                    .($catatan !== '' ? $catatan : 'Perbaikan minor belum memenuhi toleransi.'),
            ]);
        });

        $this->notifyPuprOfficers(
            $laporan,
            'bast_ditolak',
            'Laporan PUPR Ditolak (Perlu Perbaikan)',
            "Laporan LP-{$laporan->id_laporan} perlu perbaikan: ".($catatan !== '' ? $catatan : 'Perbaikan minor belum sesuai.'),
            route('pupr.progres.show', $laporan->id_laporan)
        );
    }

    /**
     * Mengirim notifikasi hasil verifikasi BAST ke seluruh petugas PUPR.
     */
    private function notifyPuprOfficers(
        Laporan $laporan,
        string $type,
        string $title,
        string $message,
        string $url,
    ): void {
        $petugasPupr = Pengguna::where('id_peran', Pengguna::PERAN_PUPR)->get();
        if ($petugasPupr->isEmpty()) {
            return;
        }

        Notification::send($petugasPupr, new LaporanPUPRNotification(
            $type,
            $title,
            $message,
            $laporan->id_laporan,
            $url
        ));
    }
}

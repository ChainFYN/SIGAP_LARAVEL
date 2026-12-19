<?php

namespace App\Http\Controllers\Kecamatan;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Validasi;
use App\Notifications\LaporanPUPRNotification;
use App\Notifications\LaporanWargaNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class ValidationController extends Controller
{
    private const QUEUE_LIMIT = 20;

    private const ACCURACY_SCORE = 98.4;

    private const NOTE_ALLOWED_PATTERN = '/^[a-zA-Z0-9\s.,!?\-()]+$/u';

    /**
     * Menampilkan halaman antrean dan workspace validasi laporan warga oleh kecamatan.
     */
    public function index(Request $request): View
    {
        $timeFilter = (string) $request->query('waktu', 'all');
        $tab = (string) $request->query('tab', 'pending');
        $search = (string) $request->query('search', '');
        $selectedId = $request->query('ticket');

        $query = Laporan::with(['pengguna', 'jalan.desa.kecamatan', 'kategori', 'status', 'validasi'])
            ->createdWithinTimeFilter($timeFilter);

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('id_laporan', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('pengguna', fn ($userQuery) => $userQuery->where('nama_lengkap', 'like', "%{$search}%"))
                    ->orWhereHas('jalan', fn ($roadQuery) => $roadQuery->where('nama_jalan', 'like', "%{$search}%"));
            });
        }

        if (in_array($tab, ['diterima', 'selesai', 'resolved'], true)) {
            $query->whereIn('id_status', [Laporan::STATUS_DIPROSES, Laporan::STATUS_SELESAI]);
        } elseif (in_array($tab, ['ditolak', 'rejected'], true)) {
            $query->where('id_status', Laporan::STATUS_DITOLAK);
        } else {
            $tab = 'pending';
            $query->where('id_status', Laporan::STATUS_MENUNGGU);
        }

        $tickets = $query->orderByUrgency()
            ->take(self::QUEUE_LIMIT)
            ->get();

        $activeTicket = $selectedId
            ? Laporan::with(['pengguna', 'jalan.desa.kecamatan', 'kategori', 'status', 'validasi'])->find($selectedId)
            : null;

        if (! $activeTicket && $tickets->isNotEmpty()) {
            $activeTicket = $tickets->first();
        }

        $pendingCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_MENUNGGU)
            ->count();
        $diterimaCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->whereIn('id_status', [Laporan::STATUS_DIPROSES, Laporan::STATUS_SELESAI])
            ->count();
        $selesaiCount = $diterimaCount;
        $ditolakCount = Laporan::createdWithinTimeFilter($timeFilter)
            ->where('id_status', Laporan::STATUS_DITOLAK)
            ->count();

        $accuracyScore = self::ACCURACY_SCORE;
        $activeQueueToday = Laporan::where('id_status', Laporan::STATUS_MENUNGGU)
            ->where('tingkat_bahaya', Laporan::BAHAYA_TINGGI)
            ->count();
        $filterLabel = Laporan::timeFilterLabel($timeFilter);

        $viewData = compact(
            'tickets',
            'activeTicket',
            'tab',
            'search',
            'pendingCount',
            'diterimaCount',
            'selesaiCount',
            'ditolakCount',
            'accuracyScore',
            'activeQueueToday',
            'timeFilter',
            'filterLabel'
        );

        if ($request->ajax()) {
            return view('kecamatan.validation.partials.workspace', $viewData);
        }

        return view('kecamatan.validation.index', $viewData);
    }

    /**
     * Memproses keputusan validasi awal (ACC ke PUPR, tolak aduan, atau simpan draft) secara atomik.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $laporan = Laporan::with(['jalan', 'pengguna'])->findOrFail($id);
        $kecamatanId = (int) session('kecamatan_id');
        abort_if($kecamatanId <= 0, 403, 'Sesi verifikator kecamatan tidak valid.');

        $validated = $this->validateDispositionInput($request, $laporan->id_laporan);
        if ($validated instanceof RedirectResponse) {
            return $validated;
        }

        $action = $validated['action'];
        $catatan = $validated['catatan'];

        $result = match ($action) {
            'acc' => $this->approveReport($laporan, $kecamatanId, $catatan),
            'reject' => $this->rejectReport($laporan, $kecamatanId, $catatan),
            default => [
                'message' => "Draft catatan laporan LP-{$laporan->id_laporan} berhasil disimpan.",
                'type' => 'info',
                'targetTab' => 'pending',
            ],
        };

        return redirect()
            ->route('kecamatan.validation.index', [
                'tab' => $result['targetTab'],
                'ticket' => $laporan->id_laporan,
            ])
            ->with('status', $result['message'])
            ->with('status_type', $result['type']);
    }

    /**
     * Memvalidasi aksi dan catatan verifikator kecamatan sebelum memproses disposisi.
     *
     * @return array{action: string, catatan: string}|RedirectResponse
     */
    private function validateDispositionInput(Request $request, int $laporanId): array|RedirectResponse
    {
        $catatan = trim((string) $request->input('catatan', ''));
        $action = (string) $request->input('action', 'acc');

        $validator = Validator::make(
            ['action' => $action, 'catatan' => $catatan],
            [
                'action' => ['required', 'in:acc,reject,draft'],
                'catatan' => ['required', 'string', 'regex:'.self::NOTE_ALLOWED_PATTERN],
            ],
            [
                'catatan.required' => 'Catatan verifikator kecamatan wajib diisi.',
                'catatan.regex' => 'Catatan tidak boleh mengandung simbol. Hanya huruf, angka, spasi, dan tanda baca umum (. , - ? ! ()) yang diperbolehkan.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('kecamatan.validation.index', ['ticket' => $laporanId])
                ->withInput()
                ->withErrors($validator);
        }

        return [
            'action' => $action,
            'catatan' => $catatan,
        ];
    }

    /**
     * Menyetujui laporan warga, mencatat validasi, dan mendisposisikan ke Dinas PUPR.
     *
     * @return array{message: string, type: string, targetTab: string}
     */
    private function approveReport(Laporan $laporan, int $kecamatanId, string $catatan): array
    {
        DB::transaction(function () use ($laporan, $kecamatanId, $catatan): void {
            $laporan->update(['id_status' => Laporan::STATUS_DIPROSES]);

            Validasi::updateOrCreate(
                ['id_laporan' => $laporan->id_laporan],
                [
                    'id_pengguna' => $kecamatanId,
                    'status_valid' => Validasi::STATUS_VALID,
                    'catatan' => $catatan,
                ]
            );
        });

        $this->notifyApprovalParticipants($laporan);

        return [
            'message' => "Laporan LP-{$laporan->id_laporan} berhasil divalidasi & diteruskan ke Dinas PUPR!",
            'type' => 'success',
            'targetTab' => 'diterima',
        ];
    }

    /**
     * Menolak laporan warga, menyimpan alasan penolakan, dan memberi notifikasi ke pelapor.
     *
     * @return array{message: string, type: string, targetTab: string}
     */
    private function rejectReport(Laporan $laporan, int $kecamatanId, string $catatan): array
    {
        DB::transaction(function () use ($laporan, $kecamatanId, $catatan): void {
            $laporan->update(['id_status' => Laporan::STATUS_DITOLAK]);

            Validasi::updateOrCreate(
                ['id_laporan' => $laporan->id_laporan],
                [
                    'id_pengguna' => $kecamatanId,
                    'status_valid' => Validasi::STATUS_TIDAK_VALID,
                    'catatan' => $catatan,
                ]
            );
        });

        if ($laporan->pengguna) {
            $laporan->pengguna->notify(new LaporanWargaNotification(
                'laporan_ditolak',
                'Laporan Belum Dapat Diproses',
                "Laporan LP-{$laporan->id_laporan} belum dapat diproses oleh pihak Kecamatan. Catatan: ".$catatan,
                $laporan->id_laporan,
                route('warga.laporan.show', $laporan->id_laporan)
            ));
        }

        return [
            'message' => "Laporan LP-{$laporan->id_laporan} telah ditolak.",
            'type' => 'warning',
            'targetTab' => 'ditolak',
        ];
    }

    /**
     * Mengirim notifikasi disposisi baru ke petugas PUPR dan warga pelapor.
     */
    private function notifyApprovalParticipants(Laporan $laporan): void
    {
        $petugasPupr = Pengguna::where('id_peran', Pengguna::PERAN_PUPR)->get();
        if ($petugasPupr->isNotEmpty()) {
            Notification::send($petugasPupr, new LaporanPUPRNotification(
                'disposisi_baru',
                'Laporan Baru Masuk',
                "Laporan LP-{$laporan->id_laporan} di ".($laporan->jalan->nama_jalan ?? 'jalan desa').' telah divalidasi dan siap dikerjakan.',
                $laporan->id_laporan,
                route('pupr.progres.show', $laporan->id_laporan)
            ));
        }

        if ($laporan->pengguna) {
            $laporan->pengguna->notify(new LaporanWargaNotification(
                'laporan_diterima',
                'Laporan Diterima & Diteruskan ke PUPR',
                'Laporan Anda di '.($laporan->jalan->nama_jalan ?? 'lokasi laporan').' telah disetujui pihak Kecamatan dan diteruskan ke Dinas PUPR.',
                $laporan->id_laporan,
                route('warga.laporan.show', $laporan->id_laporan)
            ));
        }
    }
}

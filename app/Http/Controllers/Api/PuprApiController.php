<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\LogProses;
use App\Models\Pengguna;
use App\Notifications\LaporanPUPRNotification;
use App\Notifications\LaporanWargaNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class PuprApiController extends Controller
{
    private function rejectNonMandor(Request $request)
    {
        $user = $request->user();
        if (! $user || (int) $user->id_peran !== 5) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Endpoint ini khusus akun Mandor / Tim Lapangan.',
            ], 403);
        }

        return null;
    }

    /**
     * Mengambil daftar tugas penanganan jalan untuk PUPR Mobile (filter per Tim Lapangan Mandor)
     * GET /api/pupr/tasks
     */
    public function index(Request $request)
    {
        if ($denied = $this->rejectNonMandor($request)) {
            return $denied;
        }

        $user = $request->user();

        // Ambil laporan yang statusnya Diproses (2) atau Selesai (3) khusus tim mandor yang login
        $query = Laporan::with([
            'jalan.desa.kecamatan',
            'kategori',
            'status',
            'logProses' => fn ($q) => $q->latest('created_at'),
            'timLapangan',
        ])->whereIn('id_status', [2, 3]);

        if ($user->id_tim) {
            $query->where('id_tim', $user->id_tim);
        } else {
            $query->whereRaw('1 = 0');
        }

        // Filter tab status jika dikirim: 'dikerjakan', 'selesai'
        if ($request->query('tab') === 'selesai') {
            $query->where(function ($q) {
                $q->where('id_status', 3)->orWhere('status_bast', 'DIVERIFIKASI');
            });
        }

        $laporanList = $query->orderBy('updated_at', 'desc')->get();

        $tasks = $laporanList->map(function ($laporan) {
            $latestLog = $laporan->logProses->first();
            $persen = 0;

            if ($laporan->id_status == 3 || in_array($laporan->status_bast, ['DIVERIFIKASI', 'MENUNGGU_VERIFIKASI', 'SIAP_DIAJUKAN'], true)) {
                $persen = 100;
            } elseif ($latestLog && preg_match('/Progres\s*(\d+)%/i', $latestLog->catatan_update, $matches)) {
                $persen = (int) $matches[1];
            }

            // Tentukan tahapan aktif
            $tahapAktif = match (true) {
                $persen >= 100 => 'Selesai & Publikasi Progres',
                $persen >= 75 => 'Penghamparan Hotmix / Eksekusi Fisik',
                $persen >= 50 => 'Persiapan Material & Pemadatan Agregat',
                $persen >= 25 => 'Pembersihan Lokasi & Tack Coat',
                default => 'Survei & Rekayasa Lapangan',
            };

            $tahapKe = match (true) {
                $persen >= 100 => 4,
                $persen >= 75 => 3,
                $persen >= 50 => 2,
                $persen >= 25 => 1,
                default => 0,
            };

            return [
                'id' => (string) $laporan->id_laporan,
                'kode_tiket' => $laporan->kode_tiket,
                'judul' => 'Penanganan: '.($laporan->jalan->nama_jalan ?? 'Ruas Jalan'),
                'jalan' => $laporan->jalan->nama_jalan ?? '-',
                'kecamatan' => $laporan->jalan->desa->kecamatan->nama_kecamatan ?? '-',
                'desa' => $laporan->jalan->desa->nama_desa ?? '-',
                'kabupaten' => 'Kab. Jember',
                'status_verifikasi' => 'Tervalidasi Kecamatan & PUPR',
                'status_bahaya' => strtoupper($laporan->tingkat_bahaya ?? 'SEDANG'),
                'target_waktu' => $laporan->created_at ? $laporan->created_at->format('d M Y') : '-',
                'titik_km' => 'Ruas '.($laporan->jalan->nama_jalan ?? '-'),
                'target_lat' => (float) ($laporan->latitude ?? -8.1773),
                'target_lng' => (float) ($laporan->longitude ?? 113.6938),
                'progres_persen' => $persen,
                'tahap_aktif' => $tahapAktif,
                'tahap_ke' => $tahapKe,
                'total_tahap' => 4,
                'metode_penanganan' => 'Deep Patching & Hotmix Overlay',
                'volume_kerusakan' => 'Volume Standar Pemeliharaan',
                'catatan_teknis' => $latestLog?->catatan_update ?? 'Belum ada catatan teknis lapangan.',
                'foto_awal_url' => $laporan->foto_url,
                'foto_progres_url' => $latestLog?->foto_selesai_url,
                'update_terakhir' => $latestLog ? $latestLog->created_at->diffForHumans() : $laporan->created_at?->diffForHumans(),
                'id_tim' => $laporan->id_tim,
                'nama_tim' => $laporan->timLapangan?->nama_tim,
                'no_bast' => $laporan->no_bast,
                'status_bast' => $laporan->status_bast,
                'catatan_bast' => $laporan->catatan_bast,
                'tgl_verifikasi_bast' => $laporan->tgl_verifikasi_bast
                    ? Carbon::parse($laporan->tgl_verifikasi_bast)->format('d M Y, H:i').' WIB'
                    : null,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar tugas PUPR berhasil dimuat.',
            'data' => $tasks,
            'kpi' => [
                'dikerjakan' => $tasks->filter(fn ($t) => ($t['status_bast'] ?? null) !== 'DIVERIFIKASI' && (($t['progres_persen'] ?? 0) > 0 || ($t['status_bast'] ?? null) === 'DITOLAK'))->count(),
                'disposisi' => $tasks->filter(fn ($t) => ($t['progres_persen'] ?? 0) === 0 && ($t['status_bast'] ?? null) !== 'DITOLAK')->count(),
                'selesai' => $tasks->filter(fn ($t) => ($t['status_bast'] ?? null) === 'DIVERIFIKASI')->count(),
                'total' => $tasks->count(),
            ],
        ]);
    }

    /**
     * Menerima input progres dari petugas mandor PUPR Mobile
     * POST /api/pupr/tasks/{id}/progress
     */
    public function updateProgress(Request $request, $id)
    {
        if ($denied = $this->rejectNonMandor($request)) {
            return $denied;
        }

        $user = $request->user();

        $request->validate([
            'persentase_capaian' => 'required|numeric|min:0|max:100',
            'catatan' => 'nullable|string',
            'foto_progres' => 'nullable|image|max:5120',
            'metode_penanganan' => 'nullable|string',
            'volume_kerusakan' => 'nullable|string',
            'material_asphalt' => 'nullable|numeric',
            'material_emulsi' => 'nullable|numeric',
            'material_agregat' => 'nullable|numeric',
            'estimasi_anggaran' => 'nullable|string|max:50',
            'target_selesai' => 'nullable|string|max:50',
        ]);

        $laporan = Laporan::with(['jalan', 'pengguna'])->findOrFail($id);

        if (! $user->id_tim || (int) $laporan->id_tim !== (int) $user->id_tim) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Tugas ini tidak ditugaskan ke tim Anda.',
            ], 403);
        }
        $persen = (int) $request->persentase_capaian;

        $tahapanName = match ($persen) {
            25 => 'Pengecekan Lokasi & Tack Coat',
            50 => 'Persiapan Material & Agregat',
            75 => 'Pengerjaan Fisik / Hotmix Overlay',
            100 => 'Selesai & Publikasi Progres',
            default => 'Pengerjaan Lapangan',
        };

        // Rangkum spesifikasi material & anggaran/target (selaras dengan parser ProgresController::show)
        $specDetails = [];
        if ($request->filled('metode_penanganan')) {
            $specDetails[] = 'Metode: '.$request->metode_penanganan;
        }
        if ($request->filled('volume_kerusakan')) {
            $specDetails[] = 'Volume: '.$request->volume_kerusakan;
        }
        $materials = [];
        if ($request->filled('material_asphalt') && (float) $request->material_asphalt > 0) {
            $materials[] = 'Aspal '.$request->material_asphalt.' Ton';
        }
        if ($request->filled('material_emulsi') && (float) $request->material_emulsi > 0) {
            $materials[] = 'Emulsi '.$request->material_emulsi.' L';
        }
        if ($request->filled('material_agregat') && (float) $request->material_agregat > 0) {
            $materials[] = 'Agregat '.$request->material_agregat.' M³';
        }
        if (! empty($materials)) {
            $specDetails[] = 'Material: '.implode(', ', $materials);
        }
        if ($request->filled('estimasi_anggaran')) {
            $specDetails[] = 'Anggaran: '.$request->estimasi_anggaran;
        }
        if ($request->filled('target_selesai')) {
            $specDetails[] = 'Target: '.$request->target_selesai;
        }

        $catatanUpdate = 'Progres '.$persen.'% ('.$tahapanName.')';
        if ($request->filled('catatan')) {
            $catatanUpdate .= ': '.$request->catatan;
        }
        if (! empty($specDetails)) {
            $catatanUpdate .= ' | '.implode(' • ', $specDetails);
        }

        $logData = [
            'id_laporan' => $laporan->id_laporan,
            'id_pengguna' => $user->id_pengguna,
            'id_tim' => $user->id_tim,
            'id_status' => $laporan->id_status,
            'catatan_update' => $catatanUpdate,
        ];

        if ($request->hasFile('foto_progres')) {
            $path = $request->file('foto_progres')->store('log_proses', 'public');
            $logData['url_foto_selesai'] = $path;
        }

        $log = LogProses::create($logData);

        // 1. Notifikasi ke Admin PUPR (Web Kantor)
        $adminPUPR = Pengguna::where('id_peran', 3)->get();
        if ($adminPUPR->isNotEmpty()) {
            Notification::send($adminPUPR, new LaporanPUPRNotification(
                'progres_mandor',
                "Update Lapangan: {$persen}% ({$tahapanName})",
                'Mandor melaporkan kemajuan pengerjaan di '.($laporan->jalan->nama_jalan ?? 'lokasi tugas')." mencapai {$persen}%.",
                $laporan->id_laporan,
                route('pupr.progres.show', $laporan->id_laporan)
            ));
        }

        // 2. Notifikasi Transparansi ke Warga Pelapor (Web & Mobile)
        if ($laporan->pengguna) {
            $laporan->pengguna->notify(new LaporanWargaNotification(
                'progres_update',
                "Update Progres: {$persen}% ({$tahapanName})",
                'Pengerjaan jalan di '.($laporan->jalan->nama_jalan ?? 'lokasi laporan Anda')." telah mencapai {$persen}%: {$tahapanName}.",
                $laporan->id_laporan,
                route('warga.laporan.show', $laporan->id_laporan)
            ));
        }

        // 3. Jika Fisik 100%, tandai siap diajukan BAST oleh Admin Kantor
        if ($persen === 100) {
            $laporan->id_status = 2; // Tetap 2 (Diproses)
            $laporan->status_bast = 'SIAP_DIAJUKAN'; // Menunggu Admin PUPR submit ke Camat
            $laporan->save();

            // Beri tahu Admin PUPR untuk segera cek & kirim berkas ke Camat
            if ($adminPUPR->isNotEmpty()) {
                Notification::send($adminPUPR, new LaporanPUPRNotification(
                    'fisik_tuntas',
                    'Fisik Lapangan 100% Selesai',
                    "Mandor telah menuntaskan fisik 100% untuk LP-{$laporan->id_laporan}. Silakan periksa dan ajukan berkas BAST ke Kecamatan.",
                    $laporan->id_laporan,
                    route('pupr.progres.show', $laporan->id_laporan)
                ));
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Progres pengerjaan '.$persen.'% berhasil disimpan ke server.',
            'data' => [
                'progres_persen' => $persen,
                'tahap_aktif' => $tahapanName,
                'catatan_update' => $catatanUpdate,
                'foto_url' => $log->foto_selesai_url,
            ],
        ]);
    }
}

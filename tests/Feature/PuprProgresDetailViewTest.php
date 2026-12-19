<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\LogProses;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PuprProgresDetailViewTest extends TestCase
{
    use RefreshDatabase;

    private int $puprId;

    private int $wargaId;

    private int $jalanId;

    private int $kategoriId;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('peran')->insertOrIgnore([
            ['id_peran' => 1, 'nama_peran' => 'Warga', 'created_at' => now(), 'updated_at' => now()],
            ['id_peran' => 2, 'nama_peran' => 'Kecamatan', 'created_at' => now(), 'updated_at' => now()],
            ['id_peran' => 3, 'nama_peran' => 'PUPR', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('status_laporan')->insertOrIgnore([
            ['id_status' => 1, 'nama_status' => 'Menunggu', 'created_at' => now(), 'updated_at' => now()],
            ['id_status' => 2, 'nama_status' => 'Diproses', 'created_at' => now(), 'updated_at' => now()],
            ['id_status' => 3, 'nama_status' => 'Selesai', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $kecamatanId = DB::table('kecamatan')->insertGetId([
            'nama_kecamatan' => 'Sumbersari',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $desaId = DB::table('desa')->insertGetId([
            'id_kecamatan' => $kecamatanId,
            'nama_desa' => 'Tegalgede',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->jalanId = DB::table('jalan')->insertGetId([
            'id_desa' => $desaId,
            'nama_jalan' => 'Jl. Kalimantan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->kategoriId = DB::table('kategori_kerusakan')->insertGetId([
            'nama_kategori' => 'Jalan Berlubang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $warga = Pengguna::create([
            'nik' => '3509010101010001',
            'email' => 'warga_test@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Warga Uji',
            'telepon' => '081234567890',
            'id_peran' => 1,
        ]);
        $this->wargaId = $warga->id_pengguna;

        $pupr = Pengguna::create([
            'nik' => '3509010101010002',
            'email' => 'pupr_test@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Admin PUPR Uji',
            'telepon' => '081234567891',
            'id_peran' => 3,
        ]);
        $this->puprId = $pupr->id_pengguna;
    }

    private function createLaporan(int $statusId = 2, ?string $statusBast = 'Menunggu', ?int $persen = null): Laporan
    {
        $laporan = Laporan::create([
            'id_pengguna' => $this->wargaId,
            'id_jalan' => $this->jalanId,
            'id_kategori' => $this->kategoriId,
            'id_status' => $statusId,
            'deskripsi' => 'Kerusakan jalan uji',
            'status_bast' => $statusBast,
        ]);

        if ($persen !== null) {
            LogProses::create([
                'id_laporan' => $laporan->id_laporan,
                'id_pengguna' => $this->puprId,
                'id_status' => $statusId,
                'catatan_update' => "Progres {$persen}% (Uji)",
            ]);
        }

        return $laporan;
    }

    public function test_verifikasi_kecamatan_menunggu_pemeriksaan_tidak_muncul_sebelum_100_persen_dan_dikirim(): void
    {
        $laporan0 = $this->createLaporan(2, 'Menunggu', null);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporan0->id_laporan))
            ->assertOk()
            ->assertDontSee('Verifikasi Kecamatan: Menunggu Pemeriksaan')
            ->assertDontSee('Menunggu Verifikasi Kecamatan')
            ->assertDontSee('Sedang Ditinjau oleh Camat');

        $laporan50 = $this->createLaporan(2, 'Menunggu', 50);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporan50->id_laporan))
            ->assertOk()
            ->assertDontSee('Verifikasi Kecamatan: Menunggu Pemeriksaan')
            ->assertDontSee('Menunggu Verifikasi Kecamatan');

        $laporanSiap = $this->createLaporan(2, 'SIAP_DIAJUKAN', 100);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporanSiap->id_laporan))
            ->assertOk()
            ->assertDontSee('Verifikasi Kecamatan: Menunggu Pemeriksaan')
            ->assertSee('Ajukan Berkas BAST ke Kecamatan');

        $laporanInvalidPending = $this->createLaporan(2, 'MENUNGGU_VERIFIKASI', 75);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporanInvalidPending->id_laporan))
            ->assertOk()
            ->assertDontSee('Verifikasi Kecamatan: Menunggu Pemeriksaan')
            ->assertDontSee('Menunggu Verifikasi Kecamatan')
            ->assertDontSee('Sedang Ditinjau oleh Camat');
    }

    public function test_verifikasi_kecamatan_muncul_saat_100_persen_dan_sudah_dikirim_atau_diverifikasi(): void
    {
        $laporanDikirim = $this->createLaporan(2, 'MENUNGGU_VERIFIKASI', 100);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporanDikirim->id_laporan))
            ->assertOk()
            ->assertSee('Verifikasi Kecamatan: Menunggu Pemeriksaan')
            ->assertSee('Menunggu Verifikasi Kecamatan')
            ->assertSee('Sedang Ditinjau oleh Camat');

        $laporanAcc = $this->createLaporan(3, 'DIVERIFIKASI', 100);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporanAcc->id_laporan))
            ->assertOk()
            ->assertSee('Verifikasi Kecamatan: Disetujui (ACC)');

        $laporanDitolak = $this->createLaporan(2, 'DITOLAK', 100);
        $this->withSession(['pupr_id' => $this->puprId])
            ->get(route('pupr.progres.show', $laporanDitolak->id_laporan))
            ->assertOk()
            ->assertSee('Verifikasi Kecamatan: Ditolak (Menunggu Revisi Mandor)');
    }
}

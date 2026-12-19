<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\TimLapangan;
use App\Models\Validasi;
use App\Notifications\LaporanPUPRNotification;
use App\Notifications\LaporanWargaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class KecamatanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private int $kecamatanUserId;

    private int $wargaId;

    private Pengguna $puprUser;

    private int $jalanId;

    private int $kategoriId;

    private int $kecamatanRegionId;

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
            ['id_status' => 4, 'nama_status' => 'Ditolak', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->kecamatanRegionId = DB::table('kecamatan')->insertGetId([
            'nama_kecamatan' => 'Sumbersari',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $desaId = DB::table('desa')->insertGetId([
            'id_kecamatan' => $this->kecamatanRegionId,
            'nama_desa' => 'Tegalgede',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->jalanId = DB::table('jalan')->insertGetId([
            'id_desa' => $desaId,
            'nama_jalan' => 'Jl. Mastrip',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->kategoriId = DB::table('kategori_kerusakan')->insertGetId([
            'nama_kategori' => 'Jalan Berlubang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $warga = Pengguna::create([
            'nik' => '3509010101010011',
            'email' => 'warga_kec_test@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Warga Pengadu',
            'telepon' => '081234567801',
            'id_peran' => Pengguna::PERAN_WARGA,
        ]);
        $this->wargaId = $warga->id_pengguna;

        $kecamatanUser = Pengguna::create([
            'nik' => '3509010101010012',
            'email' => 'camat_test@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Admin Kecamatan Uji',
            'telepon' => '081234567802',
            'id_peran' => Pengguna::PERAN_KECAMATAN,
        ]);
        $this->kecamatanUserId = $kecamatanUser->id_pengguna;

        $this->puprUser = Pengguna::create([
            'nik' => '3509010101010013',
            'email' => 'pupr_kec_test@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Admin PUPR Uji',
            'telepon' => '081234567803',
            'id_peran' => Pengguna::PERAN_PUPR,
        ]);
    }

    public function test_dashboard_kecamatan_menampilkan_kpi_dan_antrean_prioritas(): void
    {
        Laporan::create([
            'id_pengguna' => $this->wargaId,
            'id_jalan' => $this->jalanId,
            'id_kategori' => $this->kategoriId,
            'id_status' => Laporan::STATUS_MENUNGGU,
            'tingkat_bahaya' => Laporan::BAHAYA_TINGGI,
            'deskripsi' => 'Lubang dalam di jalan utama',
        ]);

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId, 'kecamatan_name' => 'Admin Kecamatan Uji'])
            ->get(route('kecamatan.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Kecamatan')
            ->assertSee('Jl. Mastrip');

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId])
            ->get(route('kecamatan.dashboard', ['waktu' => 'hari_ini']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Jl. Mastrip');
    }

    public function test_validasi_laporan_memerlukan_catatan_valid_dan_dapat_acc_atau_reject(): void
    {
        Notification::fake();

        $laporan = Laporan::create([
            'id_pengguna' => $this->wargaId,
            'id_jalan' => $this->jalanId,
            'id_kategori' => $this->kategoriId,
            'id_status' => Laporan::STATUS_MENUNGGU,
            'tingkat_bahaya' => Laporan::BAHAYA_TINGGI,
            'deskripsi' => 'Aspal retak parah',
        ]);

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId])
            ->post(route('kecamatan.validation.update', $laporan->id_laporan), [
                'action' => 'acc',
                'catatan' => '',
            ])
            ->assertSessionHasErrors('catatan');

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId])
            ->post(route('kecamatan.validation.update', $laporan->id_laporan), [
                'action' => 'acc',
                'catatan' => 'Terverifikasi lapangan, segera ditangani.',
            ])
            ->assertRedirect(route('kecamatan.validation.index', [
                'tab' => 'diterima',
                'ticket' => $laporan->id_laporan,
            ]));

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporan->id_laporan,
            'id_status' => Laporan::STATUS_DIPROSES,
        ]);
        $this->assertDatabaseHas('validasi', [
            'id_laporan' => $laporan->id_laporan,
            'id_pengguna' => $this->kecamatanUserId,
            'status_valid' => Validasi::STATUS_VALID,
        ]);

        Notification::assertSentTo($this->puprUser, LaporanPUPRNotification::class);
        Notification::assertSentTo(Pengguna::find($this->wargaId), LaporanWargaNotification::class);

        $laporanReject = Laporan::create([
            'id_pengguna' => $this->wargaId,
            'id_jalan' => $this->jalanId,
            'id_kategori' => $this->kategoriId,
            'id_status' => Laporan::STATUS_MENUNGGU,
            'tingkat_bahaya' => Laporan::BAHAYA_SEDANG,
            'deskripsi' => 'Laporan duplikat',
        ]);

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId])
            ->post(route('kecamatan.validation.update', $laporanReject->id_laporan), [
                'action' => 'reject',
                'catatan' => 'Laporan duplikat dengan tiket sebelumnya.',
            ])
            ->assertRedirect(route('kecamatan.validation.index', [
                'tab' => 'ditolak',
                'ticket' => $laporanReject->id_laporan,
            ]));

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporanReject->id_laporan,
            'id_status' => Laporan::STATUS_DITOLAK,
        ]);
    }

    public function test_verifikasi_bast_acc_dan_reject_memperbarui_status_tim_dan_log(): void
    {
        Notification::fake();

        $tim = TimLapangan::create([
            'nama_tim' => 'Tim Alfa',
            'jumlah_personel' => 5,
            'status' => 'Di Lapangan',
            'id_kecamatan' => $this->kecamatanRegionId,
        ]);

        $laporan = Laporan::create([
            'id_pengguna' => $this->wargaId,
            'id_jalan' => $this->jalanId,
            'id_kategori' => $this->kategoriId,
            'id_status' => Laporan::STATUS_DIPROSES,
            'id_tim' => $tim->id_tim,
            'status_bast' => Laporan::BAST_MENUNGGU,
            'deskripsi' => 'Perbaikan selesai 100 persen',
        ]);

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId])
            ->post(route('kecamatan.bast.update', $laporan->id_laporan), [
                'action' => 'acc',
                'catatan' => 'Lolos uji petik lapangan.',
            ])
            ->assertRedirect(route('kecamatan.bast.index'));

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporan->id_laporan,
            'id_status' => Laporan::STATUS_SELESAI,
            'status_bast' => Laporan::BAST_DIVERIFIKASI,
        ]);
        $this->assertDatabaseHas('tim_lapangan', [
            'id_tim' => $tim->id_tim,
            'status' => TimLapangan::STATUS_TERSEDIA,
        ]);
        $this->assertDatabaseHas('log_proses', [
            'id_laporan' => $laporan->id_laporan,
            'id_pengguna' => $this->kecamatanUserId,
            'id_status' => Laporan::STATUS_SELESAI,
        ]);

        Notification::assertSentTo($this->puprUser, LaporanPUPRNotification::class);
        Notification::assertSentTo(Pengguna::find($this->wargaId), LaporanWargaNotification::class);

        $laporanRevisi = Laporan::create([
            'id_pengguna' => $this->wargaId,
            'id_jalan' => $this->jalanId,
            'id_kategori' => $this->kategoriId,
            'id_status' => Laporan::STATUS_DIPROSES,
            'status_bast' => Laporan::BAST_MENUNGGU,
            'deskripsi' => 'Aspal belum rata',
        ]);

        $this->withSession(['kecamatan_id' => $this->kecamatanUserId])
            ->post(route('kecamatan.bast.update', $laporanRevisi->id_laporan), [
                'action' => 'reject',
                'catatan' => 'Perlu perataan ulang pada bahu jalan.',
            ])
            ->assertRedirect(route('kecamatan.bast.index'));

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporanRevisi->id_laporan,
            'id_status' => Laporan::STATUS_DIPROSES,
            'status_bast' => Laporan::BAST_DITOLAK,
        ]);
    }
}

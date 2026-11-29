<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Update atau create Kecamatan user
        $kecamatan = Pengguna::updateOrCreate(
            ['email' => 'kecamatan@gmail.com'],
            [
                'nik' => null,
                'password' => Hash::make('12345678'),
                'nama_lengkap' => 'Admin Kecamatan',
                'telepon' => '081234567890',
                'id_peran' => 2,
                'id_desa' => null,
            ]
        );

        // Update atau create PUPR user
        $pupr = Pengguna::updateOrCreate(
            ['email' => 'pupr@gmail.com'],
            [
                'nik' => null,
                'password' => Hash::make('12345678'),
                'nama_lengkap' => 'Admin PUPR',
                'telepon' => '081234567891',
                'id_peran' => 3,
                'id_desa' => null,
            ]
        );

        // Update atau create Warga user
        $warga = Pengguna::updateOrCreate(
            ['email' => 'test@gmail.com'],
            [
                'nik' => '3515061234567890',
                'password' => Hash::make('12345678'),
                'nama_lengkap' => 'Warga Test',
                'telepon' => '081234567892',
                'id_peran' => 1,
                'id_desa' => 1,
            ]
        );

        // Update atau create akun Mandor Lapangan (Mobile) untuk Tim 1..4
        foreach (range(1, 4) as $timId) {
            Pengguna::updateOrCreate(
                ['email' => "mandor{$timId}@gmail.com"],
                [
                    'nik' => null,
                    'password' => Hash::make('12345678'),
                    'nama_lengkap' => "Mandor Tim {$timId}",
                    'telepon' => '08123456789'.($timId + 2),
                    'id_peran' => 5,
                    'id_desa' => null,
                    'id_tim' => $timId,
                ]
            );
        }

        $this->command->info('Users updated/created.');
    }
}

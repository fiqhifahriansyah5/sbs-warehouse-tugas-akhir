<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'nama' => 'Administrator SBS',
                'username' => 'admin',
                'email' => 'admin@sbs-warehouse.id',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'is_active' => true,
            ],
            [
                'nama' => 'Budi Santoso',
                'username' => 'budi.santoso',
                'email' => 'budi@sbs-warehouse.id',
                'password' => Hash::make('petugas123'),
                'role' => 'petugas',
                'is_active' => true,
            ],
            [
                'nama' => 'Siti Rahayu',
                'username' => 'siti.rahayu',
                'email' => 'siti@sbs-warehouse.id',
                'password' => Hash::make('petugas123'),
                'role' => 'petugas',
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            Pengguna::firstOrCreate(
                ['username' => $user['username']],
                $user
            );
        }

        $this->command->info('✅ Data pengguna berhasil di-seed!');
        $this->command->table(
            ['Nama', 'Username', 'Role', 'Password'],
            [
                ['Administrator SBS', 'admin',        'Admin',   'admin123'],
                ['Budi Santoso',       'budi.santoso', 'Petugas', 'petugas123'],
                ['Siti Rahayu',        'siti.rahayu',  'Petugas', 'petugas123'],
            ]
        );
    }
}

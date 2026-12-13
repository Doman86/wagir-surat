<?php

namespace Database\Seeders;

use App\Models\Bagian;
use App\Models\Jabatan;
use App\Models\Role;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Akun awal untuk pengujian. Ganti kata sandi dan data pegawai sebelum
     * aplikasi digunakan di kantor.
     */
    public function run(): void
    {
        $jabatan = Jabatan::query()->pluck('id', 'name');
        $bagian = Bagian::query()->pluck('id', 'name');
        $roles = Role::query()->pluck('id', 'name');

        $users = [
            [
                'name' => 'Administrator Sistem',
                'email' => 'admin@wagir.test',
                'role' => Roles::ADMIN,
                'jabatan' => 'Administrator',
                'bagian' => 'Sekretariat',
            ],
            [
                'name' => 'Petugas Pelayanan',
                'email' => 'pelayanan@wagir.test',
                'role' => Roles::PELAYANAN,
                'jabatan' => 'Staf Pelayanan',
                'bagian' => 'Pelayanan',
            ],
            [
                'name' => 'Camat Wagir',
                'email' => 'camat@wagir.test',
                'role' => Roles::CAMAT,
                'jabatan' => 'Camat',
                'bagian' => 'Sekretariat',
            ],
            [
                'name' => 'Sekretaris Camat',
                'email' => 'sekcam@wagir.test',
                'role' => Roles::SEKCAM,
                'jabatan' => 'Sekretaris Camat',
                'bagian' => 'Sekretariat',
            ],
            [
                'name' => 'Kasi Pemerintahan',
                'email' => 'kasi.pemerintahan@wagir.test',
                'role' => Roles::KASI,
                'jabatan' => 'Kepala Seksi',
                'bagian' => 'Seksi Pemerintahan',
            ],
            [
                'name' => 'Kasi Pembangunan',
                'email' => 'kasi.pembangunan@wagir.test',
                'role' => Roles::KASI,
                'jabatan' => 'Kepala Seksi',
                'bagian' => 'Seksi Pembangunan',
            ],
        ];

        foreach ($users as $data) {
            User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role_id' => $roles[$data['role']] ?? null,
                    'jabatan_id' => $jabatan[$data['jabatan']] ?? null,
                    'bagian_id' => $bagian[$data['bagian']] ?? null,
                    'is_active' => true,
                ],
            );
        }
    }
}

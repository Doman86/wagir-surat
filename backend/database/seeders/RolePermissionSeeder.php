<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Roles;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'surat_masuk.view', 'label' => 'Melihat surat masuk', 'group' => 'Surat Masuk'],
            ['name' => 'surat_masuk.create', 'label' => 'Mencatat surat masuk', 'group' => 'Surat Masuk'],
            ['name' => 'surat_masuk.update', 'label' => 'Mengubah data surat masuk', 'group' => 'Surat Masuk'],
            ['name' => 'surat_masuk.delete', 'label' => 'Menghapus surat masuk', 'group' => 'Surat Masuk'],
            ['name' => 'surat_masuk.forward_camat', 'label' => 'Meneruskan surat kepada Camat', 'group' => 'Surat Masuk'],
            ['name' => 'surat_masuk.disposisi_camat', 'label' => 'Mengisi disposisi Camat', 'group' => 'Disposisi'],
            ['name' => 'surat_masuk.disposisi_sekcam', 'label' => 'Mengisi disposisi Sekcam', 'group' => 'Disposisi'],
            ['name' => 'surat_masuk.remind', 'label' => 'Mengirim pengingat', 'group' => 'Surat Masuk'],
            ['name' => 'surat_keluar.view', 'label' => 'Melihat surat keluar', 'group' => 'Surat Keluar'],
            ['name' => 'surat_keluar.create', 'label' => 'Membuat surat keluar', 'group' => 'Surat Keluar'],
            ['name' => 'surat_keluar.update', 'label' => 'Mengubah surat keluar', 'group' => 'Surat Keluar'],
            ['name' => 'surat_keluar.delete', 'label' => 'Menghapus surat keluar', 'group' => 'Surat Keluar'],
            ['name' => 'arsip.view', 'label' => 'Melihat arsip', 'group' => 'Arsip'],
            ['name' => 'arsip.download', 'label' => 'Mengunduh arsip', 'group' => 'Arsip'],
            ['name' => 'laporan.view', 'label' => 'Melihat laporan', 'group' => 'Laporan'],
            ['name' => 'users.manage', 'label' => 'Mengelola pengguna', 'group' => 'Pengaturan'],
            ['name' => 'settings.manage', 'label' => 'Mengelola pengaturan sistem', 'group' => 'Pengaturan'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['name' => $permission['name']], $permission);
        }

        foreach (Roles::labels() as $name => $label) {
            Role::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $matrix = [
            Roles::PELAYANAN => [
                'surat_masuk.view', 'surat_masuk.create', 'surat_masuk.update',
                'surat_masuk.forward_camat', 'surat_masuk.remind',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
                'arsip.view', 'arsip.download', 'laporan.view',
            ],
            Roles::CAMAT => [
                'surat_masuk.view', 'surat_masuk.disposisi_camat',
                'arsip.view', 'arsip.download', 'laporan.view',
            ],
            Roles::SEKCAM => [
                'surat_masuk.view', 'surat_masuk.disposisi_sekcam',
                'arsip.view', 'arsip.download', 'laporan.view',
            ],
            Roles::KASI => [
                'surat_masuk.view', 'arsip.view', 'arsip.download', 'laporan.view',
            ],
            Roles::ADMIN => Permission::query()->pluck('name')->all(),
        ];

        foreach ($matrix as $roleName => $names) {
            $role = Role::query()->where('name', $roleName)->first();
            $role?->permissions()->sync(
                Permission::query()->whereIn('name', $names)->pluck('id')->all(),
            );
        }
    }
}

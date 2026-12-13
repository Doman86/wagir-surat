<?php

namespace App\Policies;

use App\Models\SuratKeluar;
use App\Models\User;
use App\Support\Roles;

class SuratKeluarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('surat_keluar.view');
    }

    public function view(User $user, SuratKeluar $surat): bool
    {
        return $user->hasPermission('surat_keluar.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('surat_keluar.create');
    }

    public function update(User $user, SuratKeluar $surat): bool
    {
        return $user->hasPermission('surat_keluar.update');
    }

    public function delete(User $user, SuratKeluar $surat): bool
    {
        return $user->hasPermission('surat_keluar.delete')
            && $user->hasRole(Roles::ADMIN, Roles::PELAYANAN);
    }
}

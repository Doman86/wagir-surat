<?php

namespace App\Policies;

use App\Models\DisposisiPenerima;
use App\Models\Dokumen;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\Roles;

class DokumenPolicy
{
    public function view(User $user, Dokumen $dokumen): bool
    {
        $owner = $dokumen->documentable;

        if ($owner instanceof SuratMasuk) {
            return $user->can('view', $owner);
        }

        if ($owner instanceof SuratKeluar) {
            return $user->hasPermission('surat_keluar.view');
        }

        if ($owner instanceof DisposisiPenerima) {
            if ($user->hasRole(Roles::ADMIN, Roles::PELAYANAN, Roles::CAMAT, Roles::SEKCAM)) {
                return $user->hasPermission('surat_masuk.view');
            }

            return $owner->kasi_id === $user->id;
        }

        return $user->hasRole(Roles::ADMIN);
    }

    public function delete(User $user, Dokumen $dokumen): bool
    {
        return $user->hasRole(Roles::ADMIN) || $dokumen->uploaded_by === $user->id;
    }
}

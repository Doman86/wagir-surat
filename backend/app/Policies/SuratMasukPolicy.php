<?php

namespace App\Policies;

use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\Roles;
use App\Support\SuratStatus;

class SuratMasukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('surat_masuk.view');
    }

    public function view(User $user, SuratMasuk $surat): bool
    {
        if (! $user->hasPermission('surat_masuk.view')) {
            return false;
        }

        if ($user->hasRole(Roles::KASI)) {
            return $surat->isAssignedTo($user->id);
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('surat_masuk.create');
    }

    public function update(User $user, SuratMasuk $surat): bool
    {
        if (! $user->hasPermission('surat_masuk.update')) {
            return false;
        }

        return in_array($surat->status, [
            SuratStatus::DITERIMA_PELAYANAN,
            SuratStatus::DIKEMBALIKAN,
        ], true);
    }

    public function delete(User $user, SuratMasuk $surat): bool
    {
        return $user->hasRole(Roles::ADMIN);
    }

    public function forwardToCamat(User $user, SuratMasuk $surat): bool
    {
        if (! $user->hasPermission('surat_masuk.forward_camat')) {
            return false;
        }

        return in_array($surat->status, [
            SuratStatus::DITERIMA_PELAYANAN,
            SuratStatus::DIKEMBALIKAN,
        ], true);
    }

    public function disposisiCamat(User $user, SuratMasuk $surat): bool
    {
        return $user->hasPermission('surat_masuk.disposisi_camat')
            && $user->hasRole(Roles::CAMAT, Roles::ADMIN)
            && in_array($surat->status, [SuratStatus::MENUNGGU_CAMAT, SuratStatus::DIBACA_CAMAT], true);
    }

    public function disposisiSekcam(User $user, SuratMasuk $surat): bool
    {
        return $user->hasPermission('surat_masuk.disposisi_sekcam')
            && $user->hasRole(Roles::SEKCAM, Roles::ADMIN)
            && in_array($surat->status, [
                SuratStatus::MENUNGGU_SEKCAM,
                SuratStatus::DIBACA_SEKCAM,
                SuratStatus::SUDAH_DISPOSISI_CAMAT,
            ], true);
    }

    public function remind(User $user, SuratMasuk $surat): bool
    {
        return $user->hasPermission('surat_masuk.remind')
            && in_array($surat->status, SuratStatus::active(), true);
    }

    public function download(User $user, SuratMasuk $surat): bool
    {
        return $this->view($user, $surat);
    }
}

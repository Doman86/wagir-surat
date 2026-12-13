<?php

namespace App\Policies;

use App\Models\DisposisiPenerima;
use App\Models\User;
use App\Support\Roles;

class DisposisiPenerimaPolicy
{
    public function view(User $user, DisposisiPenerima $tugas): bool
    {
        if ($user->hasRole(Roles::ADMIN, Roles::PELAYANAN, Roles::CAMAT, Roles::SEKCAM)) {
            return $user->hasPermission('surat_masuk.view');
        }

        return $tugas->kasi_id === $user->id;
    }

    public function act(User $user, DisposisiPenerima $tugas): bool
    {
        return $tugas->kasi_id === $user->id || $user->hasRole(Roles::ADMIN);
    }

    public function download(User $user, DisposisiPenerima $tugas): bool
    {
        return $this->view($user, $tugas);
    }
}

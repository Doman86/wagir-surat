<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Roles;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('users.manage');
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasPermission('users.manage')
            && $target->id !== $user->id
            && ! $target->hasRole(Roles::ADMIN);
    }
}

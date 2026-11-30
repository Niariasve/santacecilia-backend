<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class VillaPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function inviteOwner(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    private function isAdministrator(User $user): bool
    {
        return DB::table('user_roles')
            ->where('user_id', $user->getKey())
            ->where('role', 'administrator')
            ->exists();
    }
}

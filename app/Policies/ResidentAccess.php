<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ResidentAccess
{
    public function allows(User $user): bool
    {
        return $user->deactivated_at === null
            && ($user->email_verified_at !== null || $user->phone_verified_at !== null)
            && Gate::forUser($user)->denies('has-panel-role')
            && $this->villas($user)->exists();
    }

    /** @return Builder<Villa> */
    public function villas(User $user): Builder
    {
        return Villa::query()->whereHas('activeOwnerships', fn (Builder $query) => $query->where('user_id', $user->getKey()));
    }
}

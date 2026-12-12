<?php

namespace App\Services\Concerns;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

trait ExigeAdministrador
{
    private function exigirAdministrador(User $actor): void
    {
        $isAdministrator = DB::table('user_roles')->where('user_id', $actor->id)->where('role', 'administrator')->exists();
        if (! $isAdministrator || $actor->deactivated_at !== null) {
            throw new AuthorizationException('No tienes permiso para esta acción. Pide acceso a la administración.');
        }
    }
}

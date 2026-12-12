<?php

namespace App\Services\Concerns;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

trait ExigeAdministrador
{
    private function exigirAdministrador(User $actor): void
    {
        $this->exigirRol($actor, 'administrator');
    }

    private function exigirRol(User $actor, string $rol): void
    {
        $tieneRol = DB::table('user_roles')->where('user_id', $actor->id)->where('role', $rol)->exists();
        if (! $tieneRol || $actor->deactivated_at !== null) {
            throw new AuthorizationException('No tienes permiso para esta acción. Pide acceso a la administración.');
        }
    }
}

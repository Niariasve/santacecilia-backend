<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Villa extends Model
{
    public $timestamps = false;

    protected $fillable = ['stage', 'block', 'number'];

    public function activeOwnerships(): HasMany
    {
        return $this->hasMany(VillaOwnership::class)->whereNull('ended_at');
    }

    public function pendingInvitations(): HasMany
    {
        return $this->hasMany(VillaInvitation::class)->whereNull('consumed_at')->where('expires_at', '>', now());
    }

    #[Scope]
    protected function withRegistrationStatus(Builder $query): void
    {
        $query->withExists([
            'activeOwnerships as has_active_owner',
            'pendingInvitations as has_pending_invitation',
        ]);
    }

    public function registrationStatusLabel(): string
    {
        return match (true) {
            $this->has_active_owner => 'Registrada',
            $this->has_pending_invitation => 'Invitación pendiente',
            default => 'Sin registrar',
        };
    }
}

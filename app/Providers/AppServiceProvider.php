<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('has-panel-role', static fn (User $user): bool => DB::table('user_roles')
            ->where('user_id', $user->getKey())
            ->whereIn('role', ['administrator', 'accountant'])
            ->exists());
    }
}

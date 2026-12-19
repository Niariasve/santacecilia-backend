<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Sms\DailyLimitedSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Services\Sms\UnconfiguredSmsSender;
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
        // A real provider only needs a new case here.
        $this->app->bind(SmsSender::class, fn () => new DailyLimitedSmsSender(match (config('sms.driver')) {
            'log' => new LogSmsSender(),
            default => new UnconfiguredSmsSender(),
        }));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-claims', static fn (User $user): bool => DB::table('user_roles')
            ->where('user_id', $user->getKey())
            ->where('role', 'administrator')
            ->exists());

        Gate::define('has-panel-role', static fn (User $user): bool => DB::table('user_roles')
            ->where('user_id', $user->getKey())
            ->whereIn('role', ['administrator', 'accountant'])
            ->exists());

        // Same people as the claims inbox: administrators only.
        Gate::define('moderate-comments', static fn (User $user): bool => Gate::forUser($user)->allows('manage-claims'));
    }
}

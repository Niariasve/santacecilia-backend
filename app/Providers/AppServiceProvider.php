<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Sms\DailyLimitedSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Services\Sms\UnconfiguredSmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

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
        // Brevo's HTTP API: Railway blocks outbound SMTP. Tests may bind an HTTP client.
        Mail::extend('brevo', fn (): TransportInterface => (new BrevoTransportFactory(
            client: $this->app->bound(HttpClientInterface::class) ? $this->app->make(HttpClientInterface::class) : null,
        ))->create(new Dsn('brevo+api', 'default', config('services.brevo.key'))));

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

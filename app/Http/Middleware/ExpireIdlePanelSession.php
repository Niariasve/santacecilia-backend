<?php

namespace App\Http\Middleware;

use App\Services\EndPanelSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ExpireIdlePanelSession
{
    public const LAST_ACTIVITY = 'panel_last_activity_at';

    private const IDLE_SECONDS = 30 * 60;

    public function __construct(private readonly EndPanelSession $sessionEnd)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        if (! $guard->check()) {
            return $next($request);
        }

        $session = $request->session();
        $now = now()->timestamp;
        $lastActivity = $session->get(self::LAST_ACTIVITY);

        if (! is_int($lastActivity) || $lastActivity > $now || $now - $lastActivity >= self::IDLE_SECONDS) {
            $this->sessionEnd->end($request);

            return $request->routeIs('login') ? $next($request) : redirect()->route('login');
        }

        $response = $next($request);
        if (! $request->routeIs('login', 'panel.login.*')
            && ($response->isSuccessful() || $response->isRedirection())
            && $guard->check()) {
            $session->put(self::LAST_ACTIVITY, $now);
        }

        return $response;
    }
}

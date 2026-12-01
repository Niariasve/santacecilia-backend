<?php

namespace App\Http\Middleware;

use App\Policies\ResidentAccess;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureResidentMobileAccess
{
    public const ABILITY = 'resident-mobile';

    public function __construct(private readonly ResidentAccess $access)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        abort_unless($token instanceof PersonalAccessToken && in_array(self::ABILITY, $token->abilities ?? [], true), 401);
        abort_unless($this->access->allows($user), 403);

        return $next($request);
    }
}

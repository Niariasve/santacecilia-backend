<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ExpireIdlePanelSession;
use App\Models\User;
use App\Notifications\PanelLoginCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PanelLoginController extends Controller
{
    private const SESSION_KEY = 'panel_login_challenge_id';

    private const MAX_ATTEMPTS = 5;

    public function start(Request $request): RedirectResponse
    {
        $credentials = $request->validate(
            ['email' => 'required|email|max:255', 'password' => 'required|string|max:1024'],
            [
                'email.required' => 'Ingresa tu correo electrónico.',
                'email.email' => 'Ingresa un correo electrónico válido.',
                'email.max' => 'El correo electrónico no puede superar los 255 caracteres.',
                'password.required' => 'Ingresa tu contraseña.',
                'password.string' => 'Ingresa una contraseña válida.',
                'password.max' => 'La contraseña no puede superar los 1024 caracteres.',
            ],
        );
        $guard = Auth::guard('web');

        if (! $guard->validate($credentials) || Gate::forUser($user = $guard->getLastAttempted())->denies('has-panel-role')) {
            return redirect()->route('login')->withErrors(['email' => 'No se pudo iniciar sesión.']);
        }

        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerate(true);
        $id = (string) Str::uuid();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('panel_login_challenges')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'code_hash' => $this->codeHash($id, $code),
            'expires_at' => now()->addMinutes(5),
        ]);

        $user->notify(new PanelLoginCode($code));
        $request->session()->put(self::SESSION_KEY, $id);

        return redirect()->route('login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $code = $request->input('code');
        if (! is_string($id) || ! is_string($code) || ! preg_match('/\A[0-9]{6}\z/', $code)) {
            return $this->invalidCode();
        }

        $challenge = DB::table('panel_login_challenges')->where('id', $id)->first();
        $user = $challenge === null ? null : User::find($challenge->user_id);
        if ($user === null || Gate::forUser($user)->denies('has-panel-role')) {
            return $this->invalidCode();
        }

        $pending = DB::table('panel_login_challenges')
            ->where('id', $id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('failed_attempts', '<', self::MAX_ATTEMPTS);

        if (! hash_equals($challenge->code_hash, $this->codeHash($id, $code))) {
            $pending->increment('failed_attempts');

            return $this->invalidCode();
        }

        if ($pending->update(['consumed_at' => now()]) !== 1) {
            return $this->invalidCode();
        }

        $request->session()->forget(self::SESSION_KEY);
        Auth::guard('web')->login($user);
        $request->session()->put(ExpireIdlePanelSession::LAST_ACTIVITY, now()->timestamp);

        return redirect()->route('panel.home');
    }

    private function codeHash(string $id, string $code): string
    {
        return hash_hmac('sha256', 'panel-login:'.$id.':'.$code, config('app.key'));
    }

    private function invalidCode(): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['code' => 'El código no es válido o ha caducado.']);
    }
}

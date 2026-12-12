<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso al panel | Santa Cecilia</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center p-4">
    @php($awaitingCode = session()->has('panel_login_challenge_id'))
    <main aria-labelledby="login-title" class="w-full max-w-sm">
        <p class="mb-4 text-center text-base font-semibold">Santa Cecilia<span class="block text-xs font-normal text-secundaria">Panel administrativo</span></p>
        <div class="card p-6">
            <p class="text-xs font-medium text-secundaria">{{ $awaitingCode ? 'Paso 2 de 2' : 'Paso 1 de 2' }}</p>
            <h1 id="login-title" class="mt-1">{{ $awaitingCode ? 'Verifica tu código' : 'Acceso al panel' }}</h1>
            <p class="mt-1 mb-5 text-secundaria" id="login-hint">
                @if ($awaitingCode)
                    Ingresa el código de seis dígitos que enviamos a tu correo electrónico. El código vence a los cinco minutos.
                @else
                    Ingresa tu correo electrónico y contraseña para recibir un código de acceso.
                @endif
            </p>

            @if ($errors->any())
                <ul class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-red-800" role="alert">
                    @foreach ($errors->getMessages() as $field => $messages)
                        <li id="login-{{ $field }}-error">{{ implode(' ', $messages) }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($awaitingCode)
                <form class="space-y-4" method="post" action="{{ route('panel.login.verify') }}">
                    @csrf
                    <div>
                        <label for="code">Código de acceso</label>
                        <input id="code" name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" aria-describedby="{{ $errors->has('code') ? 'login-hint login-code-error' : 'login-hint' }}" @if ($errors->has('code')) aria-invalid="true" @endif>
                    </div>
                    <button class="btn w-full">Verificar código</button>
                </form>

                <details class="mt-4 border-t border-borde" @if ($errors->has('email') || $errors->has('password')) open @endif>
                    <summary class="cursor-pointer py-3 font-medium text-ceibo">Volver a ingresar mis credenciales</summary>
            @endif
            <form class="space-y-4" method="post" action="{{ route('panel.login.start') }}">
                @csrf
                <div>
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" required autocomplete="username" @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-email-error" @endif>
                </div>
                <div>
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-password-error" @endif>
                </div>
                <button class="btn w-full">Enviar código de acceso</button>
            </form>
            @if ($awaitingCode)
                </details>
            @endif
        </div>
    </main>
</body>
</html>

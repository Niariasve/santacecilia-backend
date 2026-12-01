<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso al panel | Santa Cecilia</title>
    <style>
        :root { font-family: system-ui, sans-serif; color: #1b2727; background: #f6f5f1; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; }
        main { width: min(100%, 30rem); padding: clamp(1.25rem, 5vw, 2.5rem); background: #fff; border: 1px solid #d0d8d5; border-radius: 1rem; }
        .brand { margin: 0; color: #1f5f5b; font-weight: 750; }
        .step { display: inline-block; margin: 1.75rem 0 .5rem; padding: .25rem .65rem; background: #f7e6bd; border-radius: 1rem; font-size: .875rem; font-weight: 650; }
        h1 { margin: 0; font-size: clamp(1.5rem, 5vw, 2rem); line-height: 1.15; }
        .hint { margin: .65rem 0 1.5rem; color: #435451; line-height: 1.5; }
        form { display: grid; gap: .9rem; }
        label { display: block; margin-bottom: .35rem; font-weight: 650; }
        input, button { width: 100%; min-height: 2.75rem; padding: .65rem .8rem; border-radius: .5rem; font: inherit; }
        input { border: 1px solid #697b77; background: #fff; color: inherit; }
        button { border: 1px solid #1f5f5b; background: #1f5f5b; color: #fff; cursor: pointer; font-weight: 650; }
        button:hover { background: #184b48; }
        :focus-visible { outline: 3px solid #1f5f5b; outline-offset: 3px; }
        .errors { padding: .75rem .75rem .75rem 2rem; border: 1px solid #9b382d; border-radius: .5rem; color: #812d24; background: #fff5f2; }
        details { margin-top: 1.25rem; border-top: 1px solid #d0d8d5; padding-top: 1rem; }
        details form { margin-top: 1rem; }
        summary { min-height: 44px; padding-block: .75rem; cursor: pointer; color: #1f5f5b; font-weight: 650; }
        summary:hover { text-decoration: underline; }
    </style>
</head>
<body>
    @php($awaitingCode = session()->has('panel_login_challenge_id'))
    <main aria-labelledby="login-title">
        <p class="brand">Santa Cecilia · Panel administrativo</p>
        <p class="step">{{ $awaitingCode ? 'Paso 2 de 2' : 'Paso 1 de 2' }}</p>
        <h1 id="login-title">{{ $awaitingCode ? 'Verifica tu código' : 'Acceso al panel' }}</h1>
        <p class="hint" id="login-hint">
            @if ($awaitingCode)
                Ingresa el código de seis dígitos que enviamos a tu correo electrónico. El código vence a los cinco minutos.
            @else
                Ingresa tu correo electrónico y contraseña para recibir un código de acceso.
            @endif
        </p>

        @if ($errors->any())
            <ul class="errors" role="alert">
                @foreach ($errors->getMessages() as $field => $messages)
                    <li id="login-{{ $field }}-error">{{ implode(' ', $messages) }}</li>
                @endforeach
            </ul>
        @endif

        @if ($awaitingCode)
            <form method="post" action="{{ route('panel.login.verify') }}">
                @csrf
                <div>
                    <label for="code">Código de acceso</label>
                    <input id="code" name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" aria-describedby="{{ $errors->has('code') ? 'login-hint login-code-error' : 'login-hint' }}" @if ($errors->has('code')) aria-invalid="true" @endif>
                </div>
                <button>Verificar código</button>
            </form>

            <details @if ($errors->has('email') || $errors->has('password')) open @endif>
                <summary>Volver a ingresar mis credenciales</summary>
        @endif
        <form method="post" action="{{ route('panel.login.start') }}">
            @csrf
            <div>
                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email" required autocomplete="username" @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-email-error" @endif>
            </div>
            <div>
                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-password-error" @endif>
            </div>
            <button>Enviar código de acceso</button>
        </form>
        @if ($awaitingCode)
            </details>
        @endif
    </main>
</body>
</html>

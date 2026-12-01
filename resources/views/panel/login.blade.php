<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso al panel | Santa Cecilia</title>
    <style>
        :root { font-family: system-ui, sans-serif; color: #1b2727; background: #f6f5f1; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; }
        .identity { border-top: .375rem solid #1f5f5b; border-bottom: 1px solid #d0d8d5; padding: 1.25rem clamp(1.25rem, 5vw, 3rem); background: #eeeee6; }
        .identity-label { margin: 0 0 .4rem; color: #435451; font-size: .75rem; font-weight: 750; letter-spacing: .1em; text-transform: uppercase; }
        .brand { margin: 0; color: #1f5f5b; font-size: clamp(1.5rem, 5vw, 2.5rem); line-height: 1; font-weight: 800; letter-spacing: -.055em; }
        .identity { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
        .park { width: clamp(4rem, 22vw, 7rem); height: auto; flex: none; color: #245b54; }
        main { padding: clamp(2rem, 6vw, 5rem) clamp(1.25rem, 5vw, 4rem); min-width: 0; }
        .access { max-width: 25rem; margin-inline: auto; }
        .step { display: flex; align-items: center; gap: .625rem; margin: 0 0 1.25rem; color: #435451; font-size: .875rem; font-weight: 700; }
        .step::before { content: ""; width: 1.75rem; height: .1875rem; background: #e0a93b; }
        h1 { margin: 0; font-size: clamp(1.875rem, 4vw, 3.25rem); line-height: 1.04; letter-spacing: -.045em; }
        .hint { margin: .9rem 0 2rem; color: #435451; line-height: 1.55; }
        form { display: grid; gap: 1rem; }
        label { display: block; margin-bottom: .35rem; font-weight: 650; }
        input, button { width: 100%; min-height: 2.875rem; padding: .65rem .8rem; border-radius: .25rem; font: inherit; }
        input { border: 1px solid #697b77; background: #fff; color: inherit; }
        button { border: 1px solid #1f5f5b; background: #1f5f5b; color: #fff; cursor: pointer; font-weight: 650; }
        button:hover { background: #184b48; }
        :focus-visible { outline: 3px solid #1f5f5b; outline-offset: 3px; }
        .errors { padding: .75rem .75rem .75rem 2rem; border: 1px solid #9b382d; border-radius: .5rem; color: #812d24; background: #fff5f2; }
        details { margin-top: 1.25rem; border-top: 1px solid #d0d8d5; padding-top: 1rem; }
        details form { margin-top: 1rem; }
        summary { min-height: 44px; padding-block: .75rem; cursor: pointer; color: #1f5f5b; font-weight: 650; }
        summary:hover { text-decoration: underline; }
        details button { background: transparent; color: #1f5f5b; }
        details button:hover { background: #eeeee6; }
        @media (min-width: 52rem) {
            body { display: grid; grid-template-columns: minmax(17rem, 34%) minmax(0, 1fr); }
            .identity { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; gap: 3rem; border-bottom: 0; border-right: 1px solid #d0d8d5; padding: 3rem clamp(1.5rem, 4vw, 4rem); }
            .identity { align-items: flex-start; }
            .park { width: calc(100% + 2rem); margin-inline: -1rem; }
            main { padding-block-start: clamp(5rem, 15vh, 10rem); }
        }
    </style>
</head>
<body>
    @php($awaitingCode = session()->has('panel_login_challenge_id'))
    <header class="identity">
        <div>
            <p class="identity-label">Panel administrativo</p>
            <p class="brand">Santa Cecilia</p>
        </div>
        <svg class="park" viewBox="0 0 320 228" fill="none" aria-hidden="true" focusable="false">
            <circle cx="225" cy="58" r="23" fill="#e5b65d"/>
            <path d="M5 146Q43 121 68 97T104 86Q119 91 139 112Q163 96 186 82T218 83Q246 112 315 135V165H5Z" fill="#d1dcd1"/>
            <path d="M5 157Q56 128 91 132T166 126Q217 102 252 119T315 141V167Q249 149 198 161T83 162T5 170Z" fill="#abc4b4"/>
            <g stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M103 47q6-2 11 5 2-8 9-9m12 17q5-1 8 4 2-6 7-7"/>
                <path d="M27 156c-15-1-17-16-8-23-5-12 4-23 14-23 2-16 23-19 30-5 13-2 21 10 17 21 13 13 1 28-12 27-13 8-27 7-41 3Z" fill="#8eb29e"/>
                <path d="M46 186v-47m0 14-10-10m10 3 12-14"/>
                <path d="m180 186 14-56 17 56m44-3 13-53 16 53m-90-53h74m-65 4v33m27-33v33"/>
                <path d="M201 167q15 5 31 0v5q-16 5-31 0Z" fill="#e5b65d"/>
                <path d="M8 190q36-9 77-3m72 3q65-9 141-3" opacity=".65"/>
            </g>
            <path d="M67 220q15-18 56-28t25-23q-8-6-28-8 29-1 41 9 15 15-22 26t-44 24Z" fill="#d8c9a7"/>
        </svg>
    </header>
    <main aria-labelledby="login-title">
        <div class="access">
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
        </div>
    </main>
</body>
</html>

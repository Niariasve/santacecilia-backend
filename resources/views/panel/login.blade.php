<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso al panel</title>
</head>
<body>
    <h1>Acceso al panel</h1>
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @if (session()->has('panel_login_challenge_id'))
        <form method="post" action="{{ url('/panel/login/code') }}">
            @csrf
            <label for="code">Código de acceso</label>
            <input id="code" name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code">
            <button>Verificar código</button>
        </form>
    @endif
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" required autocomplete="username">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button>Enviar código de acceso</button>
    </form>
</body>
</html>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel sign-in</title>
</head>
<body>
    <h1>Panel sign-in</h1>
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
            <label for="code">Email code</label>
            <input id="code" name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code">
            <button>Verify code</button>
        </form>
    @endif
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="username">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button>Send sign-in code</button>
    </form>
</body>
</html>

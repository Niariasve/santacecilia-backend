<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detalle de villa · Santa Cecilia</title>
    <style>
        body { margin: 0; background: #f6f5f1; color: #1b2727; font: 1rem/1.5 system-ui, sans-serif; }
        main { max-width: 52rem; margin-inline: auto; padding: clamp(1rem, 4vw, 2.5rem); }
        dl { padding: 1rem; background: white; }
        dt { font-weight: bold; }
        dd { margin: 0 0 .75rem; overflow-wrap: anywhere; }
        dd:last-child { margin-bottom: 0; }
        a { color: #1f5f5b; }
        a:focus-visible { outline: 2px solid #1f5f5b; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <a href="{{ route('panel.villas.index') }}">Volver al listado de villas</a>
        <h1>Detalle de villa</h1>
        @include('panel.partials.logout')
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @error('delivery')
            <p role="alert">{{ $message }}</p>
        @enderror
        <dl>
            <dt>Etapa</dt>
            <dd>{{ $villa->stage }}</dd>
            <dt>Manzana</dt>
            <dd>{{ $villa->block }}</dd>
            <dt>Número</dt>
            <dd>{{ $villa->number }}</dd>
            <dt>Estado de registro</dt>
            <dd>{{ $villa->registrationStatusLabel() }}</dd>
        </dl>
        @if (! $villa->has_active_owner && ! $villa->has_pending_invitation)
            @can('inviteOwner', App\Models\Villa::class)
                <a href="{{ route('panel.villas.invitations.create', $villa) }}">Invitar al propietario</a>
            @endcan
        @endif
        @if (! $villa->has_active_owner && $villa->has_pending_invitation)
            @can('inviteOwner', App\Models\Villa::class)
                <form action="{{ route('panel.villas.invitations.resend', $villa) }}" method="post">
                    @csrf
                    <button>Reenviar por correo</button>
                </form>
            @endcan
        @endif
    </main>
</body>
</html>

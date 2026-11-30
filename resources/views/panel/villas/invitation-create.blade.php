<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invitar al propietario · Santa Cecilia</title>
</head>
<body>
<main>
    <a href="{{ route('panel.villas.show', $villa) }}">Volver al detalle de la villa</a>
    <h1>Invitar al propietario</h1>
    <p>Etapa {{ $villa->stage }} · Manzana {{ $villa->block }} · Número {{ $villa->number }}</p>
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @if ($villa->has_active_owner)
        <p>Ya tiene propietario.</p>
    @elseif ($villa->has_pending_invitation)
        <p>La villa ya tiene una invitación vigente.</p>
    @else
        <form method="post" action="{{ route('panel.villas.invitations.store', $villa) }}">
            @csrf
            <p><label for="name">Nombre</label> <input id="name" name="name" required maxlength="255"></p>
            <p><label for="phone">Teléfono</label> <input id="phone" name="phone" type="tel" required maxlength="64"></p>
            <p><label for="email">Correo electrónico</label> <input id="email" name="email" type="email" required maxlength="255"></p>
            <fieldset>
                <legend>Medio de entrega</legend>
                <label><input type="radio" name="delivery" value="physical" checked> Entrega física</label>
                <label><input type="radio" name="delivery" value="email"> Correo electrónico</label>
            </fieldset>
            <button>Generar código</button>
        </form>
    @endif
</main>
</body>
</html>

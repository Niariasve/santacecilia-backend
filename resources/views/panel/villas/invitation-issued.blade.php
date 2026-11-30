<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Código de invitación · Santa Cecilia</title>
</head>
<body>
<main>
    <h1>Código de invitación</h1>
    <p><code>{{ $code }}</code></p>
    <p>El código es válido durante siete días. Imprime esta página para entregarla al propietario.</p>
    <a href="{{ route('panel.villas.show', $villaId) }}">Volver al detalle de la villa</a>
</main>
</body>
</html>

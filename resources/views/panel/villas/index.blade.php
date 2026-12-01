<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Villas · Santa Cecilia</title>
    <style>
        body { margin: 0; background: #f6f5f1; color: #1b2727; font: 1rem/1.5 system-ui, sans-serif; }
        main { max-width: 52rem; margin-inline: auto; padding: clamp(1rem, 4vw, 2.5rem); }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: .65rem; text-align: left; border-bottom: 1px solid #d6dfde; overflow-wrap: anywhere; }
        th { background: #1f5f5b; color: white; }
        nav { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem; }
        a { color: #1f5f5b; }
        a:focus-visible { outline: 2px solid #1f5f5b; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <h1 id="villa-heading">Villas</h1>
        @include('panel.partials.logout')
        @can('create', App\Models\Villa::class)
            <p><a href="{{ route('panel.villas.create') }}">Nueva villa</a></p>
        @endcan
        @if ($villas->isEmpty())
            <p>No se encontraron villas.</p>
        @else
            <table aria-labelledby="villa-heading">
                <thead>
                    <tr>
                        <th scope="col">Etapa</th>
                        <th scope="col">Manzana</th>
                        <th scope="col">Número</th>
                        <th scope="col">Estado de registro</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($villas as $villa)
                        <tr>
                            <td>{{ $villa->stage }}</td>
                            <td>{{ $villa->block }}</td>
                            <td><a href="{{ route('panel.villas.show', $villa->id) }}">{{ $villa->number }}</a></td>
                            <td>{{ $villa->registrationStatusLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if ($villas->previousPageUrl() || $villas->nextPageUrl())
            <nav aria-label="Páginas del listado de villas">
                @if ($villas->previousPageUrl())
                    <a href="{{ $villas->previousPageUrl() }}" rel="prev">Página anterior</a>
                @endif
                @if ($villas->nextPageUrl())
                    <a href="{{ $villas->nextPageUrl() }}" rel="next">Página siguiente</a>
                @endif
            </nav>
        @endif
    </main>
</body>
</html>

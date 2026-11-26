<!doctype html>
<html lang="en">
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
        @if ($villas->isEmpty())
            <p>No villas found.</p>
        @else
            <table aria-labelledby="villa-heading">
                <thead>
                    <tr>
                        <th scope="col">Stage</th>
                        <th scope="col">Block</th>
                        <th scope="col">Number</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($villas as $villa)
                        <tr>
                            <td>{{ $villa->etapa }}</td>
                            <td>{{ $villa->manzana }}</td>
                            <td>{{ $villa->numero }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if ($villas->previousPageUrl() || $villas->nextPageUrl())
            <nav aria-label="Villa pages">
                @if ($villas->previousPageUrl())
                    <a href="{{ $villas->previousPageUrl() }}" rel="prev">Previous page</a>
                @endif
                @if ($villas->nextPageUrl())
                    <a href="{{ $villas->nextPageUrl() }}" rel="next">Next page</a>
                @endif
            </nav>
        @endif
    </main>
</body>
</html>

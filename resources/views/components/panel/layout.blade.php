@props(['title'])
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Santa Cecilia</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-papel font-sans text-tinta md:grid md:grid-cols-[15rem_minmax(0,1fr)]">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:bg-white focus:p-3">Saltar al contenido</a>
    <header class="flex flex-wrap items-center gap-4 border-b border-separador bg-white p-4 md:flex-col md:items-stretch md:border-r md:border-b-0 md:p-5 print:hidden">
        <p class="text-xl font-bold text-ceibo">Santa Cecilia</p>
        <nav aria-label="Menú principal" class="flex flex-1 flex-wrap gap-2 md:flex-col">
            @can('viewAny', App\Models\Villa::class)
                <a href="{{ route('panel.villas.index') }}" @if (request()->routeIs('panel.villas.*')) aria-current="page" @endif class="nav-link">Villas</a>
            @endcan
        </nav>
        @include('panel.partials.logout')
    </header>
    <main id="contenido" class="mx-auto w-full max-w-4xl p-4 md:p-8 print:p-0">
        {{ $slot }}
    </main>
</body>
</html>

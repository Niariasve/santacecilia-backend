@props(['title'])
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Santa Cecilia</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen md:grid md:grid-cols-[14rem_minmax(0,1fr)]">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:bg-white focus:p-3">Saltar al contenido</a>
    <header class="flex flex-wrap items-center gap-4 bg-lateral p-3 text-white md:flex-col md:items-stretch md:p-4 print:hidden">
        <p class="px-3 text-base font-semibold">Santa Cecilia<span class="block text-xs font-normal text-slate-400">Panel administrativo</span></p>
        <nav aria-label="Menú principal" class="flex flex-1 flex-wrap gap-2 md:flex-col">
            @can('manage-claims')
                <a href="{{ route('panel.reclamos.index') }}" @if (request()->routeIs('panel.reclamos.*')) aria-current="page" @endif class="nav-link">Reclamos</a>
            @endcan
            @can('moderate-comments')
                <a href="{{ route('panel.comentarios.index') }}" @if (request()->routeIs('panel.comentarios.*')) aria-current="page" @endif class="nav-link">Comentarios</a>
            @endcan
            @can('viewAny', App\Models\Villa::class)
                <a href="{{ route('panel.villas.index') }}" @if (request()->routeIs('panel.villas.*')) aria-current="page" @endif class="nav-link">Villas</a>
            @endcan
        </nav>
        @include('panel.partials.logout')
    </header>
    <main id="contenido" class="w-full max-w-6xl p-4 md:p-6 print:p-0">
        {{ $slot }}
    </main>
</body>
</html>

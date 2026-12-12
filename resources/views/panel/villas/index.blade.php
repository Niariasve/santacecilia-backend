<x-panel.layout title="Villas">
    <h1 id="villa-heading">Villas</h1>
    @can('create', App\Models\Villa::class)
        <p class="mb-4"><a href="{{ route('panel.villas.create') }}" class="btn">Nueva villa</a></p>
    @endcan
    @if ($villas->isEmpty())
        <p>No se encontraron villas.</p>
    @else
        <div class="overflow-x-auto rounded-3xl bg-white p-3">
        <table aria-labelledby="villa-heading" class="w-full text-left [&_td]:border-t [&_td]:border-separador [&_td]:p-3 [&_th]:p-3">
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
        </div>
    @endif
    @if ($villas->previousPageUrl() || $villas->nextPageUrl())
        <nav aria-label="Páginas del listado de villas" class="mt-4 flex gap-4">
            @if ($villas->previousPageUrl())
                <a href="{{ $villas->previousPageUrl() }}" rel="prev">Página anterior</a>
            @endif
            @if ($villas->nextPageUrl())
                <a href="{{ $villas->nextPageUrl() }}" rel="next">Página siguiente</a>
            @endif
        </nav>
    @endif
</x-panel.layout>

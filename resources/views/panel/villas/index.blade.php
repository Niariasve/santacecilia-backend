<x-panel.layout title="Villas">
    <div class="page-header">
        <h1 id="villa-heading">Villas</h1>
    @can('create', App\Models\Villa::class)
        <a href="{{ route('panel.villas.create') }}" class="btn">Nueva villa</a>
    @endcan
    </div>
    @if ($villas->isEmpty())
        <p>No se encontraron villas.</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-borde bg-white">
        <table aria-labelledby="villa-heading" class="w-full whitespace-nowrap text-left [&_tbody_tr:hover]:bg-slate-50 [&_td]:border-t [&_td]:border-borde [&_td]:px-4 [&_td]:py-2.5 [&_th]:px-4 [&_th]:py-2.5 [&_thead]:bg-slate-50 [&_thead]:text-xs [&_thead]:text-secundaria">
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
                        <td><span @class(['badge', 'badge-green' => $villa->has_active_owner, 'badge-amber' => ! $villa->has_active_owner && $villa->has_pending_invitation, 'badge-gray' => ! $villa->has_active_owner && ! $villa->has_pending_invitation])>{{ $villa->registrationStatusLabel() }}</span></td>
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

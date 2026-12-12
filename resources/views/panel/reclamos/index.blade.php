<x-panel.layout title="Reclamos">
    <div class="page-header">
        <h1 id="claims-heading">Reclamos</h1>
    </div>
    @if ($errors->any())
        <p role="alert" class="mb-3 text-red-700">{{ $errors->first() }}</p>
    @endif
    <form method="get" action="{{ route('panel.reclamos.index') }}" class="card mb-4 grid items-end gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <label>Estado
            <select name="estado" class="field">
                <option value="">Todos</option>
                @foreach (App\Models\Reclamo::ESTADOS as $estado)
                    <option @selected(($filters['estado'] ?? '') === $estado)>{{ $estado }}</option>
                @endforeach
            </select>
        </label>
        <label>Categoría
            <select name="categoria_id" class="field">
                <option value="">Todas</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['categoria_id'] ?? '') == $category->id)>{{ $category->nombre }}</option>
                @endforeach
            </select>
        </label>
        <label>Prioridad
            <select name="prioridad" class="field">
                <option value="">Todas</option>
                @foreach (App\Models\Reclamo::PRIORIDADES as $priority)
                    <option value="{{ $priority }}" @selected(($filters['prioridad'] ?? '') === $priority)>{{ ucfirst($priority) }}</option>
                @endforeach
            </select>
        </label>
        <label>Desde <input type="date" name="desde" value="{{ $filters['desde'] ?? '' }}"></label>
        <label>Hasta <input type="date" name="hasta" value="{{ $filters['hasta'] ?? '' }}"></label>
        <label class="flex h-9 items-center gap-2"><input type="checkbox" name="vencidos" value="1" @checked($filters['vencidos'] ?? false)> Plazo vencido</label>
        <div class="flex items-center gap-4 sm:col-span-3 lg:col-span-6">
            <button class="btn">Filtrar</button>
            <a href="{{ route('panel.reclamos.index') }}">Limpiar filtros</a>
        </div>
    </form>
    @if ($claims->isEmpty())
        <p>{{ $filters === [] ? 'No hay reclamos.' : 'No hay reclamos con estos filtros.' }}</p>
    @else
        <div class="table-wrap">
            <table aria-labelledby="claims-heading" class="data-table">
                <thead>
                    <tr>
                        @foreach (['N.º', 'Asunto', 'Villa', 'Categoría', 'Prioridad', 'Estado', 'Plazo'] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($claims as $claim)
                        <tr>
                            <td>{{ $claim->id }}</td>
                            <td><a href="{{ route('panel.reclamos.show', $claim) }}">{{ $claim->asunto }}</a></td>
                            <td>{{ $claim->villa->stage }}-{{ $claim->villa->block }}-{{ $claim->villa->number }}</td>
                            <td>{{ $claim->categoria->nombre }}</td>
                            <td>
                                @if ($claim->prioridad)
                                    <span @class(['badge', 'badge-amber' => $claim->prioridad === 'urgente', 'badge-gray' => $claim->prioridad !== 'urgente'])>{{ ucfirst($claim->prioridad) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td><x-panel.claim-status :estado="$claim->estado" /></td>
                            <td><x-panel.deadline :claim="$claim" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-panel.layout>

<x-panel.layout title="Reclamo {{ $claim->id }}">
    <a class="back" href="{{ route('panel.reclamos.index') }}">Volver a la bandeja</a>
    <div class="page-header">
        <h1>Reclamo {{ $claim->id }} · {{ $claim->asunto }}</h1>
        <x-panel.claim-status :estado="$claim->estado" />
    </div>
    @if (session('status'))
        <p role="status" class="mb-3">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="mb-3 text-red-700">{{ $errors->first() }}</p>
    @endif
    <dl class="card mb-4 grid max-w-3xl grid-cols-[10rem_minmax(0,1fr)] gap-y-3 [&_dd]:break-words [&_dt]:text-secundaria">
        <dt>Villa</dt>
        <dd>Etapa {{ $claim->villa->stage }} · Manzana {{ $claim->villa->block }} · Número {{ $claim->villa->number }}</dd>
        <dt>Categoría</dt>
        <dd>{{ $claim->categoria->nombre }}</dd>
        <dt>Lugar</dt>
        <dd>{{ $claim->en_area_comun ? $claim->referencia : 'La villa' }}</dd>
        <dt>Creado</dt>
        <dd>{{ $claim->creado_en->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</dd>
        <dt>Plazo</dt>
        <dd><x-panel.deadline :claim="$claim" /></dd>
        <dt>Descripción</dt>
        <dd>{{ $claim->descripcion }}</dd>
    </dl>
    <form method="post" action="{{ route('panel.reclamos.priority', $claim) }}" class="card mb-4 flex max-w-3xl items-end gap-3">
        @csrf
        <label class="flex-1">Prioridad
            <select name="prioridad" class="field" required>
                <option value="">Sin prioridad</option>
                @foreach (App\Models\Reclamo::PRIORIDADES as $priority)
                    <option value="{{ $priority }}" @selected($claim->prioridad === $priority)>{{ ucfirst($priority) }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn">Guardar prioridad</button>
    </form>
    @if ($photos->isNotEmpty())
        <section class="card mb-4 max-w-3xl">
            <h2 class="mb-3 font-semibold">Fotos</h2>
            <div class="flex flex-wrap gap-3">
                @foreach ($photos as $photo)
                    <a href="{{ $photo }}"><img src="{{ $photo }}" alt="Foto {{ $loop->iteration }} del reclamo" class="size-32 rounded-md object-cover"></a>
                @endforeach
            </div>
        </section>
    @endif
    <section class="card max-w-3xl">
        <h2 class="mb-3 font-semibold">Seguimiento</h2>
        <ol class="space-y-2">
            @foreach ($events as $event)
                <li>
                    <span class="text-secundaria">{{ Illuminate\Support\Carbon::parse($event->creado_en)->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</span>
                    · {{ $event->estado }}@if ($event->detalle) — {{ $event->detalle }}@endif
                </li>
            @endforeach
        </ol>
    </section>
</x-panel.layout>

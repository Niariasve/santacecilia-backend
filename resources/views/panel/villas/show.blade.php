<x-panel.layout title="Detalle de villa">
    <a class="back" href="{{ route('panel.villas.index') }}">Volver al listado de villas</a>
    <div class="page-header"><h1>Detalle de villa</h1></div>
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif
    @error('delivery')
        <p role="alert">{{ $message }}</p>
    @enderror
    <dl class="card mb-4 grid max-w-2xl grid-cols-[12rem_minmax(0,1fr)] gap-y-3 [&_dd]:break-words [&_dt]:text-secundaria">
        <dt>Etapa</dt>
        <dd>{{ $villa->stage }}</dd>
        <dt>Manzana</dt>
        <dd>{{ $villa->block }}</dd>
        <dt>Número</dt>
        <dd>{{ $villa->number }}</dd>
        <dt>Estado de registro</dt>
        <dd><span @class(['badge', 'badge-green' => $villa->has_active_owner, 'badge-amber' => ! $villa->has_active_owner && $villa->has_pending_invitation, 'badge-gray' => ! $villa->has_active_owner && ! $villa->has_pending_invitation])>{{ $villa->registrationStatusLabel() }}</span></dd>
    </dl>
    @if (! $villa->has_active_owner && ! $villa->has_pending_invitation)
        @can('inviteOwner', App\Models\Villa::class)
            <a href="{{ route('panel.villas.invitations.create', $villa) }}">Invitar al propietario</a>
        @endcan
    @endif
    @if (! $villa->has_active_owner && $villa->has_pending_invitation)
        @can('inviteOwner', App\Models\Villa::class)
            <form action="{{ route('panel.villas.invitations.resend', $villa) }}" method="post">
                @csrf
                <button class="btn">Reenviar por correo</button>
            </form>
        @endcan
    @endif
</x-panel.layout>

<x-panel.layout title="Detalle de villa">
    <a href="{{ route('panel.villas.index') }}">Volver al listado de villas</a>
    <h1>Detalle de villa</h1>
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif
    @error('delivery')
        <p role="alert">{{ $message }}</p>
    @enderror
    <dl class="card [&_dd]:mb-3 [&_dd]:break-words [&_dt]:font-semibold">
        <dt>Etapa</dt>
        <dd>{{ $villa->stage }}</dd>
        <dt>Manzana</dt>
        <dd>{{ $villa->block }}</dd>
        <dt>Número</dt>
        <dd>{{ $villa->number }}</dd>
        <dt>Estado de registro</dt>
        <dd>{{ $villa->registrationStatusLabel() }}</dd>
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

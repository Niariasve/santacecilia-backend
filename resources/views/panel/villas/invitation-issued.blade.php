<x-panel.layout title="Código de invitación">
    <h1 class="mb-5">Código de invitación</h1>
    <p class="card mb-4 max-w-xl text-2xl"><code>{{ $code }}</code></p>
    <p>El código es válido durante siete días. Imprime esta página para entregarla al propietario.</p>
    <a href="{{ route('panel.villas.show', $villaId) }}">Volver al detalle de la villa</a>
</x-panel.layout>

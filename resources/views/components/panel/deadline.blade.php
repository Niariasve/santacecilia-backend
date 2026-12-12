@props(['claim'])
@php
    $seconds = now()->diffInSeconds($claim->vence_en, false);
    $hours = (int) ceil(abs($seconds) / 3600);
@endphp
@if ($claim->estado === App\Models\Reclamo::RESUELTO)
    Cumplido
@elseif ($claim->estado === App\Models\Reclamo::RECHAZADO)
    —
@elseif ($claim->pausado_en !== null)
    En pausa
@elseif ($seconds < 0)
    <span class="font-medium text-red-700">Vencido · {{ $hours }} h</span>
@else
    Quedan {{ $hours }} h
@endif

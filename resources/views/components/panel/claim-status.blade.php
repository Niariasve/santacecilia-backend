@props(['estado'])
<span @class([
    'badge',
    'badge-green' => $estado === App\Models\Reclamo::RESUELTO,
    'badge-gray' => $estado === App\Models\Reclamo::RECHAZADO,
    'badge-amber' => ! in_array($estado, App\Models\Reclamo::FINALES, true),
])>{{ $estado }}</span>

<x-panel.layout title="Comentarios">
    <div class="page-header">
        <h1 id="comments-heading">Comentarios</h1>
    </div>
    @if (session('status'))
        <p role="status" class="mb-3">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="mb-3 text-red-700">{{ $errors->first() }}</p>
    @endif
    <nav aria-label="Filtro de comentarios" class="mb-4 flex flex-wrap gap-4">
        @foreach (['reportados' => 'Reportados', 'visibles' => 'Todos los visibles', 'ocultos' => 'Ocultos'] as $value => $label)
            <a href="{{ route('panel.comentarios.index', ['filtro' => $value]) }}" @if ($filter === $value) aria-current="page" @endif class="aria-[current=page]:font-semibold aria-[current=page]:underline">{{ $label }}</a>
        @endforeach
    </nav>
    @if ($comments->isEmpty())
        <p>{{ ['reportados' => 'No hay comentarios reportados por revisar.', 'visibles' => 'No hay comentarios.', 'ocultos' => 'No hay comentarios ocultos.'][$filter] }}</p>
    @else
        <ul aria-labelledby="comments-heading" class="max-w-3xl space-y-4">
            @foreach ($comments as $comment)
                <li class="card">
                    <p class="text-secundaria">
                        <span class="font-semibold text-slate-900">{{ $comment->autor->name }}</span>
                        @foreach ($comment->autor->villas as $villa)
                            · Villa {{ $villa->stage }}-{{ $villa->block }}-{{ $villa->number }}
                        @endforeach
                        · {{ $comment->creado_en->timezone('America/Guayaquil')->format('d/m/Y H:i') }}
                    </p>
                    <p class="text-secundaria">En «{{ $comment->publicacion->titulo }}»</p>
                    <p class="my-3 whitespace-pre-line break-words">{{ $comment->texto }}</p>
                    @if ($comment->reportes->isNotEmpty())
                        <p><span class="badge badge-amber">{{ $comment->reportes_count }} {{ $comment->reportes_count === 1 ? 'reporte' : 'reportes' }}</span></p>
                        <ul class="mt-2 list-disc pl-5">
                            @foreach ($comment->reportes as $report)
                                <li class="break-words">{{ App\Models\Comentario::NOMBRES_MOTIVO[$report->motivo] ?? $report->motivo }}@if ($report->detalle): {{ $report->detalle }}@endif</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($comment->oculto_en)
                        <p class="mt-3 text-secundaria">Ocultado por {{ $comment->ocultador?->name ?? 'la administración' }} el {{ $comment->oculto_en->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</p>
                    @else
                        <form method="post" action="{{ route('panel.comentarios.hide', $comment) }}" class="mt-4">
                            @csrf
                            <button class="btn" aria-label="Ocultar el comentario de {{ $comment->autor->name }}" onclick="return confirm('¿Ocultar este comentario? Los residentes dejarán de verlo y no se puede deshacer.')">Ocultar comentario</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($comments->hasPages())
            <nav aria-label="Páginas" class="mt-4 flex gap-4">
                @if ($comments->previousPageUrl())
                    <a href="{{ $comments->previousPageUrl() }}">Anteriores</a>
                @endif
                @if ($comments->nextPageUrl())
                    <a href="{{ $comments->nextPageUrl() }}">Siguientes</a>
                @endif
            </nav>
        @endif
    @endif
</x-panel.layout>

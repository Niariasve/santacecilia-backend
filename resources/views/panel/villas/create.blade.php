<x-panel.layout title="Nueva villa">
    <a class="back" href="{{ route('panel.villas.index') }}">Volver al listado de villas</a>
    <div class="page-header"><h1>Nueva villa</h1></div>
    <form action="{{ route('panel.villas.store') }}" method="post" class="card max-w-xl">
        @csrf
        @foreach (['stage' => 'Etapa', 'block' => 'Manzana', 'number' => 'Número'] as $field => $label)
            <p class="mb-4">
                <label for="{{ $field }}">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="text" required
                    value="{{ is_string(old($field)) ? old($field) : '' }}"
                    @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @error($field)
                    <span id="{{ $field }}-error" role="alert">{{ $message }}</span>
                @enderror
            </p>
        @endforeach
        <button class="btn">Guardar villa</button>
    </form>
</x-panel.layout>

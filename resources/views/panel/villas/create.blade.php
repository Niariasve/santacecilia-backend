<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva villa · Santa Cecilia</title>
    <style>
        body { margin: 0; background: #f6f5f1; color: #1b2727; font: 1rem/1.5 system-ui, sans-serif; }
        main { max-width: 32rem; margin-inline: auto; padding: clamp(1rem, 4vw, 2.5rem); }
        form { padding: 1rem; background: white; }
        label, input { display: block; }
        label { font-weight: bold; }
        input { box-sizing: border-box; width: 100%; padding: .45rem; font: inherit; }
        a { color: #1f5f5b; }
        button { padding: .5rem 1rem; background: #1f5f5b; color: white; font: inherit; }
        :focus-visible { outline: 2px solid #1f5f5b; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <a href="{{ route('panel.villas.index') }}">Volver al listado de villas</a>
        <h1>Nueva villa</h1>
        <form action="{{ route('panel.villas.store') }}" method="post">
            @csrf
            @foreach (['stage' => 'Etapa', 'block' => 'Manzana', 'number' => 'Número'] as $field => $label)
                <p>
                    <label for="{{ $field }}">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="text" required
                        value="{{ is_string(old($field)) ? old($field) : '' }}"
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                    @error($field)
                        <span id="{{ $field }}-error" role="alert">{{ $message }}</span>
                    @enderror
                </p>
            @endforeach
            <button>Guardar villa</button>
        </form>
    </main>
</body>
</html>

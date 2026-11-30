@php
    $errorTecnico = $errors->has('graduacion') || $errors->has('tipo_envase') || $errors->has('capacidad') || $errors->has('ibu');
    $errorPromocion = $errors->has('destacado') || $errors->has('orden_destacado') || $errors->has('precio_oferta') || $errors->has('oferta_desde') || $errors->has('oferta_hasta');
@endphp
<div class="beer-editor-basics">
<div class="mb-3">
    <label for="imagen" class="form-label">Imagen</label>
    @if(isset($cerveza) && $cerveza->imagen)
    <img class="beer-editor-preview" src="{{ $cerveza->imagen }}" alt="Imagen actual de {{ $cerveza->nombre }}">
    @endif
    <input type="file" id="imagen" name="imagen" class="form-control" accept="image/*" @required(!$editandoCerveza)>
</div>
<div class="mb-3">
    <label for="nombre" class="form-label">Nombre</label>
    <input type="text" id="nombre" name="nombre" class="form-control" value="{{ old('nombre', $cerveza->nombre ?? '') }}" required>
</div>
<div class="beer-editor-pair">
<div class="mb-3">
    <label for="precio" class="form-label">Precio</label>
    <input type="number" step="0.01" id="precio" name="precio" class="form-control" value="{{ old('precio', $cerveza->precio ?? '') }}" required>
</div>
<div class="mb-3">
    <label for="stock" class="form-label">Stock</label>
    <input type="number" id="stock" name="stock" class="form-control" value="{{ old('stock', $cerveza->stock ?? '') }}" required>
</div>
</div>
<div class="beer-editor-pair">
<div class="mb-3">
    <label for="marca_id" class="form-label">Marca</label>
    <select id="marca_id" name="marca_id" class="form-select" required>
        <option value="">Seleccione una marca</option>
        @foreach ($marcas as $marca)
            <option value="{{ $marca->id }}" {{ old('marca_id', $cerveza->marca_id ?? '') == $marca->id ? 'selected' : '' }}>
                {{ $marca->nombre }}
            </option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label for="estilo_id" class="form-label">Estilo</label>
    <select id="estilo_id" name="estilo_id" class="form-select" required>
        <option value="">Seleccione un estilo</option>
        @foreach ($estilos as $estilo)
            <option value="{{ $estilo->id }}" {{ old('estilo_id', $cerveza->estilo_id ?? '') == $estilo->id ? 'selected' : '' }}>
                {{ $estilo->nombre }}
            </option>
        @endforeach
    </select>
</div>
</div>
</div>
<details class="beer-editor-section" data-beer-fold data-has-errors="{{ $errorTecnico ? '1' : '0' }}" open>
    <summary><span>Datos técnicos</span><small>{{ old('graduacion', $cerveza->graduacion ?? '') }}% · {{ old('tipo_envase', $cerveza->tipo_envase ?? 'Envase') }} · {{ old('capacidad', $cerveza->capacidad ?? 'Capacidad') }}</small></summary>
    <div class="beer-editor-section-body beer-editor-pair">
<div class="mb-3">
    <label for="graduacion" class="form-label">Graduación (%)</label>
    <input type="number" step="0.1" id="graduacion" name="graduacion" class="form-control" value="{{ old('graduacion', $cerveza->graduacion ?? '') }}" required>
</div>
<div class="mb-3">
    <label for="tipo_envase" class="form-label">Tipo de Envase</label>
    <select id="tipo_envase" name="tipo_envase" class="form-select" required>
        <option value="">— Seleccionar —</option>
        <option value="Lata" {{ old('tipo_envase', $cerveza->tipo_envase ?? '') == 'Lata' ? 'selected' : '' }}>Lata</option>
        <option value="Botella" {{ old('tipo_envase', $cerveza->tipo_envase ?? '') == 'Botella' ? 'selected' : '' }}>Botella</option>
    </select>
</div>
<div class="mb-3">
    <label for="capacidad" class="form-label">Capacidad</label>
    <input type="text" id="capacidad" name="capacidad" class="form-control" value="{{ old('capacidad', $cerveza->capacidad ?? '') }}" required>
</div>
<div class="mb-3">
    <label for="ibu" class="form-label">IBU</label>
    <input type="number" id="ibu" name="ibu" class="form-control" value="{{ old('ibu', $cerveza->ibu ?? '') }}" required>
</div>
    </div>
</details>
<div class="mb-3">
    <label for="descripcion" class="form-label">Descripción</label>
    <textarea id="descripcion" name="descripcion" class="form-control">{{ old('descripcion', $cerveza->descripcion ?? '') }}</textarea>
</div>
<details class="beer-editor-section" data-beer-fold data-has-errors="{{ $errorPromocion ? '1' : '0' }}" open>
    <summary><span>Destacados y ofertas</span><small>{{ old('destacado', $cerveza->destacado ?? false) ? 'Destacada en el home' : 'Sin destacar' }} · {{ filled(old('precio_oferta', $cerveza->precio_oferta ?? null)) ? 'Oferta configurada' : 'Sin oferta' }}</small></summary>
    <div class="beer-editor-section-body">
        @include('cervezas.partials.promocion')
    </div>
</details>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.beer-editor').forEach(function (form) {
        const screen = window.matchMedia('(max-width: 767.98px)');
        const sections = form.querySelectorAll('[data-beer-fold]');
        const adapt = function () {
            sections.forEach(function (section) {
                section.open = !screen.matches || section.dataset.hasErrors === '1';
            });
        };
        adapt();
        screen.addEventListener('change', adapt);
        // Los campos obligatorios siguen accesibles al fallar la validación HTML.
        form.addEventListener('invalid', function (event) {
            let section = event.target.closest('details');
            while (section) {
                section.open = true;
                section = section.parentElement.closest('details');
            }
        }, true);
    });
});
</script>

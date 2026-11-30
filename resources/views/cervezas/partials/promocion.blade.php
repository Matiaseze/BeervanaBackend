<div class="mb-3">
    <p class="form-text mb-2">Administrá las cervezas que aparecen en el inicio desde la selección del home.</p>
    <a href="{{ route('cervezas.destacadas.index') }}" class="btn beer-featured-link">
        <i class="far fa-star" aria-hidden="true"></i> Destacadas del home
    </a>
</div>
<fieldset class="beer-promotion beer-promotion-offer border rounded p-3 mb-4">
    <legend class="float-none w-auto px-2 fs-5">Ofertas</legend>
    <div class="row g-3">
        <div class="col-md-4">
            <label for="precio_oferta" class="form-label">Precio de oferta ($)</label>
            <input id="precio_oferta" type="number" name="precio_oferta" min="0.01" step="0.01" class="form-control"
                value="{{ old('precio_oferta', $cerveza->precio_oferta ?? '') }}">
        </div>
        <div class="col-md-4">
            <label for="oferta_desde" class="form-label">Desde</label>
            <input id="oferta_desde" type="datetime-local" name="oferta_desde" class="form-control"
                value="{{ old('oferta_desde', isset($cerveza) ? $cerveza->oferta_desde?->format('Y-m-d\TH:i') : '') }}">
        </div>
        <div class="col-md-4">
            <label for="oferta_hasta" class="form-label">Hasta</label>
            <input id="oferta_hasta" type="datetime-local" name="oferta_hasta" class="form-control"
                value="{{ old('oferta_hasta', isset($cerveza) ? $cerveza->oferta_hasta?->format('Y-m-d\TH:i') : '') }}">
        </div>
    </div>
    <p class="form-text mb-0 mt-3">Horario: {{ config('app.timezone') }}. El precio debe ser menor al normal. Completá ambas fechas; para quitar la oferta borrá el precio promocional. El pedido conserva el precio al reservar.</p>
</fieldset>

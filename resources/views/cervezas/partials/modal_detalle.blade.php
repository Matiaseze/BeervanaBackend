<div class="modal fade beer-detail" id="detalleModal{{ $cerveza->id }}" tabindex="-1" aria-labelledby="detalleLabel{{ $cerveza->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="detalleLabel{{ $cerveza->id }}">Detalle de cerveza</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <h3 class="beer-detail-name">{{ $cerveza->nombre }}</h3>
                <div class="beer-detail-layout">
                    <div class="beer-detail-image">
                        @if($cerveza->imagen)
                            <img src="{{ $cerveza->imagen }}" alt="{{ $cerveza->nombre }}" loading="lazy">
                        @else
                            <span>Sin imagen</span>
                        @endif
                    </div>
                    <dl class="beer-detail-data">
                        <dt>Marca</dt><dd>{{ $cerveza->marca->nombre ?? 'Sin definir' }}</dd>
                        <dt>Estilo</dt><dd>{{ $cerveza->estilo->nombre ?? 'Sin definir' }}</dd>
                        <dt>Graduación</dt><dd>{{ $cerveza->graduacion }}%</dd>
                        <dt>Amargor (IBU)</dt><dd>{{ $cerveza->ibu }}</dd>
                        <dt>Presentación</dt><dd>{{ $cerveza->tipo_envase }} · {{ $cerveza->capacidad }}</dd>
                        <dt>Stock</dt><dd>{{ $cerveza->stock }} unidades</dd>
                        <dt>Precio</dt><dd>$ {{ number_format($cerveza->precio, 2, ',', '.') }}</dd>
                    </dl>
                </div>
                <section class="beer-detail-description">
                    <h4 class="beer-detail-description-title">Descripción</h4>
                    <p>{{ $cerveza->descripcion ?: 'Sin descripción.' }}</p>
                </section>
            </div>
            <div class="modal-footer">
                <button type="button" class="close-button" data-bs-dismiss="modal">Cerrar</button>
                <a href="{{ route('cervezas.edit', $cerveza) }}" class="btn btn-edit-custom">Editar</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detalleModal{{ $estilo->id }}" tabindex="-1"
                                aria-labelledby="detalleLabel{{ $estilo->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content detalle-modal shadow-lg">
                                        <div class="modal-header">
                                            <h4 class="modal-title" id="detalleLabel{{ $estilo->id }}">
                                                <strong>Detalle del Estilo</strong>
                                            </h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="flex flex-col md:flex-row gap-6">
                                                <div class="beer-details">
                                                    <div class="space-y-3">
                                                        <p><strong>Nombre:</strong> {{ $estilo->nombre }}</p>
                                                        <p><strong>Tipo de Fermentación:</strong> {{ $estilo->tipoFermentacion->nombre ?? 'Sin definir' }}</p>
                                                        <p><strong>Descripción:</strong> {{ $estilo->descripcion }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="close-button" data-bs-dismiss="modal">
                                                Cerrar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

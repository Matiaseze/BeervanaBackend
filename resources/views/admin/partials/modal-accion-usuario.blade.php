<div class="modal fade users-modal" id="modal-accion-usuario" tabindex="-1"
    aria-labelledby="modal-accion-titulo" aria-describedby="modal-accion-mensaje" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" id="form-accion-usuario">
            @csrf
            <input type="hidden" name="_method" value="DELETE" id="accion-usuario-metodo" disabled>
            <div class="modal-header">
                <h5 class="modal-title" id="modal-accion-titulo">Confirmar acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="modal-account">
                    <span class="modal-account-avatar" id="modal-accion-iniciales" aria-hidden="true"></span>
                    <div class="modal-account-data"><strong id="modal-accion-nombre"></strong><small id="modal-accion-email"></small></div>
                    <span class="modal-account-role" id="modal-accion-rol"></span>
                </div>
                <p class="mb-0" id="modal-accion-mensaje"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn" id="accion-usuario-confirmar" disabled>Confirmar</button>
            </div>
        </form>
    </div>
</div>

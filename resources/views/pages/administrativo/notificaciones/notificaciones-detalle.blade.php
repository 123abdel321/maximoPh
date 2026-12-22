<!-- DETALLE DE UN ENVÍO: datos y línea de tiempo -->
<div class="modal fade" id="notificacionDetalleModal" tabindex="-1" role="dialog" aria-labelledby="notificacionDetalleTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down modal-dialog-scrollable" role="document">
        <div class="modal-content pv nt-detalle">
            <div class="modal-header">
                <h5 class="modal-title" id="notificacionDetalleTitulo">Detalle del envío</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-0">
                <dl class="pv-detalle" id="notificacionDetalleDatos"></dl>
                <ol class="nt-linea" id="notificacionDetalleLinea"></ol>
            </div>
            <div class="modal-footer">
                <button type="button" class="pv-btn" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="pv-btn principal" id="notificacionDetalleReenviar" hidden><i class="fas fa-paper-plane"></i> Reenviar</button>
            </div>
        </div>
    </div>
</div>

<!-- REENVIAR: uno (con destino editable) o varios -->
<dialog class="pv-dialogo nt-dialogo" id="notificacionReenviarDialogo">
    <form method="dialog" id="notificacionReenviarForm">
        <header>
            <strong id="notificacionReenviarTitulo">Reenviar</strong>
            <button type="button" class="btn-close" value="cancelar" aria-label="Cerrar" onclick="this.closest('dialog').close()"></button>
        </header>

        <div class="pv-campo" id="notificacionReenviarCampo">
            <label for="notificacionReenviarDestino" id="notificacionReenviarEtiqueta">Enviar a</label>
            <input type="text" class="form-control" id="notificacionReenviarDestino" autocomplete="off">
            <small class="pv-gris">Si el error fue el destino, corrígelo aquí antes de reenviar.</small>
        </div>

        <p id="notificacionReenviarTexto"></p>

        <div class="nt-nota"><i class="fas fa-circle-info"></i><span>Cada reenvío es un envío nuevo y gasta uno de tu saldo. Se envía el mismo contenido de la primera vez.</span></div>

        <footer>
            <button type="button" class="pv-btn" onclick="this.closest('dialog').close()">Cancelar</button>
            <button type="submit" class="pv-btn principal" id="notificacionReenviarConfirmar"><i class="fas fa-paper-plane"></i> Reenviar</button>
        </footer>
    </form>
</dialog>

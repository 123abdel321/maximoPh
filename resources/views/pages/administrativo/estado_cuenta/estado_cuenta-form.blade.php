<div class="modal fade ec-modal" id="estadoCuentaPagoFormModal" tabindex="-1" role="dialog" aria-labelledby="textEstadoCuentaPagoCreate" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-md-down modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <span class="ec-modal-ico" aria-hidden="true"><i class="fas fa-wallet" id="ec_modal_icono"></i></span>
                <div style="flex: 1; min-width: 0;">
                    <h5 class="modal-title" id="textEstadoCuentaPagoCreate" style="display: block;">Pagar</h5>
                    <h5 class="modal-title" id="textEstadoCuentaPagoUpdate" style="display: none;">Editar comprobante</h5>
                    <p class="ec-modal-sub" id="ec_modal_sub"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">

                <img id="imagenes_pasarela" class="ec-modal-medios" src="img/formas_pago.png" alt="Medios de pago aceptados" />

                <div class="ec-ayuda" id="ec_ayuda_comprobante" style="display: none;">
                    <i class="fas fa-circle-info" aria-hidden="true"></i>
                    <span>Sube la foto o captura del comprobante de tu transferencia o consignación. La administración lo revisa y verás el estado en «Mis pagos».</span>
                </div>

                <form id="estadoCuentaPagoForm" class="row needs-invalidation" noinvalidate>

                    <input type="text" class="form-control" name="id_recibo_estado_cuenta_up" id="id_recibo_estado_cuenta_up" style="display: none;">

                    <div id="input_fecha_pago_estado_cuenta" style="display: none;" class="form-group col-12 col-sm-6">
                        <label for="fecha_pago_estado_cuenta" class="form-control-label">¿Qué día pagaste?<span style="color: #b42318">*</span></label>
                        <input type="date" class="form-control" name="fecha_pago_estado_cuenta" id="fecha_pago_estado_cuenta">
                    </div>

                    <div id="input_valor_comprobante_estado_cuenta" style="display: none;" class="form-group col-12 col-sm-6">
                        <label for="valor_comprobante_estado_cuenta" class="form-control-label">Valor que pagaste<span style="color: #b42318">*</span></label>
                        <input type="text" data-type="currency" inputmode="decimal" class="form-control text-align-right" name="valor_comprobante_estado_cuenta" id="valor_comprobante_estado_cuenta" value="0" onfocus="this.select();">
                    </div>

                    <div id="input_valor_pago_estado_cuenta" style="display: none;" class="form-group col-12">
                        <label for="valor_pago_estado_cuenta" class="form-control-label">Valor a pagar<span style="color: #b42318">*</span></label>
                        <input type="text" data-type="currency" inputmode="decimal" class="form-control text-align-right" name="valor_pago_estado_cuenta" id="valor_pago_estado_cuenta" value="0" onfocus="this.select();">
                    </div>

                    <div id="input_imagen_comprobante_estado_cuenta" style="display: none;" class="form-group col-12">
                        <span class="form-control-label">Comprobante</span>
                        <label class="ec-subir" id="ec_subir">
                            <input type="file" accept="image/*" name="imagen_comprobante_estado_cuenta" id="imagen_comprobante_estado_cuenta" onchange="readFileEstadoCuenta(this);" />
                            <span class="ec-subir-ico" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></span>
                            <b id="ec_subir_texto">Toca para subir la foto del comprobante</b>
                            <small id="ec_subir_ayuda">o arrástrala aquí · JPG o PNG</small>
                            <img id="vistaPreviaComprobante" alt="Vista previa del comprobante" />
                        </label>
                    </div>

                    <iframe id="paymentIframe" src="" style="width: 100%; height: 100%; border: none; display: none;" frameborder="0"></iframe>

                </form>

            </div>
            <div class="modal-footer">
                <button type="button" class="ec-btn" data-bs-dismiss="modal">Cancelar</button>
                <button id="saveEstadoCuentaPago" type="button" class="ec-btn principal"><i class="fas fa-paper-plane" aria-hidden="true"></i> Enviar comprobante</button>
                <button id="saveEstadoCuentaPasarela" type="button" class="ec-btn principal" style="display:none;"><i class="fas fa-lock" aria-hidden="true"></i> Ir a pagar</button>
                <button id="updateEstadoCuentaPago" type="button" class="ec-btn principal"><i class="fas fa-check" aria-hidden="true"></i> Guardar cambios</button>
                <button id="saveEstadoCuentaPagoLoading" type="button" class="ec-btn principal" style="display:none;" disabled>
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Enviando…
                </button>
            </div>
        </div>
    </div>
</div>

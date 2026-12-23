<form id="reciboFilterForm" class="pv-form needs-validation" novalidate>

    <!-- CLIENTE -->
    <div class="pv-campo vc-cliente">
        <label for="id_nit_recibo">Inmueble o propietario <span class="vc-req">*</span></label>
        <select name="id_nit_recibo" id="id_nit_recibo" class="form-control" required></select>
    </div>

    <!-- COMPROBANTE -->
    <div class="pv-campo">
        <label for="id_comprobante_recibo">Comprobante <span class="vc-req">*</span></label>
        <select name="id_comprobante_recibo" id="id_comprobante_recibo" class="form-control" required></select>
    </div>

    <!-- FECHA -->
    <div class="pv-campo corto">
        <label for="fecha_manual_recibo">Fecha <span class="vc-req">*</span></label>
        <input name="fecha_manual_recibo" id="fecha_manual_recibo" class="form-control" type="datetime-local" required>
    </div>

    <!-- CONSECUTIVO -->
    <div class="pv-campo mini">
        <label for="documento_referencia_recibo">Consecutivo</label>
        <input type="text" inputmode="numeric" class="form-control" name="documento_referencia_recibo" id="documento_referencia_recibo" autocomplete="off" disabled
            @can('recibo update') title="Escribe el número de un recibo y presiona Enter para editarlo" @endcan>
    </div>

    <!-- TOTAL RECIBIDO -->
    <div class="pv-campo corto">
        <label for="total_abono_recibo">Total recibido</label>
        <input type="text" inputmode="decimal" data-type="currency" class="form-control rc-num rc-total" name="total_abono_recibo" id="total_abono_recibo" value="0" autocomplete="off" disabled
            title="Escribe cuánto entregó el cliente y presiona Enter: se reparte desde la factura más vieja">
    </div>
</form>

<div class="pv-acciones">
    <button type="button" id="iniciarCapturaRecibo" class="pv-btn principal"><i class="fas fa-folder-open"></i> <span id="textoIniciarRecibo">Cargar recibo</span></button>
    <button type="button" id="iniciarCapturaReciboLoading" class="pv-btn principal" style="display: none;" disabled><i class="fas fa-spinner fa-spin"></i> Cargando…</button>
    <button type="button" id="pagarTodoRecibo" class="pv-btn" style="display: none;"><i class="fas fa-check-double"></i> Pagar todo</button>
    <button type="button" id="cancelarCapturaRecibo" class="pv-btn peligro" style="display: none;"><i class="fas fa-times"></i> <span id="textoCancelarRecibo">Cancelar recibo</span></button>
    <span class="pv-sello ojo" id="editandoRecibo" style="display: none;"></span>

    <span class="vc-atajos final" title="Atajos de teclado"><kbd>Enter</kbd> siguiente · al completar el pago, <kbd>Enter</kbd> graba</span>

    <button type="button" id="movimientoContableRecibo" class="pv-btn" disabled><i class="fas fa-calculator"></i> Movimiento contable</button>
    <button type="button" id="crearCapturaRecibo" class="pv-btn vc-grabar" disabled><i class="fas fa-lock"></i> <span>Grabar recibo</span></button>
</div>

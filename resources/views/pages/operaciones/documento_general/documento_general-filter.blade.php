<form id="documentoFilterForm" class="pv-form needs-validation" novalidate onsubmit="return false;">
    <!-- COMPROBANTE -->
    <div class="pv-campo dg-comprobante">
        <label for="id_comprobante">Comprobante <span class="vc-req">*</span></label>
        <select name="id_comprobante" id="id_comprobante" class="form-control" required></select>
        <div class="invalid-feedback">El comprobante es requerido</div>
    </div>

    <!-- FECHA -->
    <div class="pv-campo corto">
        <label for="fecha_manual_documento">Fecha <span class="vc-req">*</span></label>
        <input name="fecha_manual_documento" id="fecha_manual_documento" class="form-control" type="datetime-local" required>
        <div class="invalid-feedback">La fecha es requerida</div>
    </div>

    <!-- CONSECUTIVO: uno ya usado abre ese documento para editarlo -->
    <div class="pv-campo corto">
        <label for="consecutivo">Consecutivo <span class="vc-req">*</span></label>
        <input type="text" class="form-control" name="consecutivo" id="consecutivo" autocomplete="off" @can('documentogeneral update') title="Escribe uno ya usado para abrir y editar ese documento" @endcan required>
        <div class="invalid-feedback">El consecutivo es requerido</div>
    </div>
</form>

<div class="pv-acciones">
    <button type="button" id="iniciarCapturaDocumentos" class="pv-btn principal"><i class="fas fa-folder-open"></i> Iniciar captura</button>
    <button type="button" id="iniciarCapturaDocumentosLoading" class="pv-btn principal" style="display: none;" disabled><i class="fas fa-spinner fa-spin"></i> <span>Cargando…</span></button>
    <button type="button" id="agregarDocumentos" class="pv-btn" style="display: none;"><i class="fas fa-plus"></i> Agregar línea</button>
    <button type="button" id="cancelarCapturaDocumentos" class="pv-btn peligro" style="display: none;"><i class="fas fa-times"></i> Cancelar</button>

    <span class="vc-atajos final" title="Atajos de teclado">
        <kbd>Enter</kbd> siguiente · <kbd>0</kbd> del teclado numérico + <kbd>Enter</kbd> en el buscador de cuenta: grabar
    </span>

    <button type="button" id="crearCapturaDocumentos" class="pv-btn vc-grabar" style="display: none;"><i class="fas fa-save"></i> <span>Grabar documento</span></button>
</div>

<!-- RESUMEN DEL COMPROBANTE EN EL AÑO: vista previa del informe, se actualiza al cambiar comprobante o año y al grabar -->
<div class="dg-resumen" id="dg-resumen" hidden aria-live="polite">
    <table>
        <thead>
            <tr>
                <th>Comprobante <span id="dg-resumen-mes"></span></th>
                <th class="der">Documentos</th>
                <th class="der">Movimientos</th>
                <th class="der">Débito</th>
                <th class="der">Crédito</th>
                <th class="der">Diferencia</th>
                <th>Novedades</th>
            </tr>
        </thead>
        <tbody><tr id="dg-resumen-fila"></tr></tbody>
    </table>
</div>

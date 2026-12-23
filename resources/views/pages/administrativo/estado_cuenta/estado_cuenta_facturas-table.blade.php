<div class="ec-cxc-barra">
    <div class="ec-filtros">
        <label class="ec-campo">
            <span>Desde</span>
            <input type="date" name="fecha_desde_estado_cuenta_facturas" id="fecha_desde_estado_cuenta_facturas">
        </label>
        <label class="ec-campo">
            <span>Hasta</span>
            <input type="date" name="fecha_hasta_estado_cuenta_facturas" id="fecha_hasta_estado_cuenta_facturas">
        </label>
    </div>
    <div class="ec-cxc-resumen" id="ec_cxc_resumen" aria-live="polite"></div>
</div>

{{-- Una tarjeta por mes; la arma estadocuenta-controller.js (cargarCuentasCobro) --}}
<div class="ec-cxc-lista" id="ec_cxc_lista" aria-busy="false"></div>

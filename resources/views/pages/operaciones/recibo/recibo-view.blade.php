<link href="/assets/css/sistema/panel.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />
@include('pages.operaciones.partials.captura-estilos')

<style>
    /* Recibos: usa el acomodo .vc de las capturas de venta y compra, con su propia grilla */
    .rc .rc-num { text-align: right; font-variant-numeric: tabular-nums; }
    .rc .pv-campo .rc-total { font-size: 15px; font-weight: 700; }
    .rc .rc-grilla { width: 100%; min-width: 960px; margin: 0; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
    .rc .rc-grilla > thead > tr > th { position: sticky; top: 0; z-index: 3; padding: 8px 10px !important; border: 0 !important; border-bottom: 1px solid var(--pv-linea) !important; background: var(--pv-suave) !important; color: var(--pv-gris) !important; font-size: 12px !important; font-weight: 600; text-align: left; text-transform: none; letter-spacing: 0; opacity: 1 !important; white-space: nowrap; }
    .rc .rc-grilla > * > tr > .der { text-align: right !important; font-variant-numeric: tabular-nums; }
    .rc .rc-grilla > thead > tr > th.rc-valor { padding-right: 19px !important; }
    .rc .rc-grilla > thead > tr > th.rc-concepto { padding-left: 19px !important; }
    .rc .rc-factura { width: 124px; }
    .rc .rc-fecha { width: 92px; }
    .rc .rc-mora { width: 98px; }
    .rc .rc-saldo { width: 122px; }
    .rc .rc-valor { width: 142px; }
    .rc .rc-concepto { width: 184px; }
    .rc .rc-grilla > tbody > tr > td { padding: 5px 10px !important; border: 0 !important; border-bottom: 1px solid var(--pv-linea) !important; background: #fff; font-size: 13px; vertical-align: middle; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rc .rc-grilla > tbody > tr:hover > td { background: #f8fafc; }
    .rc .rc-grilla > tbody > tr.con-valor > td { background: var(--pv-ok-f); }
    .rc .rc-grilla > tbody > tr.anticipo > td { background: #f0f9f8; }
    .rc .rc-grilla > tbody > tr.anticipo.con-valor > td { background: #d9f2ee; }
    .rc .rc-grilla > tbody > tr:focus-within > td { background: var(--pv-azul-f); }
    .rc .rc-grilla td:first-child { font-weight: 600; }
    .rc .rc-grilla .form-control { width: 100%; height: 30px; padding: 4px 8px; border: 1px solid var(--pv-linea-2); border-radius: 7px; background: #fff; font-size: 13px; color: var(--pv-tinta); }
    .rc .rc-grilla .form-control:focus { border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed829; }
    .rc .rc-grilla .form-control:disabled { background: var(--pv-suave); color: var(--pv-gris); }
    .rc .rc-grilla .v-valor { font-weight: 600; }
    .rc .rc-grilla:has(tbody tr) + .vc-vacio { display: none; }
    .rc .rc-anticipo-nombre { color: #0b8f80; font-weight: 600; }
    .rc .pv-avisos { margin: 0 0 8px; }
    /* Lado derecho: dos tarjetas aparte, el resumen de lo que se recibe y las formas de pago */
    /* overflow: las franjas del pie (Recibe y el estado del pago) siguen las esquinas redondeadas de la tarjeta */
    .rc .rc-resumen, .rc .rc-pagos { overflow: hidden; }
    .rc .rc-caja-titulo { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin: 0; padding: 13px 16px 7px; font-size: 14px; font-weight: 700; color: var(--pv-tinta); }
    .rc .rc-caja-titulo small { font-size: 12px; font-weight: 500; color: var(--pv-gris); }
    .rc .rc-resumen .vc-totales { padding: 0 16px 10px; }
    .rc .rc-recibe { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding: 12px 16px; border-top: 1px solid #d6e2ff; background: var(--pv-azul-f); }
    .rc .rc-recibe span { font-size: 12px; font-weight: 700; color: var(--pv-azul); text-transform: uppercase; letter-spacing: .04em; }
    .rc .rc-recibe strong { font-size: 26px; font-weight: 800; line-height: 1.1; color: var(--pv-tinta); font-variant-numeric: tabular-nums; }
    .rc .rc-pagos-lista { display: flex; flex-direction: column; gap: 6px; padding: 2px 16px 12px; }
    .rc .rc-pago { display: grid; grid-template-columns: minmax(0, 1fr) 140px; align-items: center; gap: 10px; }
    .rc .rc-pago label { margin: 0; font-size: 13px; font-weight: 500; color: var(--pv-tinta); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .rc .rc-pago.cruce label { color: #0b8f80; font-weight: 600; }
    .rc .rc-pago .form-control { height: 32px; padding: 4px 8px; border: 1px solid var(--pv-linea-2); border-radius: 8px; background: #fff; font-size: 14px; font-weight: 600; }
    .rc .rc-pago .form-control:focus { border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed829; }
    .rc .rc-pago .form-control:disabled { background: var(--pv-suave); color: #98a2b3; }
    .rc .rc-sin-pagos { display: flex; gap: 8px; padding: 10px 12px; border: 1px solid #fedf89; border-radius: 10px; background: var(--pv-ojo-f); color: var(--pv-ojo); font-size: 12.5px; font-weight: 500; line-height: 1.4; }
    .rc .rc-sin-pagos i { margin-top: 2px; }
    .rc .rc-sin-pagos b { font-weight: 700; }
    /* Estado del pago al pie: gris sin valor, rojo si falta, ámbar si sobra, verde completo */
    .rc .rc-falta { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 16px; border-top: 1px solid var(--pv-linea); background: var(--pv-suave); color: var(--pv-gris); font-size: 13px; font-weight: 600; }
    .rc .rc-falta h6 { margin: 0; font-size: 16px; font-weight: 800; color: inherit; font-variant-numeric: tabular-nums; }
    .rc .rc-falta[data-estado="falta"] { border-top-color: #fecdca; background: var(--pv-mal-f); color: var(--pv-mal); }
    .rc .rc-falta[data-estado="sobra"] { border-top-color: #fedf89; background: var(--pv-ojo-f); color: var(--pv-ojo); }
    .rc .rc-falta[data-estado="listo"] { border-top-color: #abefc6; background: var(--pv-ok-f); color: var(--pv-ok); }
    .rc .rc-falta[data-estado="listo"] h6, .rc .rc-falta[data-estado="vacio"] h6 { display: none; }
    .rc .rc-falta i { margin-right: 4px; }
    .rc button.vc-anticipos { width: 100%; padding: 0; border: 0; background: none; cursor: pointer; }
    .rc button.vc-anticipos:hover span { text-decoration: underline; }
    #reciboMovimientoTable tr.total > td { background: var(--pv-suave) !important; font-weight: 700; }
    #reciboMovimientoTable tr.total.mal > td { background: var(--pv-mal-f) !important; color: var(--pv-mal) !important; }
</style>

<div class="recibo-captura-view container-fluid py-2">
    <div class="pv vc rc" id="capturaRecibo">
        <div class="pv-caja">
            @include('pages.operaciones.recibo.recibo-filter')
        </div>

        <div class="pv-avisos lista" id="avisosRecibo" aria-live="polite"></div>

        <div class="vc-cuerpo">
            <div class="pv-caja">
                <h3 class="vc-titulo">Facturas por cobrar <small id="resumenRecibo"></small></h3>
                <div class="vc-tabla">
                    @include('pages.operaciones.recibo.recibo-table')
                    <div class="vc-vacio" id="vacioRecibo"></div>
                </div>
            </div>

            <aside class="vc-lado">
                <!-- RESUMEN: lo que debe y lo que se recibe -->
                <div class="pv-caja rc-resumen">
                    <h3 class="rc-caja-titulo">Resumen <small>del recibo</small></h3>
                    <div class="vc-totales">
                        <button type="button" class="vc-fila vc-anticipos" id="verAnticiposRecibo" style="display: none;">
                            <span><i class="fas fa-eye"></i> Anticipos disponibles</span>
                            <b id="recibo_anticipo_disp">0.00</b>
                        </button>
                        <div class="vc-fila"><span>Debe</span><b id="recibo_saldo">0.00</b></div>
                        <div class="vc-fila"><span>Abona a facturas</span><b id="recibo_abono">0.00</b></div>
                        <div class="vc-fila" id="recibo_anticipo_view" style="display: none;"><span>Queda como anticipo</span><b id="recibo_anticipo">0.00</b></div>
                        <div class="vc-fila"><span>Queda debiendo</span><b id="recibo_total">0.00</b></div>
                    </div>
                    <div class="rc-recibe"><span>Recibe</span><strong id="recibo_recibido">0.00</strong></div>
                </div>

                <!-- FORMAS DE PAGO: con qué entra lo recibido -->
                <div class="pv-caja rc-pagos">
                    <h3 class="rc-caja-titulo">Formas de pago <small>con qué paga</small></h3>
                    <div id="reciboFormaPago" class="rc-pagos-lista"></div>
                    <div class="rc-falta" id="rc-falta" data-estado="vacio" aria-live="polite"><span id="total_faltante_recibo_text">Escribe cuánto recibes</span><h6 id="total_faltante_recibo">0.00</h6></div>
                </div>
            </aside>
        </div>
    </div>

    @include('pages.operaciones.recibo.recibo-anticipos')
    @include('pages.operaciones.recibo.recibo-movimiento')

    <script>
        // En Máximo la fecha del recibo siempre se ha podido elegir; editar recibos ya grabados pide su permiso
        var reciboFecha = true;
        var reciboUpdate = @json(auth()->user()->can("recibo update"));
        var comprobantesRecibos = @json($comprobantes);
        var tokenDbPortafolio = @json($tokenDb);
    </script>
</div>

<link href="/assets/css/sistema/panel.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />
@include('pages.operaciones.partials.captura-estilos')
<style>
    /* Captura de documentos generales: lo propio; el resto viene de captura-estilos y panel.css */
    .dg .dg-comprobante { flex: 2 1 320px; }
    .dg .dg-cifras { margin: 0; border-top: 1px solid var(--pv-linea); }
    .dg .dg-cifras dd { display: flex; align-items: center; gap: 8px; min-height: 28px; flex-wrap: wrap; }
    .dg .dg-cifras .pv-sello { font-size: 12.5px; padding: 3px 10px; }
    .dg .vc-grabar:not(.listo):not(:disabled) { border-color: var(--pv-ojo); color: var(--pv-ojo); }

    .dg .vc-tabla { max-height: max(300px, calc(100vh - 400px)); scroll-padding: 40px 16px 0 340px; border-radius: 0; }
    .dg .dg-lineas { overflow: hidden; }
    .dg .dg-grilla { min-width: 1200px; }
    .dg .c-linea { width: 62px; }
    .dg .c-cuenta { width: 19%; }
    .dg .c-nit { width: 18%; }
    .dg .c-cecos { width: 10%; }
    .dg .c-factura { width: 150px; }
    .dg .c-monto { width: 124px; }
    .dg .dg-fija-2 { left: 62px; }
    .dg .dg-grilla > tbody > tr > td { padding: 4px 4px !important; }
    .dg .dg-linea { display: flex; align-items: center; justify-content: space-between; gap: 2px; padding-left: 6px; color: var(--pv-gris); font-size: 12px; font-weight: 600; font-variant-numeric: tabular-nums; }
    .dg .dg-linea .pv-btn { width: 28px; min-height: 28px; padding: 0; border-color: transparent; background: transparent; }
    /* El combo se activa al tocarlo: mientras tanto se ve igual que los demás */
    .dg select.dg-combo { appearance: none; padding-right: 26px; text-overflow: ellipsis; background: #fff url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e") no-repeat right 9px center / 11px; cursor: pointer; }
    .dg .select2-container { width: 100% !important; }
    .dg .dg-grilla .select2-selection { padding-right: 28px !important; }
    .dg .dg-grilla .select2-selection__rendered { padding: 0 !important; overflow: hidden; text-overflow: ellipsis; }
    .dg .dg-grilla .form-control:disabled, .dg .dg-grilla .select2-container--disabled .select2-selection { background: var(--pv-suave) !important; border-color: var(--pv-linea) !important; cursor: not-allowed; }
    /* Lo que la cuenta no pide se ve vacío: resalta lo que sí hay que llenar */
    .dg .dg-grilla td.no-pide .form-control, .dg .dg-grilla td.no-pide .select2-selection { background: transparent !important; border-color: transparent !important; }
    .dg .dg-grilla td.falta .form-control, .dg .dg-grilla td.falta .select2-selection { border-color: var(--pv-mal) !important; background-color: var(--pv-mal-f) !important; }
    .dg .dg-factura { position: relative; display: flex; }
    .dg .dg-factura .form-control { min-width: 0; padding-right: 30px; }
    .dg .dg-factura button { position: absolute; right: 2px; top: 2px; width: 28px; height: 28px; padding: 0; border: 0; border-radius: 6px; background: transparent; color: var(--pv-azul); }
    .dg .dg-factura button:hover { background: var(--pv-azul-f); }
    .dg .dg-factura .ok { border-color: #75e0a7; }
    .dg .dg-factura .ojo { border-color: #fec84b; background: var(--pv-ojo-f); }
    .dg .vc-grilla:has(tbody tr) ~ .vc-vacio { display: none; }

    /* Línea activa: debajo de la grilla, sin robar espacio a las líneas */
    .dg .dg-ver { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 14px; min-height: 40px; padding: 7px 14px; border-top: 1px solid var(--pv-linea); background: var(--pv-suave); border-radius: 0 0 10px 10px; font-size: 12.5px; }
    .dg .dg-ver:empty { display: none; }
    .dg .dg-ver b { font-weight: 700; }
    .dg .dg-ver .dg-abrir { padding: 0; border: 0; background: none; color: var(--pv-azul); font-weight: 600; text-align: left; }
    .dg .dg-ver .dg-abrir:hover { text-decoration: underline; text-underline-offset: 3px; }
    .dg .dg-ver .final { margin-left: auto; color: var(--pv-gris); font-variant-numeric: tabular-nums; }
    .dg .pv-avisos { margin-top: 0; }

    /* Resumen del comprobante en el mes (vista previa del informe) */
    .dg .dg-resumen { margin-top: 12px; border: 1px solid var(--pv-linea); border-radius: 10px; overflow-x: auto; }
    .dg .dg-resumen table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .dg .dg-resumen th { padding: 7px 12px 5px; background: var(--pv-suave); color: var(--pv-gris); font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; white-space: nowrap; text-align: left; }
    .dg .dg-resumen th span { text-transform: none; letter-spacing: 0; font-weight: 500; }
    .dg .dg-resumen td { padding: 8px 12px; border-top: 1px solid var(--pv-linea); color: var(--pv-tinta); white-space: nowrap; vertical-align: middle; }
    .dg .dg-resumen td:first-child { font-weight: 700; white-space: normal; min-width: 200px; }
    .dg .dg-resumen .der { text-align: right; font-variant-numeric: tabular-nums; }
    .dg .dg-resumen td.mal { color: var(--pv-mal); font-weight: 700; }
    .dg .dg-resumen .dg-novedades { display: flex; flex-wrap: wrap; gap: 4px; white-space: normal; }
    .dg .dg-resumen .pv-sello { font-size: 11.5px; padding: 2px 8px; }
    .dg .dg-resumen .dg-ver-informe { padding: 0; border: 0; background: none; color: var(--pv-azul); font-weight: 600; white-space: nowrap; }
    .dg .dg-resumen .dg-ver-informe:hover { text-decoration: underline; text-underline-offset: 3px; }
    .dg .dg-resumen.cargando td { opacity: .55; }

    .select2-dropdown.dg-lista { min-width: min(420px, 90vw); }
    .dg-modal { border: 0; border-radius: 14px; overflow: hidden; }
    .dg-modal-cabeza { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px 18px; border-bottom: 1px solid var(--pv-linea); }
    .dg-modal-cabeza h5 { margin: 0; font-size: 15px; font-weight: 700; color: var(--pv-tinta); }
    .dg-modal-cabeza small { color: var(--pv-gris); font-size: 12.5px; }
    .dg-modal-pie { padding: 9px 18px; border-top: 1px solid var(--pv-linea); background: var(--pv-suave); color: var(--pv-gris); font-size: 12px; }
    .dg-modal-pie kbd { padding: 1px 5px; border: 1px solid var(--pv-linea-2); border-radius: 4px; background: #fff; color: var(--pv-tinta); font-size: 11px; }
    /* Facturas pendientes */
    /* Encabezado del nit: azul, con avatar, datos de contacto y sus condiciones (plazo y cupo) */
    .dg-fx-nit { position: relative; display: flex; align-items: center; gap: 14px; padding: 18px 18px 16px 20px; color: #fff; background: radial-gradient(120% 140% at 100% 0%, rgba(12, 224, 255, .28), transparent 55%), linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 55%, #2563eb 100%); overflow: hidden; }
    .dg-fx-nit::after { content: ""; position: absolute; right: -40px; bottom: -70px; width: 220px; height: 220px; border-radius: 50%; border: 28px solid rgba(255, 255, 255, .05); pointer-events: none; }
    .dg-fx-avatar { flex: none; position: relative; z-index: 1; }
    .dg-fx-avatar .pv-avatar { --pv-av: 54px; box-shadow: 0 0 0 3px rgba(255, 255, 255, .9), 0 6px 16px rgba(10, 20, 60, .35); }
    .dg-fx-quien { flex: 1; min-width: 0; position: relative; z-index: 1; }
    .dg-fx-quien h5 { margin: 0 0 6px; font-size: 17px; font-weight: 700; color: #fff; letter-spacing: .01em; overflow-wrap: anywhere; }
    .dg-fx-datos { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 12px; }
    .dg-fx-datos > span { display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; border-radius: 999px; background: rgba(255, 255, 255, .13); color: rgba(255, 255, 255, .95); }
    .dg-fx-datos i { font-size: 10.5px; opacity: .85; }
    .dg-fx-datos .pv-sello.mal { background: #fee4e2; color: #b42318; }
    .dg-fx-condiciones { flex: none; display: flex; gap: 8px; position: relative; z-index: 1; }
    .dg-fx-condiciones:empty { display: none; }
    .dg-fx-cond { min-width: 112px; padding: 7px 12px; border: 1px solid rgba(255, 255, 255, .22); border-radius: 10px; background: rgba(255, 255, 255, .1); backdrop-filter: blur(4px); }
    .dg-fx-cond small { display: block; color: rgba(255, 255, 255, .75); font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
    .dg-fx-cond b { display: block; font-size: 15px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .dg-fx-cond span { display: block; color: rgba(255, 255, 255, .8); font-size: 11px; white-space: nowrap; }
    .dg-fx-cond.mal { border-color: rgba(254, 205, 202, .7); background: rgba(240, 68, 56, .28); }
    .dg-fx-nit > .pv-btn.icono { position: relative; z-index: 1; align-self: flex-start; border-color: rgba(255, 255, 255, .25); background: rgba(255, 255, 255, .1); color: #fff; }
    .dg-fx-nit > .pv-btn.icono:hover { background: rgba(255, 255, 255, .22); }
    @media (max-width: 767px) { .dg-fx-nit { flex-wrap: wrap; } .dg-fx-condiciones { order: 3; width: 100%; } .dg-fx-cond { flex: 1; } }
    .dg-fx-cifras { border-block: 1px solid var(--pv-linea); }
    .dg-fx-cifras dd.mal { color: var(--pv-mal); }
    .dg-fx-cifras dd.ok { color: var(--pv-ok); }
    .dg-fx-contexto { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; padding: 9px 18px; color: var(--pv-gris); font-size: 12.5px; }
    .dg-fx-contexto b { color: var(--pv-tinta); }
    .dg-extracto { max-height: min(52vh, 440px); overflow: auto; border-top: 1px solid var(--pv-linea); }
    .dg-extracto table { width: 100%; }
    .dg-extracto thead th { position: sticky; top: 0; z-index: 1; }
    .dg-extracto td, .dg-extracto th { white-space: nowrap !important; }
    .dg-extracto .der { text-align: right; font-variant-numeric: tabular-nums; }
    .dg-extracto .dg-fx-marca { width: 1%; padding-right: 0 !important; }
    .dg-extracto input[type=checkbox] { width: 16px; height: 16px; margin: 0; vertical-align: middle; accent-color: var(--pv-azul); cursor: pointer; }
    .dg-extracto input[type=checkbox]:disabled { cursor: not-allowed; }
    .pv .dg-extracto tr.grupo > td { padding: 8px 14px 6px !important; background: var(--pv-suave) !important; color: var(--pv-gris); font-size: 12px; font-weight: 600; }
    .pv .dg-extracto tr.grupo > td b { color: var(--pv-tinta); }
    .pv .dg-extracto tr.fx { cursor: pointer; }
    .pv .dg-extracto tr.fx.marcada > td { background: var(--pv-azul-f) !important; }
    .pv .dg-extracto tr.fx:focus { outline: 0; }
    .pv .dg-extracto tr.fx:focus > td { box-shadow: inset 0 2px 0 var(--pv-azul), inset 0 -2px 0 var(--pv-azul) !important; }
    .pv .dg-extracto tr.fx.bloqueada { cursor: default; }
    .pv .dg-extracto tr.fx.bloqueada > td { color: #98a2b3; }
    .pv .dg-extracto tr.fx.bloqueada > td:last-child { color: var(--pv-gris); }
    .dg-extracto .dg-fx-nota { display: block; color: var(--pv-gris); font-size: 11.5px; font-weight: 500; }
    .dg-extracto .dg-fx-motivo { display: inline-flex; align-items: center; gap: 6px; max-width: 340px; white-space: normal; font-size: 12px; line-height: 1.3; }
    .dg-extracto .dg-fx-motivo i { flex: none; color: var(--pv-ojo); }
    .dg-fx-pie { display: flex; align-items: center; justify-content: flex-end; gap: 8px; padding: 10px 18px; }
    .dg-fx-pie .vc-atajos { margin-right: auto; }
    .dg-adjuntos { padding: 16px 18px 6px; max-height: 70vh; overflow: auto; }

    @media (max-width: 991px) {
        .dg .vc-tabla { max-height: 60vh; }
        .dg .vc-fija { position: static; }
    }
</style>

<div class="container-fluid py-2">
    <div class="pv vc dg">
        <div class="pv-caja">
            @include('pages.operaciones.documento_general.documento_general-filter')
        </div>

        <div class="pv-caja dg-lineas">
            <div id="card-documento-general" class="vc-tabla">
                @include('pages.operaciones.documento_general.documento_general-table')
                <div class="vc-vacio"><i class="fas fa-book"></i>Elige el comprobante e inicia la captura.@can('documentogeneral update') Si el consecutivo ya existe, se abre ese documento para editarlo.@endcan</div>
            </div>
            <!-- TOTALES: al pie de las líneas, se recalculan mientras se escribe -->
            <dl class="pv-cifras cuatro dg-cifras" id="dg-cifras">
                <div><dt>Débito</dt><dd id="general_debito">0,00</dd></div>
                <div><dt>Crédito</dt><dd id="general_credito">0,00</dd></div>
                <div>
                    <dt>Diferencia</dt>
                    <dd><span id="general_diferencia">0,00</span>
                        <button type="button" id="dg-cuadrar" class="pv-btn chico" style="display: none;"><i class="fas fa-balance-scale"></i> <span></span></button>
                    </dd>
                </div>
                <div><dt>Documento</dt><dd id="dg-estado"><span class="pv-sello">Sin iniciar</span></dd></div>
            </dl>
            <div class="dg-ver" id="dg-ver" aria-live="polite"></div>
        </div>

        <!-- REVISIÓN EN VIVO -->
        <div class="pv-avisos lista" id="dg-avisos" aria-live="polite"></div>
    </div>

    @include('pages.operaciones.documento_general.documento_general-extracto')

    <script>
        var configDocumentoGeneral = {
            cecos: @json($cecos),
            descuadrados: @json((bool) $capturarDocumentosDescuadrados),
            cierre: @json($fechaCierre),
            editar: @json(auth()->user()->can('documentogeneral update')),
        };
    </script>
</div>

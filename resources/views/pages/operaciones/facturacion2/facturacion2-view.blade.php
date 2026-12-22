<link href="/assets/css/sistema/panel.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />
{{-- Facturación 2.0: vista previa del periodo con el diseño .pv. Todo lo propio va bajo .f2 --}}
<style>
    .f2 { padding: 10px 4px; }
    .f2 .f2-cabeza { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; padding: 12px 14px; }
    .f2 .f2-cabeza h1 { margin: 0; font-size: 18px; font-weight: 700; color: var(--pv-tinta); }
    .f2 .f2-cabeza p { flex: 1 1 100%; margin: 0; font-size: 13px; color: var(--pv-gris); }
    .f2 .f2-cabeza .final { display: flex; gap: 6px; margin-left: auto; }
    .f2 .f2-periodo { font-size: 13px; font-weight: 600; color: var(--pv-gris); }
    .f2 .f2-periodo b { color: var(--pv-tinta); text-transform: capitalize; }

    .f2 .pv-cifras dd small { display: block; font-size: 12px; font-weight: 500; color: var(--pv-gris); }

    .f2 .f2-reglas { padding: 0; }
    .f2 .f2-reglas summary { display: flex; align-items: center; gap: 8px; padding: 9px 14px; font-size: 13px; font-weight: 600; color: var(--pv-gris); cursor: pointer; list-style: none; }
    .f2 .f2-reglas summary::-webkit-details-marker { display: none; }
    .f2 .f2-reglas summary::after { content: "\f078"; margin-left: auto; font: 900 10px "Font Awesome 6 Free"; transition: transform .15s; }
    .f2 .f2-reglas[open] summary::after { transform: rotate(180deg); }
    .f2 .f2-reglas ul { margin: 0; padding: 0 14px 12px 32px; font-size: 12.5px; color: #344054; }
    .f2 .f2-reglas li + li { margin-top: 4px; }

    .f2 .f2-buscar { position: relative; flex: 1 1 260px; margin: 0; }
    .f2 .f2-buscar i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #98a2b3; font-size: 13px; }
    .f2 .f2-buscar input { width: 100%; height: 34px; padding: 5px 10px 5px 32px; border: 1px solid var(--pv-linea-2); border-radius: 7px; font-size: 13px; }
    .f2 .f2-buscar input:focus { outline: 0; border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed829; }

    .f2 .pv-tabla { overflow-x: auto; }
    .f2 .f2-nombre { font-weight: 600; }
    .f2 .f2-sub { display: block; font-size: 12px; color: var(--pv-gris); }
    .f2 .f2-marcas { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 3px; }
    .f2 .f2-marcas .pv-sello { font-size: 11.5px; padding: 0 7px; }
    .f2 .f2-inm { font-weight: 600; white-space: nowrap; }
    .f2 .pv-cero { color: #98a2b3; }
    .f2 .f2-mal { color: var(--pv-mal); font-weight: 600; }
    .f2 .f2-ok { color: var(--pv-ok); }
    .f2 .f2-pronto { white-space: nowrap; }
    .f2 .f2-pronto b { color: var(--pv-ok); }
    .f2 tr.abierta > td { background: var(--pv-suave) !important; }

    /* Detalle de un copropietario */
    .f2 .f2-detalle { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 14px; }
    .f2 .f2-detalle h6 { margin: 0 0 6px; font-size: 12px; font-weight: 700; color: var(--pv-gris); text-transform: uppercase; letter-spacing: .03em; }
    .f2 .f2-lineas { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--pv-linea); border-radius: 8px; overflow: hidden; }
    .f2 .f2-lineas td { padding: 6px 10px; border-bottom: 1px solid var(--pv-linea); font-size: 12.5px; white-space: normal; }
    .f2 .f2-lineas tr:last-child td { border-bottom: 0; }
    .f2 .f2-lineas td.der { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .f2 .f2-lineas tr.grupo td { background: var(--pv-suave); font-size: 11.5px; font-weight: 700; color: var(--pv-gris); }
    .f2 .f2-lineas tr.total td { font-weight: 700; }
    .f2 .f2-cuenta { padding: 10px 12px; background: #fff; border: 1px solid var(--pv-linea); border-radius: 8px; }
    .f2 .f2-cuenta dl { display: grid; grid-template-columns: 1fr auto; gap: 4px 12px; margin: 0; font-size: 12.5px; }
    .f2 .f2-cuenta dt { margin: 0; font-weight: 500; color: var(--pv-gris); }
    .f2 .f2-cuenta dd { margin: 0; text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
    .f2 .f2-cuenta dd.total, .f2 .f2-cuenta dt.total { padding-top: 6px; border-top: 1px solid var(--pv-linea); font-size: 14px; font-weight: 700; color: var(--pv-tinta); }
    .f2 .f2-explica { margin: 8px 0 0; padding: 8px 10px; border-radius: 8px; background: var(--pv-azul-f); color: #1e3a8a; font-size: 12.5px; }
    .f2 .f2-explica.ojo { background: var(--pv-ojo-f); color: var(--pv-ojo); }
    .f2 .f2-explica.ok { background: var(--pv-ok-f); color: var(--pv-ok); }
    .f2 .f2-avisos-nit { margin: 8px 0 0; padding: 0 0 0 16px; font-size: 12.5px; color: var(--pv-mal); }

    /* Por concepto */
    .f2 .f2-conceptos-cabeza { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; padding: 10px 14px 8px; }
    .f2 .f2-conceptos-cabeza h2 { margin: 0; font-size: 14px; font-weight: 700; color: var(--pv-tinta); }
    .f2 .f2-conceptos-cabeza span { font-size: 12px; color: var(--pv-gris); }
    .f2 .f2-conceptos-cabeza .pv-sello { margin-left: auto; }
    .f2 #f2Conceptos td, .f2 #f2Conceptos th { white-space: nowrap; }
    .f2 #f2Conceptos td.nombre { white-space: normal; font-weight: 600; }
    .f2 #f2Conceptos tr.sub > td { color: var(--pv-gris); font-weight: 500; }
    .f2 #f2Conceptos tr.total > td { background: var(--pv-suave) !important; font-weight: 700; border-top: 1px solid var(--pv-linea-2) !important; }
    .f2 #f2Conceptos .tipo { display: block; font-size: 11.5px; font-weight: 500; color: var(--pv-gris); }
    .f2 #f2Conceptos .dif-mal { color: var(--pv-mal); font-weight: 700; }
    .f2 #f2Conceptos .dif-ok { color: var(--pv-ok); }
    .f2 .f2-cruces { display: flex; flex-wrap: wrap; gap: 4px 18px; padding: 8px 14px; border-top: 1px solid var(--pv-linea); font-size: 12.5px; color: var(--pv-gris); }
    .f2 .f2-cruces b { color: var(--pv-tinta); font-variant-numeric: tabular-nums; }

    /* Lista: encabezado fijo dentro de su propio scroll */
    .f2 .f2-lista { max-height: calc(100vh - 230px); min-height: 260px; overflow: auto; }
    .f2 #f2Tabla { border-collapse: separate !important; border-spacing: 0; }
    .f2 #f2Tabla > thead > tr > th { position: sticky; top: 0; z-index: 3; box-shadow: 0 1px 0 var(--pv-linea); }
    .f2 .f2-reglas ul { padding: 12px 14px 12px 32px; }
    .f2 .pv-pestanas .nav-link { padding: 8px 12px; font-size: 13px; }
    .f2 .f2-cuenta-pestana { min-width: 18px; padding: 0 6px; border-radius: 999px; background: #f2f4f7; color: var(--pv-gris); font-size: 11px; font-weight: 700; line-height: 18px; text-align: center; }
    .f2 .f2-cuenta-pestana:empty { display: none; }
    .f2 .f2-cuenta-pestana.mal { background: var(--pv-mal-f); color: var(--pv-mal); }
    .f2 .f2-cabeza { padding: 8px 14px; }
    .f2 .f2-cabeza h1 { font-size: 16px; }
    .f2 .pv-cifras dd { font-size: 15px; }
    /* Tabla por concepto compacta: tipo en la misma línea */
    .f2 .f2-compacta > tbody > tr > td { padding: 4px 14px !important; font-size: 12.5px; }
    .f2 .f2-compacta > thead > tr > th { padding: 5px 14px !important; }
    .f2 #f2Conceptos .tipo { display: inline; margin-left: 6px; font-size: 11px; }
    .f2 .f2-conceptos-cabeza { padding: 8px 14px; }
    .f2 .f2-conceptos-cabeza .pv-sello { margin-left: 0; }
    .f2 .f2-cruces { padding: 6px 14px; font-size: 12px; }
    .f2 .f2-lista { max-height: calc(100vh - 300px); }
    .f2 .pv-btn[hidden] { display: none; }

    /* Progreso de generar y causar */
    .f2 .f2-progreso { padding: 10px 14px; }
    .f2 .f2-progreso-texto { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--pv-tinta); }
    .f2 .f2-progreso-texto b { margin-left: auto; font-variant-numeric: tabular-nums; color: var(--pv-gris); }
    .f2 .f2-barra { height: 6px; margin-top: 8px; border-radius: 99px; background: #eef0f3; overflow: hidden; }
    .f2 .f2-barra b { display: block; width: 0; height: 100%; border-radius: 99px; background: var(--pv-azul); transition: width .3s; }
    .f2 .f2-progreso.error .f2-barra b { background: var(--pv-mal); }
    .f2 .f2-progreso.listo .f2-barra b { background: var(--pv-ok); }

    .f2 .pv-pie { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 7px 14px; }
    .f2 .pv-pie .dataTables_info { padding: 0 !important; font-size: 12px; color: var(--pv-gris); }
    .f2 .pv-pie .pagination { margin: 0 !important; flex-wrap: wrap; }
    .f2 .pv-pie .page-link { min-width: 28px; height: 28px; margin: 0 2px; padding: 0 8px; display: flex; align-items: center; justify-content: center; border: 1px solid transparent; border-radius: 8px !important; background: none; color: #344054; font-size: 12px; font-weight: 600; }
    .f2 .pv-pie .page-item.active .page-link { background: var(--pv-azul-f); border-color: var(--pv-azul-f); color: var(--pv-azul); box-shadow: none; }
    .f2 .dataTables_processing { top: 60px !important; border: 1px solid var(--pv-linea); border-radius: 8px; box-shadow: 0 4px 14px #1018281a; }

    @media (max-width: 991px) {
        .f2 .f2-detalle { grid-template-columns: 1fr; }
        .f2 .pv-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .f2 .pv-cifras > div + div { border-left: 0; }
        .f2 .pv-cifras > div:nth-child(even) { border-left: 1px solid var(--pv-linea); }
        .f2 .pv-cifras > div:nth-child(n + 3) { border-top: 1px solid var(--pv-linea); }
    }
</style>

<div class="container-fluid pv f2" id="facturacion2">

    <header class="pv-caja f2-cabeza">
        <h1>Facturación 2.0</h1>
        <span class="f2-periodo" id="f2Periodo"></span>
        <span class="pv-sello" id="f2Estado"></span>
        <div class="final">
            <button type="button" class="pv-btn chico" id="f2Recalcular"><i class="fas fa-rotate"></i> Recalcular</button>
            @can('facturacion create')
                <button type="button" class="pv-btn chico" id="f2Confirmar" hidden><i class="fas fa-lock"></i> <span>Confirmar periodo</span></button>
                <button type="button" class="pv-btn chico principal" id="f2Generar" disabled><i class="fas fa-file-invoice-dollar"></i> <span>Generar y causar</span></button>
            @endcan
        </div>
    </header>

    <!-- PROGRESO -->
    <div class="pv-caja f2-progreso" id="f2Progreso" hidden aria-live="polite">
        <div class="f2-progreso-texto"><i class="fas fa-spinner fa-spin"></i> <span id="f2ProgresoTexto">Preparando…</span> <b id="f2ProgresoCuenta"></b></div>
        <div class="f2-barra"><b id="f2ProgresoBarra"></b></div>
    </div>
    <!-- CIFRAS -->
    <dl class="pv-caja pv-cifras" id="f2Cifras">
        <div><dt>Copropietarios</dt><dd data-cifra="copropietarios">—</dd></div>
        <div><dt>A facturar este periodo</dt><dd data-cifra="periodo">—</dd></div>
        <div><dt>Saldo anterior</dt><dd data-cifra="saldo_anterior">—</dd></div>
        <div><dt>Anticipos que se cruzan</dt><dd data-cifra="anticipos">—</dd></div>
        <div><dt>Total a pagar</dt><dd data-cifra="a_pagar">—</dd></div>
    </dl>

    <!-- AVISOS -->
    <div class="pv-avisos" id="f2Avisos" aria-live="polite"></div>

    <!-- UNA SOLA TARJETA CON PESTAÑAS -->
    <div class="pv-caja">
        <div class="pv-pestanas" role="tablist" id="f2Pestanas">
            <button type="button" class="nav-link active" role="tab" aria-selected="true" data-pestana="lista"><i class="fas fa-users"></i> Copropietarios <b class="f2-cuenta-pestana" data-conteo="todos"></b></button>
            <button type="button" class="nav-link" role="tab" aria-selected="false" data-pestana="conceptos"><i class="fas fa-layer-group"></i> Por concepto <b class="f2-cuenta-pestana mal" id="f2Diferencias" hidden></b></button>
            <button type="button" class="nav-link" role="tab" aria-selected="false" data-pestana="reglas"><i class="fas fa-circle-info"></i> Cómo calcula</button>
        </div>

        <!-- Copropietarios -->
        <section data-panel="lista">
            <div class="pv-barra">
                <label class="f2-buscar" for="f2Buscar">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" id="f2Buscar" placeholder="Buscar por nombre, documento o inmueble" autocomplete="off">
                </label>
            </div>
            <div class="pv-filtros" id="f2Filtros" role="group" aria-label="Filtro rápido">
                <button type="button" data-filtro="" aria-pressed="true">Todos <b data-conteo="todos"></b></button>
                <button type="button" data-filtro="morosos" aria-pressed="false">Morosos <b data-conteo="morosos"></b></button>
                <button type="button" data-filtro="pronto_pago" aria-pressed="false">Con pronto pago <b data-conteo="pronto_pago"></b></button>
                <button type="button" data-filtro="con_intereses" aria-pressed="false">Con intereses <b data-conteo="con_intereses"></b></button>
                <button type="button" data-filtro="con_anticipos" aria-pressed="false">Con anticipos <b data-conteo="con_anticipos"></b></button>
                <button type="button" data-filtro="saldo_a_favor" aria-pressed="false">Saldo a favor <b data-conteo="saldo_a_favor"></b></button>
                <button type="button" data-filtro="con_avisos" aria-pressed="false">Con avisos <b data-conteo="con_avisos"></b></button>
                <button type="button" data-filtro="sin_contacto" aria-pressed="false">Sin correo ni celular <b data-conteo="sin_contacto"></b></button>
            </div>
            <div class="pv-tabla f2-lista">
                <table id="f2Tabla" class="pv-datos" width="100%">
                    <thead>
                        <tr>
                            <th>Copropietario</th>
                            <th>Inmuebles</th>
                            <th class="der">Saldo anterior</th>
                            <th class="der">Este periodo</th>
                            <th class="der">Anticipos</th>
                            <th class="der">A pagar</th>
                            <th>Pronto pago</th>
                            <th class="acc"><span class="visually-hidden">Detalle</span></th>
                        </tr>
                    </thead>
                </table>
            </div>
        </section>

        <!-- Por concepto -->
        <section data-panel="conceptos" hidden>
            <div class="f2-conceptos-cabeza">
                <span class="pv-sello" id="f2ConceptosEstado"></span>
                <span id="f2ConceptosNota"></span>
            </div>
            <div class="pv-tabla">
                <table id="f2Conceptos" class="pv-datos f2-compacta" width="100%">
                    <thead>
                        <tr>
                            <th>Concepto</th>
                            <th class="der">Ítems</th>
                            <th class="der">Saldo anterior</th>
                            <th class="der">A facturar</th>
                            <th class="der">Ya generado</th>
                            <th class="der">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody><tr><td colspan="6" class="pv-gris">Calculando…</td></tr></tbody>
                </table>
            </div>
            <div class="f2-cruces" id="f2Cruces"></div>
        </section>

        <!-- Cómo calcula -->
        <section data-panel="reglas" class="f2-reglas" hidden>
            <ul>
                <li><b>Moroso</b> es quien debía saldo de meses anteriores al causar (descontando sus anticipos). Queda fijo para todo el mes.</li>
                <li><b>Pronto pago:</b> al día, si paga dentro de los días del concepto. Moroso, solo si el concepto tiene «Pronto pago morosos» y paga toda la deuda a tiempo. El descuento cuenta para cubrirla: debe $1.000 con 10 % → paga $900 y queda en cero.</li>
                <li><b>Pago parcial</b> (opción del entorno): si paga una parte a tiempo, gana la parte proporcional del descuento.</li>
                <li>El descuento se registra <b>cuando paga</b>. En la causación solo se aplica si sus anticipos ya cubren el mes.</li>
                <li><b>Intereses:</b> cada mes, sobre el saldo vencido al cierre del mes anterior, revisando cada documento contra los días de gracia del concepto. Una línea por cuenta, con el mismo redondeo en la línea y en el total.</li>
            </ul>
        </section>
    </div>
</div>

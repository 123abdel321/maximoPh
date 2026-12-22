{{-- Informe de facturaciones: mismo diseño de PortafolioERP (.pv), solo para este módulo (todo va bajo .fc) --}}
<style>
    .fc {
        --fc-tinta: #101828; --fc-gris: #5d6b82; --fc-linea: #e4e7ec; --fc-linea-2: #d0d5dd; --fc-suave: #f9fafb;
        --fc-azul: #1d4ed8; --fc-azul-2: #1e40af; --fc-azul-f: #eef3ff;
        --fc-ok: #067647; --fc-ok-f: #ecfdf3; --fc-mal: #b42318; --fc-mal-f: #fef3f2; --fc-ojo: #93370d; --fc-ojo-f: #fffaeb;
        --fc-wa: #128c4a;
        position: relative; padding: 10px 4px; color: var(--fc-tinta); font-size: 13px; line-height: 1.35;
    }
    .fc .fc-caja { background: #fff; border: 1px solid var(--fc-linea); border-radius: 10px; margin-bottom: 8px; }
    .fc .fc-gris { color: var(--fc-gris); }

    /* Encabezado */
    /* En tarjeta: sobre la imagen de fondo del sistema el texto suelto no se lee */
    .fc .fc-cabeza { display: flex; flex-wrap: wrap; align-items: center; gap: 2px 12px; margin: 0 0 8px; padding: 10px 14px; background: #fff; border: 1px solid var(--fc-linea); border-radius: 10px; }
    .fc .fc-cabeza h1 { margin: 0; font-size: 18px; font-weight: 700; color: var(--fc-tinta); }
    .fc .fc-cabeza p { flex: 1 1 100%; margin: 0; font-size: 13px; color: var(--fc-gris); }

    /* Botones */
    .fc .fc-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 34px; margin: 0; padding: 0 12px; border: 1px solid var(--fc-linea-2); border-radius: 7px; background: #fff; color: #344054; font-size: 13px; font-weight: 600; white-space: nowrap; cursor: pointer; text-decoration: none; }
    .fc .fc-btn:hover { background: var(--fc-suave); color: var(--fc-tinta); }
    .fc .fc-btn.principal { background: var(--fc-azul); border-color: var(--fc-azul); color: #fff; }
    .fc .fc-btn.principal:hover { background: var(--fc-azul-2); }
    .fc .fc-btn.chico { min-height: 28px; padding: 0 9px; gap: 6px; font-size: 12px; }
    .fc .fc-btn.icono { width: 30px; min-height: 30px; padding: 0; }
    .fc .fc-btn:disabled { opacity: .55; cursor: not-allowed; }
    .fc .fc-btn .fa-file-pdf { color: var(--fc-mal); }
    .fc .fc-btn .fa-file-circle-check { color: #0e7490; }
    .fc .fc-btn .fa-whatsapp { color: var(--fc-wa); }
    .fc .fc-btn .fa-envelope { color: #475467; }
    .fc button:focus-visible, .fc a:focus-visible { outline: 3px solid #1d4ed859; outline-offset: 1px; }

    /* Consumo de envíos */
    .fc .fc-envios { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)) auto; align-items: stretch; }
    .fc .fc-envios:empty { display: none; }
    .fc .fc-saldo { display: flex; gap: 12px; padding: 10px 14px; min-width: 0; }
    .fc .fc-saldo + .fc-saldo { border-left: 1px solid var(--fc-linea); }
    .fc .fc-saldo > i { flex: none; display: grid; place-items: center; width: 34px; height: 34px; border-radius: 9px; background: var(--fc-azul-f); color: var(--fc-azul); font-size: 16px; }
    .fc .fc-saldo > i.fa-whatsapp { background: #e7f8ee; color: var(--fc-wa); }
    .fc .fc-saldo > div { flex: 1; min-width: 0; }
    .fc .fc-saldo dt { margin: 0; font-size: 12px; font-weight: 600; color: var(--fc-gris); }
    .fc .fc-saldo dd { margin: 0; }
    .fc .fc-saldo .cifra { font-size: 18px; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .fc .fc-saldo .cifra small { font-size: 12px; font-weight: 500; color: var(--fc-gris); }
    .fc .fc-saldo .cifra.mal { color: var(--fc-mal); }
    .fc .fc-saldo .cifra.ojo { color: var(--fc-ojo); }
    .fc .fc-saldo .nota { display: block; font-size: 12px; color: var(--fc-gris); }
    .fc .fc-saldo .aviso { display: block; margin-top: 4px; font-size: 12px; font-weight: 600; color: var(--fc-mal); }
    .fc .fc-barra-uso { height: 5px; margin: 5px 0 3px; border-radius: 99px; background: #eef0f3; overflow: hidden; }
    .fc .fc-barra-uso b { display: block; height: 100%; border-radius: 99px; background: var(--fc-ok); }
    .fc .fc-barra-uso.ojo b { background: #dc6803; }
    .fc .fc-barra-uso.mal b { background: var(--fc-mal); }
    .fc .fc-envios-comprar { display: flex; align-items: center; padding: 10px 14px; border-left: 1px solid var(--fc-linea); }

    /* Filtros */
    .fc .fc-form { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 8px 12px; margin: 0; padding: 10px 14px; }
    .fc .fc-campo { flex: 1 1 200px; min-width: 0; }
    .fc .fc-campo.justo { flex: 0 0 auto; }
    .fc .fc-campo > label, .fc .fc-campo > .titulo { display: block; margin: 0 0 3px !important; font-size: 12px; font-weight: 600; color: var(--fc-gris); }
    .fc .fc-campo .form-control { height: 34px; padding: 5px 10px; border: 1px solid var(--fc-linea-2); border-radius: 7px; font-size: 13px; color: var(--fc-tinta); }
    .fc .fc-campo .select2-container { width: 100% !important; }
    .fc .fc-campo .select2-selection { height: 34px !important; min-height: 34px !important; padding-block: 0 !important; display: flex; align-items: center; border-color: var(--fc-linea-2); border-radius: 7px; font-size: 13px !important; }
    .fc .fc-opcion input { position: absolute; opacity: 0; pointer-events: none; }
    .fc .fc-opcion label { display: inline-flex; align-items: center; gap: 6px; height: 34px; margin: 0 !important; padding: 0 10px; border: 1px solid var(--fc-linea-2); border-radius: 7px; background: #fff; color: var(--fc-gris); font-size: 13px; font-weight: 600; white-space: nowrap; cursor: pointer; }
    .fc .fc-opcion label::before { content: "\f00c"; font: 900 10px "Font Awesome 6 Free"; opacity: .25; }
    .fc .fc-opcion input:checked + label { border-color: var(--fc-azul); background: var(--fc-azul-f); color: var(--fc-azul); }
    .fc .fc-opcion input:checked + label::before { opacity: 1; }
    .fc .fc-opcion input:focus-visible + label { outline: 3px solid #1d4ed859; outline-offset: 1px; }
    .fc .fc-acciones { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; padding: 8px 14px; border-top: 1px solid var(--fc-linea); }
    .fc .fc-acciones .final { margin-left: auto; font-size: 12px; color: var(--fc-gris); }

    /* Cifras */
    .fc .fc-cifras { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); margin: 0 0 8px; }
    .fc .fc-cifras > div { padding: 8px 14px; }
    .fc .fc-cifras > div + div { border-left: 1px solid var(--fc-linea); }
    .fc .fc-cifras dt { margin: 0; font-size: 12px; font-weight: 500; color: var(--fc-gris); }
    .fc .fc-cifras dd { margin: 0; font-size: 16px; font-weight: 700; line-height: 1.25; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .fc .fc-cifras dd.mal { color: var(--fc-mal); }
    .fc .fc-cifras dd.ok { color: var(--fc-ok); }

    /* Avisos */
    .fc .fc-avisos:empty { display: none; }
    .fc .fc-avisos { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .fc .fc-avisos > * { display: flex; align-items: center; gap: 8px; flex: 1 1 280px; min-height: 36px; margin: 0; padding: 6px 12px; border: 1px solid #fedf89; border-radius: 10px; background: var(--fc-ojo-f); color: var(--fc-ojo); font-size: 12.5px; font-weight: 600; text-align: left; }
    .fc .fc-avisos > .mal { border-color: #fecdca; background: var(--fc-mal-f); color: var(--fc-mal); }
    .fc .fc-avisos > button:hover { border-color: currentColor; }
    .fc .fc-avisos > button i:last-child { margin-left: auto; font-size: 10px; }

    /* Buscador y filtros rápidos */
    .fc .fc-barra { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 14px 8px; }
    .fc .fc-buscar { position: relative; flex: 1 1 260px; }
    .fc .fc-buscar i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #98a2b3; font-size: 13px; }
    .fc .fc-buscar input { width: 100%; height: 34px; padding: 5px 10px 5px 32px; border: 1px solid var(--fc-linea-2); border-radius: 7px; font-size: 13px; }
    .fc .fc-buscar input:focus, .fc .fc-campo .form-control:focus { outline: 0; border-color: var(--fc-azul); box-shadow: 0 0 0 3px #1d4ed829; }
    .fc .fc-filtros { display: flex; gap: 6px; overflow-x: auto; padding: 0 14px 10px; scrollbar-width: none; }
    .fc .fc-filtros button { flex: none; min-height: 26px; padding: 0 10px; border: 1px solid var(--fc-linea); border-radius: 999px; background: #fff; color: #344054; font-size: 12px; font-weight: 600; }
    .fc .fc-filtros button:hover { border-color: var(--fc-azul); }
    .fc .fc-filtros button b { margin-left: 4px; font-weight: 600; color: var(--fc-gris); font-variant-numeric: tabular-nums; }
    .fc .fc-filtros button[aria-pressed=true] { background: var(--fc-azul); border-color: var(--fc-azul); color: #fff; }
    .fc .fc-filtros button[aria-pressed=true] b { color: #dbe6ff; }

    /* Tabla */
    .fc .dataTables_wrapper { position: relative; padding: 0; }
    .fc .fc-tabla { overflow-x: auto; }
    .fc .fc-datos { width: 100% !important; margin: 0 !important; border-collapse: collapse !important; border: 0; }
    .fc .fc-datos > thead > tr > th { padding: 7px 12px !important; border: 0 !important; border-block: 1px solid var(--fc-linea) !important; border-radius: 0 !important; background: var(--fc-suave) !important; color: var(--fc-gris) !important; font-size: 12px !important; font-weight: 600 !important; text-align: left; text-transform: none; letter-spacing: 0; white-space: nowrap; }
    .fc .fc-datos > tbody > tr > td { padding: 7px 12px !important; border: 0 !important; border-bottom: 1px solid var(--fc-linea) !important; background: #fff; color: var(--fc-tinta); font-size: 13px; vertical-align: middle; box-shadow: none !important; }
    .fc .fc-datos > tbody > tr:hover > td { background: #fbfcfe; }
    .fc .fc-datos > * > tr > .der { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .fc .fc-datos .acc { width: 1%; text-align: right; white-space: nowrap; }
    .fc .fc-datos .acc .fc-btn + .fc-btn { margin-left: 3px; }
    .fc .fc-datos .c-ubicacion { font-weight: 600; white-space: nowrap; }
    .fc .fc-datos .mal { color: var(--fc-mal); font-weight: 600; }
    .fc .fc-datos .ok { color: var(--fc-ok); }
    .fc .fc-cero { color: #98a2b3; }
    .fc .fc-sub { display: block; font-size: 12px; color: var(--fc-gris); }
    .fc .fc-nombre { font-weight: 600; }
    .fc .fc-marcas { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 3px; }
    .fc .fc-sello { display: inline-flex; align-items: center; gap: 5px; padding: 0 7px; border-radius: 999px; background: #f2f4f7; color: #475467; font-size: 11.5px; font-weight: 600; line-height: 18px; white-space: nowrap; }
    .fc .fc-sello.azul { background: var(--fc-azul-f); color: var(--fc-azul); }
    .fc .fc-sello.ojo { background: var(--fc-ojo-f); color: var(--fc-ojo); }
    .fc .fc-contacto { display: block; max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 12.5px; }
    .fc .fc-contacto i { width: 14px; margin-right: 4px; color: #98a2b3; font-size: 11px; }
    .fc .fc-contacto.falta { color: #98a2b3; font-style: italic; }
    .fc .fc-vacio { padding: 40px 16px; text-align: center; color: var(--fc-gris); }
    .fc .fc-vacio i { display: block; margin-bottom: 10px; font-size: 26px; color: #98a2b3; }
    .fc .fc-vacio strong { display: block; font-size: 15px; color: var(--fc-tinta); }
    .fc .fc-pie { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 7px 14px; }
    .fc .fc-pie .dataTables_info { padding: 0 !important; font-size: 12px; color: var(--fc-gris); white-space: normal; }
    .fc .fc-pie .pagination { margin: 0 !important; flex-wrap: wrap; }
    .fc .fc-pie .page-link { width: auto; min-width: 28px; height: 28px; margin: 0 2px; padding: 0 8px; display: flex; align-items: center; justify-content: center; border: 1px solid transparent; border-radius: 8px !important; background: none; color: #344054; font-size: 12px; font-weight: 600; }
    .fc .fc-pie .page-item.active .page-link { background: var(--fc-azul-f); border-color: var(--fc-azul-f); color: var(--fc-azul); box-shadow: none; }
    .fc .fc-pie .page-item.disabled .page-link { opacity: .45; }
    .fc .dataTables_processing { top: 60px !important; border: 1px solid var(--fc-linea); border-radius: 8px; box-shadow: 0 4px 14px #1018281a; }

    @media (max-width: 767px) {
        .fc .fc-envios { grid-template-columns: 1fr; }
        .fc .fc-saldo + .fc-saldo, .fc .fc-envios-comprar { border-left: 0; border-top: 1px solid var(--fc-linea); }
        .fc .fc-envios-comprar .fc-btn { flex: 1; }
        .fc .fc-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .fc .fc-cifras > div + div { border-left: 0; }
        .fc .fc-cifras > div:nth-child(even) { border-left: 1px solid var(--fc-linea); }
        .fc .fc-cifras > div:nth-child(n + 3) { border-top: 1px solid var(--fc-linea); }
        .fc .fc-campo, .fc .fc-campo.justo { flex: 1 1 100%; }
        .fc .fc-acciones .fc-btn { flex: 1 1 auto; }
        .fc .fc-acciones .final { margin-left: 0; }
        .fc .fc-btn, .fc .fc-btn.chico { min-height: 38px; }
        .fc .fc-btn.icono { width: 38px; min-height: 38px; }
    }
</style>

<div class="container-fluid fc" id="facturacionesInforme">

    <header class="fc-cabeza">
        <h1>Facturaciones</h1>
        <p>Copropietarios y residentes con inmueble o cuota extra: saldo del periodo, factura en PDF, paz y salvo y envío por correo o WhatsApp.</p>
    </header>

    @if ($tokenEco)
        <!-- CONSUMO DE ENVÍOS (Eco) -->
        <div class="fc-caja fc-envios" id="facturacionesEnvios" data-comprar="{{ $puedeComprarEnvios }}" aria-live="polite"></div>
    @endif

    <!-- FILTROS Y ACCIONES -->
    <div class="fc-caja">
        <form id="facturacionesInformeForm" class="fc-form" onsubmit="return false">
            <div class="fc-campo">
                <label for="periodo_facturaciones">Periodo</label>
                <select name="periodo_facturaciones" id="periodo_facturaciones" class="form-control"></select>
            </div>
            <div class="fc-campo">
                <label for="id_nit_facturaciones">Inmueble o tercero</label>
                <select class="form-control" name="id_nit_facturaciones" id="id_nit_facturaciones"></select>
            </div>
            <div class="fc-campo">
                <label for="id_zona_facturaciones">Zona</label>
                <select class="form-control" name="id_zona_facturaciones" id="id_zona_facturaciones"></select>
            </div>
            <div class="fc-campo justo fc-opcion">
                <span class="titulo">Entrega</span>
                <input type="checkbox" name="nit_fisica_facturaciones" id="nit_fisica_facturaciones">
                <label for="nit_fisica_facturaciones" title="Solo los inmuebles marcados para recibir la factura impresa">Solo factura física</label>
            </div>
        </form>
        <div class="fc-acciones">
            <button type="button" class="fc-btn" id="imprimirMultipleFacturacion"><i class="fa-solid fa-file-pdf"></i> Imprimir facturas</button>
            @if ($tokenEco)
                @can('facturaciones email')
                    <button type="button" class="fc-btn" id="enviarEmailFacturas"><i class="fas fa-envelope"></i> Enviar por correo</button>
                @endcan
                @can('facturaciones whatsapp')
                    <button type="button" class="fc-btn" id="enviarWhatsappFacturas"><i class="fa-brands fa-whatsapp"></i> Enviar por WhatsApp</button>
                @endcan
            @endif
            <span class="final">Las acciones usan los filtros de arriba.</span>
        </div>
    </div>

    <!-- CIFRAS -->
    <dl class="fc-caja fc-cifras" id="facturacionesCifras">
        <div><dt>Copropietarios</dt><dd data-cifra="nits">—</dd></div>
        <div><dt>Saldo anterior</dt><dd data-cifra="saldo_anterior">—</dd></div>
        <div><dt>Facturado</dt><dd data-cifra="total_facturas">—</dd></div>
        <div><dt>Abonos</dt><dd data-cifra="total_abono">—</dd></div>
        <div><dt>Saldo final</dt><dd data-cifra="saldo_final">—</dd></div>
    </dl>

    <!-- AVISOS -->
    <div class="fc-avisos" id="facturacionesAvisos"></div>

    <!-- LISTA -->
    <div class="fc-caja">
        <div class="fc-barra">
            <label class="fc-buscar" for="buscar_facturaciones">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="buscar_facturaciones" placeholder="Buscar por nombre, documento, inmueble o correo" autocomplete="off">
            </label>
        </div>
        <div class="fc-filtros" id="facturacionesFiltros" role="group" aria-label="Filtro rápido">
            <button type="button" data-filtro="" aria-pressed="true">Todos <b data-conteo="todos"></b></button>
            <button type="button" data-filtro="con_deuda" aria-pressed="false">Con deuda <b data-conteo="con_deuda"></b></button>
            <button type="button" data-filtro="al_dia" aria-pressed="false">Al día <b data-conteo="al_dia"></b></button>
            <button type="button" data-filtro="sin_correo" aria-pressed="false">Sin correo <b data-conteo="sin_correo"></b></button>
            <button type="button" data-filtro="sin_celular" aria-pressed="false">Sin celular <b data-conteo="sin_celular"></b></button>
        </div>
        <div class="fc-tabla">
            <table id="FacturacionesInformeTable" class="fc-datos" width="100%">
                <thead>
                    <tr>
                        <th>Inmueble</th>
                        <th>Copropietario</th>
                        <th class="der">Saldo anterior</th>
                        <th class="der">Facturado</th>
                        <th class="der">Abonos</th>
                        <th class="der">Saldo final</th>
                        <th>Contacto</th>
                        <th class="acc"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<script>
    var periodo_facturaciones = @json($periodo_facturaciones);
    var enviar_facturas = @json(auth()->user()->can('facturaciones email'));
    var whatsapp_facturas = @json(auth()->user()->can('facturaciones whatsapp'));
    var tieneTokenEco = @json($tokenEco);
</script>

<link href="/assets/css/sistema/panel.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />
<style>
    /* Empresas: mismo diseño de PortafolioERP (.pv) */
    .em .em-cabeza { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 10px 14px; }
    .em .em-cabeza h1 { margin: 0; font-size: 18px; font-weight: 700; color: var(--pv-tinta); }
    .em .em-cabeza p { margin: 0; font-size: 13px; color: var(--pv-gris); }
    .em .em-cabeza .final { margin-left: auto; }
    .em .pv-cifras.cuatro { margin-bottom: 8px; }
    .em .em-buscar { position: relative; flex: 1 1 300px; }
    .em .em-buscar i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #98a2b3; font-size: 13px; pointer-events: none; }
    .em .em-buscar input { width: 100%; height: 34px; padding: 5px 10px 5px 32px; border: 1px solid var(--pv-linea-2); border-radius: 7px; font-size: 13px; }
    .em .em-buscar input:focus { outline: 0; border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed829; }
    .em .pv-filtros button[hidden] { display: none; }
    .em .em-empresa { display: flex; align-items: center; gap: 10px; min-width: 220px; }
    .em .em-logo { flex: none; width: 38px; height: 38px; border-radius: 9px; border: 1px solid var(--pv-linea); background: #fff; object-fit: contain; }
    .em .em-iniciales { flex: none; display: grid; place-items: center; width: 38px; height: 38px; border-radius: 9px; background: var(--pv-azul-f); color: var(--pv-azul); font-size: 14px; font-weight: 700; }
    .em .em-nombre { display: block; font-weight: 600; }
    .em .em-sub { display: block; font-size: 12px; color: var(--pv-gris); }
    .em .em-sub i { width: 13px; margin-right: 3px; color: #98a2b3; font-size: 11px; }
    .em .pv-sello.azul { background: var(--pv-azul-f); color: var(--pv-azul); }
    .em .pv-datos > tbody > tr.actual > td { background: #f8fbff; }
    .em .pv-datos > tbody > tr.actual > td:first-child { box-shadow: inset 3px 0 0 var(--pv-azul) !important; }
    .em .pv-datos .acc .pv-btn + .pv-btn { margin-left: 4px; }

    /* La pantalla nunca se desborda: si la tabla no cabe, se desplaza dentro de su tarjeta */
    .em { max-width: 100%; min-width: 0; }
    .em > .pv-caja { min-width: 0; overflow: hidden; }
    .em .pv-tabla { max-width: 100%; overflow-x: auto; }
    .em .em-empresa { min-width: 200px; }
    /* Correos largos (y en mayúsculas) se parten en vez de ensanchar la columna */
    .em .em-sub, .em .em-correo { overflow-wrap: anywhere; word-break: break-word; }
    .em .pv-datos td:nth-child(3), .em .pv-datos td:nth-child(4) { min-width: 170px; max-width: 280px; }

    /* Editar y Entrar siempre a la vista: la columna queda fija a la derecha */
    .em .pv-datos { border-collapse: separate !important; border-spacing: 0; }
    .em .pv-datos > * > tr > .acc { position: sticky; right: 0; z-index: 2; background: #fff; box-shadow: -8px 0 10px -8px #10182833 !important; }
    .em .pv-datos > thead > tr > .acc { z-index: 3; background: var(--pv-suave) !important; }
    .em .pv-datos > tbody > tr:hover > .acc { background: #fbfcfe; }
    .em .pv-datos > tbody > tr.actual > .acc { background: #f8fbff; }
</style>

<div class="container-fluid py-2">
    <div class="pv em" id="empresasMaximo">

        <div class="pv-caja em-cabeza">
            <div>
                <h1>Empresas</h1>
                <p>Las copropiedades a las que tienes acceso. Entra a otra para trabajar en ella.</p>
            </div>
            @can('instalacion_empresa create')
                <span class="final">
                    <button type="button" class="pv-btn principal" id="generateNuevaEmpresa"><i class="fas fa-plus"></i> Crear empresa</button>
                </span>
            @endcan
        </div>

        <dl class="pv-caja pv-cifras cuatro" id="empresasCifras">
            <div><dt>Empresas</dt><dd data-cifra="total">—</dd></div>
            <div><dt>Activas</dt><dd data-cifra="activas">—</dd></div>
            <div><dt>Unidades</dt><dd data-cifra="unidades">—</dd></div>
            <div><dt>Mensualidad total</dt><dd data-cifra="mensualidad">—</dd></div>
        </dl>

        <div class="pv-caja">
            <div class="pv-barra">
                <label class="em-buscar" for="searchInputEmpresa">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" id="searchInputEmpresa" placeholder="Buscar por nombre, nit, correo o responsable" autocomplete="off">
                </label>
            </div>
            <div class="pv-filtros" id="empresasFiltros" role="group" aria-label="Filtrar por estado">
                <button type="button" data-estado="" aria-pressed="true">Todas <b data-conteo="todas"></b></button>
                <button type="button" data-estado="1" aria-pressed="false" hidden>Activas <b data-conteo="1"></b></button>
                <button type="button" data-estado="2" aria-pressed="false" hidden>Periodo de gracia <b data-conteo="2"></b></button>
                <button type="button" data-estado="3" aria-pressed="false" hidden>Morosas <b data-conteo="3"></b></button>
                <button type="button" data-estado="5" aria-pressed="false" hidden>Pago pendiente <b data-conteo="5"></b></button>
                <button type="button" data-estado="0" aria-pressed="false" hidden>Inactivas <b data-conteo="0"></b></button>
                <button type="button" data-estado="4" aria-pressed="false" hidden>Retiradas <b data-conteo="4"></b></button>
            </div>
            <table id="empresasTable" class="table pv-datos" width="100%">
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>Estado</th>
                        <th>Contacto</th>
                        <th>Responsable</th>
                        <th class="der">Unidades</th>
                        <th class="der">Mensualidad</th>
                        <th class="acc"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    @include('pages.administrativo.instalador.instalador-form')
    @include('pages.administrativo.instalador.instalador-form-edit')

</div>

<script>
    var crearEmpresa = @json(auth()->user()->can('instalacion_empresa create'));
</script>

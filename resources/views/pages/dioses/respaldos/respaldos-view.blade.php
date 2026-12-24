<link href="/assets/css/sistema/panel.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />
<style>
    /* Dioses > Respaldos: el estado de los respaldos de cada base. El resto viene de panel.css */
    .rs .rs-cabeza { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 10px 14px; }
    .rs .rs-cabeza h1 { margin: 0; font-size: 18px; font-weight: 700; color: var(--pv-tinta); }
    .rs .rs-cabeza p { margin: 0; font-size: 13px; color: var(--pv-gris); }
    .rs .rs-cabeza .final { display: flex; flex-wrap: wrap; gap: 6px; margin-left: auto; }

    .rs .pv-cifras dd .pv-sello { margin-left: 6px; vertical-align: 2px; }
    .rs .rs-progreso { height: 5px; margin-top: 6px; border-radius: 99px; background: var(--pv-suave); overflow: hidden; }
    .rs .rs-progreso > span { display: block; height: 100%; border-radius: 99px; background: var(--pv-azul); transition: width .4s; }

    .rs .pv-avisos > button { cursor: pointer; }
    .rs .pv-avisos > .info i.fa-spin { color: var(--pv-azul); }

    .rs .pv-barra .rs-buscar { position: relative; flex: 1 1 240px; max-width: 360px; }
    .rs .pv-barra .rs-buscar > i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #98a2b3; font-size: 12px; pointer-events: none; }
    .rs .pv-barra .rs-buscar > input { padding-left: 30px; }
    .rs .pv-filtros button[aria-pressed=true] { border-color: var(--pv-azul); background: var(--pv-azul-f); color: var(--pv-azul); }
    .rs .pv-filtros button.mal b { color: var(--pv-mal); }

    .rs .rs-titulo { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; padding: 10px 14px 0; }
    .rs .rs-titulo h2 { margin: 0; font-size: 14px; font-weight: 700; }
    .rs .rs-titulo small { color: var(--pv-gris); font-size: 12px; }

    .rs .pv-datos .rs-nombre { font-weight: 600; }
    .rs .pv-datos .rs-sub { display: block; margin-top: 1px; font-size: 12px; color: var(--pv-gris); overflow-wrap: anywhere; }
    .rs .pv-datos .rs-error { display: block; max-width: 420px; margin-top: 3px; font-size: 12px; color: var(--pv-mal); white-space: normal; overflow-wrap: anywhere; }
    .rs .pv-datos .c-estado { width: 230px; }
    .rs .pv-datos .acc { width: 1%; white-space: nowrap; }
    .rs .pv-datos > tbody > tr.rs-inactiva > td { color: var(--pv-gris); }
    .rs .pv-datos > tbody > tr.rs-abierta > td { background: var(--pv-azul-f); }
    .rs .pv-sello.azul { background: var(--pv-azul-f); color: var(--pv-azul); }
    .rs .pv-sello.gris { background: #f2f4f7; color: var(--pv-gris); }

    /* Historial de una base: barras con lo que pesó cada copia */
    .rs .rs-historial { display: flex; align-items: flex-end; gap: 6px; padding: 10px 4px 4px; overflow-x: auto; }
    .rs .rs-copia { flex: none; width: 78px; text-align: center; }
    .rs .rs-copia .rs-barra { display: flex; align-items: flex-end; height: 56px; margin: 0 auto 4px; width: 26px; }
    .rs .rs-copia .rs-barra > span { display: block; width: 100%; min-height: 3px; border-radius: 5px 5px 2px 2px; background: #84adff; }
    .rs .rs-copia.mal .rs-barra > span { background: #fda29b; }
    .rs .rs-copia.ultima .rs-barra > span { background: var(--pv-azul); }
    .rs .rs-copia small { display: block; font-size: 11px; line-height: 1.3; color: var(--pv-gris); font-variant-numeric: tabular-nums; }
    .rs .rs-copia b { display: block; font-size: 11.5px; font-variant-numeric: tabular-nums; }
    .rs .rs-copia button { margin-top: 3px; padding: 0; border: 0; background: none; color: var(--pv-azul); font-size: 11.5px; font-weight: 600; cursor: pointer; }
    .rs .rs-copia button:hover { text-decoration: underline; }

    @media (max-width: 991px) {
        .rs .pv-cifras.cuatro { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rs .pv-cifras.cuatro > div:nth-child(3) { border-left: 0; }
        .rs .pv-cifras.cuatro > div:nth-child(n+3) { border-top: 1px solid var(--pv-linea); }
    }
</style>

<div class="container-fluid py-2">
    <div class="pv rs" id="respaldosDioses">

        <div class="pv-caja rs-cabeza">
            <div>
                <h1><i class="fas fa-database" aria-hidden="true"></i> Respaldos</h1>
                <p>Cada noche se respalda la base central y la de cada empresa activa. Se guardan las últimas 10 copias de cada una.</p>
            </div>
            <span class="final">
                <button type="button" class="pv-btn" id="rsActualizar"><i class="fas fa-rotate"></i> Actualizar</button>
                <button type="button" class="pv-btn principal" id="rsRespaldarTodo"><i class="fas fa-cloud-arrow-up"></i> Respaldar todo ahora</button>
            </span>
        </div>

        <div class="pv-avisos lista" id="rsAvisos"></div>

        <dl class="pv-caja pv-cifras cuatro" id="rsCifras">
            <div><dt>Respaldo de la noche</dt><dd id="rsUltima">—</dd><span class="pv-nota" id="rsUltimaNota"></span></div>
            <div><dt>Bases al día</dt><dd id="rsAlDia">—</dd><span class="pv-nota" id="rsAlDiaNota"></span></div>
            <div><dt>Con problemas</dt><dd id="rsProblemas">—</dd><span class="pv-nota">Fallas, vacíos, atrasados o sin respaldo</span></div>
            <div><dt>Espacio en Spaces</dt><dd id="rsEspacio">—</dd><span class="pv-nota" id="rsEspacioNota"></span></div>
        </dl>

        <div class="pv-caja">
            <div class="pv-barra">
                <label class="rs-buscar mb-0">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" class="form-control form-control-sm" id="rsBuscar" placeholder="Buscar empresa, NIT o base" autocomplete="off" aria-label="Buscar empresa">
                </label>
            </div>
            <div class="pv-filtros" id="rsFiltros" role="group" aria-label="Filtrar bases">
                <button type="button" data-filtro="activas" aria-pressed="true">Activas <b></b></button>
                <button type="button" data-filtro="problemas" class="mal" aria-pressed="false">Con problemas <b></b></button>
                <button type="button" data-filtro="ok" aria-pressed="false">Al día <b></b></button>
                <button type="button" data-filtro="inactiva" aria-pressed="false">Inactivas <b></b></button>
            </div>
            <div class="pv-tabla">
                <table class="pv-datos" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Base</th>
                            <th>Último respaldo</th>
                            <th class="der">Tamaño</th>
                            <th class="der">Copias</th>
                            <th class="c-estado">Estado</th>
                            <th class="acc"></th>
                        </tr>
                    </thead>
                    <tbody id="rsBases">
                        <tr><td colspan="6"><div class="pv-vacio"><i class="fas fa-spinner fa-spin"></i><strong>Cargando respaldos…</strong></div></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pv-caja">
            <div class="rs-titulo">
                <h2>Corridas recientes</h2>
                <small>La de la noche y las que se piden desde aquí</small>
            </div>
            <div class="pv-tabla">
                <table class="pv-datos" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Empezó</th>
                            <th>Quién</th>
                            <th class="der">Duración</th>
                            <th class="der">Bases</th>
                            <th class="der">Tamaño</th>
                            <th class="c-estado">Resultado</th>
                        </tr>
                    </thead>
                    <tbody id="rsEjecuciones"></tbody>
                </table>
            </div>
        </div>

    </div>
</div>

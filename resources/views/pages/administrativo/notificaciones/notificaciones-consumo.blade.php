<!-- CONSUMO DE UN CANAL: el mes, los paquetes vigentes y las compras -->
<style>
    .nt-consumo .nt-seccion { padding: 14px; border-bottom: 1px solid var(--pv-linea); }
    .nt-consumo .nt-seccion:last-child { border-bottom: 0; }
    .nt-consumo .nt-seccion > h6 { margin: 0 0 10px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: var(--pv-gris); }
    .nt-consumo .nt-mes { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 8px; }
    .nt-consumo .nt-mes > div { border: 1px solid var(--pv-linea); border-radius: 10px; padding: 10px 12px; }
    .nt-consumo .nt-mes span { display: block; font-size: 12px; color: var(--pv-gris); }
    .nt-consumo .nt-mes strong { display: block; font-size: 18px; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--pv-tinta); }
    .nt-consumo .nt-mes small { display: block; font-size: 11px; color: var(--pv-gris); }
    .nt-consumo .nt-mes .mal strong { color: var(--pv-mal); }
    .nt-consumo .nt-paquetes { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .nt-consumo .nt-paquetes li { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 4px 12px; align-items: center; font-size: 13px; }
    .nt-consumo .nt-paquetes .nt-barra { grid-column: 1 / -1; height: 5px; border-radius: 99px; background: #eaecf0; overflow: hidden; }
    .nt-consumo .nt-paquetes .nt-barra > span { display: block; height: 100%; background: var(--pv-azul); }
    .nt-consumo .nt-paquetes small { color: var(--pv-gris); }
    .nt-consumo .nt-vacio-sec { margin: 0; font-size: 13px; color: var(--pv-gris); }
    .nt-consumo .nt-aviso-saldo { display: flex; gap: 10px; align-items: flex-start; margin: 14px 14px 0; padding: 10px 12px; border-radius: 10px; background: var(--pv-mal-f); color: var(--pv-mal); font-size: 13px; font-weight: 600; }
    .nt-consumo table { width: 100%; font-size: 13px; }
    .nt-consumo table th { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--pv-gris); padding: 4px 6px; }
    .nt-consumo table td { padding: 6px; border-top: 1px solid var(--pv-linea); }
    .nt-consumo table .der { text-align: right; font-variant-numeric: tabular-nums; }
</style>

<div class="modal fade" id="notificacionConsumoModal" tabindex="-1" role="dialog" aria-labelledby="notificacionConsumoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down modal-dialog-scrollable" role="document">
        <div class="modal-content pv nt-consumo">
            <div class="modal-header">
                <h5 class="modal-title" id="notificacionConsumoTitulo">Consumo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-0" id="notificacionConsumoCuerpo"></div>
            <div class="modal-footer">
                <button type="button" class="pv-btn" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="pv-btn principal nt-comprar" id="notificacionConsumoComprar" hidden><i class="fas fa-cart-shopping"></i> Comprar envíos</button>
            </div>
        </div>
    </div>
</div>

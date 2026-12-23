<!-- FACTURAS PENDIENTES DEL NIT: se eligen una o varias; las de otra cuenta entran como líneas nuevas -->
<div class="modal fade" id="modalDocumentoExtracto" tabindex="-1" aria-labelledby="modal-title-documento-extracto" aria-hidden="true">
    <div class="modal-dialog pv modal-dialog-centered modal-xl dg-fx">
        <div class="modal-content dg-modal">
            <!-- EL NIT -->
            <div class="dg-fx-nit">
                <span class="dg-fx-avatar" id="dg-fx-avatar" aria-hidden="true"></span>
                <div class="dg-fx-quien">
                    <h5 id="modal-title-documento-extracto">Facturas pendientes</h5>
                    <div class="dg-fx-datos" id="dg-fx-datos"></div>
                </div>
                <div class="dg-fx-condiciones" id="dg-fx-condiciones"></div>
                <button type="button" class="pv-btn icono" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            </div>

            <!-- CIFRAS -->
            <dl class="pv-cifras cuatro dg-fx-cifras">
                <div><dt>Esta cuenta</dt><dd data-fx="propia">0,00</dd><span class="pv-nota" data-fx-nota="propia"></span></div>
                <div><dt>Todo el nit</dt><dd data-fx="total">0,00</dd><span class="pv-nota" data-fx-nota="total"></span></div>
                <div><dt>Vencido</dt><dd data-fx="vencido">0,00</dd><span class="pv-nota" data-fx-nota="vencido"></span></div>
                <div><dt>Seleccionado</dt><dd data-fx="elegido">0,00</dd><span class="pv-nota" data-fx-nota="elegido"></span></div>
            </dl>

            <div class="dg-fx-contexto" id="dg-extracto-cuenta"></div>

            <!-- FACTURAS -->
            <div class="pv-tabla dg-extracto">
                <table id="documentoExtractoTable" class="pv-datos">
                    <thead>
                        <tr>
                            <th class="dg-fx-marca"><input type="checkbox" id="dg-fx-todas" aria-label="Elegir todas las de esta cuenta" title="Elegir todas las que se pueden de esta cuenta"></th>
                            <th>Factura</th>
                            <th>Fecha</th>
                            <th class="der">Días</th>
                            <th class="der">Facturado</th>
                            <th class="der">Abonado</th>
                            <th class="der">Saldo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div class="dg-modal-pie dg-fx-pie">
                <span class="vc-atajos"><kbd>↑</kbd> <kbd>↓</kbd> moverse · <kbd>Espacio</kbd> marcar · <kbd>Enter</kbd> abonar · <kbd>Esc</kbd> cerrar y escribir el número</span>
                <button type="button" class="pv-btn" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="pv-btn principal" id="dg-fx-abonar" disabled><i class="fas fa-check"></i> <span>Elige las facturas</span></button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Capturas de Máximo con el diseño .pv (panel.css), copiadas de Portafolio ERP para que se vean igual.
       Las usan las capturas de recibos y de documentos generales; si las dos pestañas están abiertas el bloque se repite igual. */
    .vc .vc-req { color: var(--pv-mal); }
    .vc .vc-grupo { display: flex; gap: 4px; }
    .vc .vc-grupo > .select2-container { flex: 1 1 auto; min-width: 0; width: auto !important; }
    .vc .vc-cliente { flex: 2 1 320px; }
    .vc .vc-observacion { flex: 2 1 240px; }
    .vc .vc-relativo { position: relative; }
    .vc .venta-load, .vc .compra-load { position: absolute; right: 10px; top: 10px; color: var(--pv-gris); }
    .vc .was-validated .vc-grupo:has(select:invalid) ~ .invalid-feedback { display: block; }
    .vc .vc-atajos { color: var(--pv-gris); font-size: 12px; }
    .vc .vc-atajos kbd { padding: 1px 5px; border: 1px solid var(--pv-linea-2); border-radius: 4px; background: var(--pv-suave); color: var(--pv-tinta); font-size: 11px; box-shadow: none; }
    .vc .vc-grabar { min-width: 150px; }
    .vc .pv-btn.vc-modo { border-color: var(--pv-azul); background: var(--pv-azul-f); color: var(--pv-azul); }
    .vc .vc-grabar.listo { background: var(--pv-ok); border-color: var(--pv-ok); color: #fff; }
    .vc .vc-grabar.listo:hover { background: #05603a; }
    .vc .vc-grabar:disabled:not(.listo) { cursor: not-allowed; color: var(--pv-gris); }

    /* Columnas: productos a la izquierda; el producto, los totales y los pagos a la derecha */
    .vc-cuerpo { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 8px; align-items: start; }
    .vc-lado { display: flex; flex-direction: column; gap: 8px; position: sticky; top: 8px; }
    .vc-lado > .pv-caja { margin: 0; }
    .vc-titulo { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin: 0; padding: 10px 14px 0; font-size: 13px; font-weight: 700; color: var(--pv-tinta); }
    .vc-titulo small { font-size: 12px; font-weight: 500; color: var(--pv-gris); }

    /* Grilla de productos: anchos fijos para que títulos y casillas queden alineados, con datos o sin ellos */
    .vc-tabla { overflow: auto; max-height: max(320px, calc(100vh - 330px)); border-radius: 0 0 10px 10px; scroll-padding: 40px 132px 0 360px; }
    .vc .vc-grilla { width: 100%; min-width: 1240px; margin: 0; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
    .vc .vc-grilla > thead > tr > th { position: sticky; top: 0; z-index: 3; padding: 8px 6px !important; border: 0 !important; border-bottom: 1px solid var(--pv-linea) !important; background: var(--pv-suave) !important; color: var(--pv-gris) !important; font-size: 12px !important; font-weight: 600; text-align: left !important; text-transform: none; letter-spacing: 0; opacity: 1 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .vc .vc-grilla > thead > tr > th.der { text-align: right !important; }
    /* El texto del título arranca donde arranca el de la casilla */
    .vc .vc-grilla > thead > tr > th.c-input { padding-left: 15px !important; padding-right: 15px !important; }
    .vc .vc-grilla > thead > tr > th.c-producto { padding-left: 57px !important; }
    .vc .c-borrar { width: 44px; }
    .vc .c-invt { width: 64px; }
    .vc .c-cant { width: 86px; }
    .vc .c-valor { width: 136px; }
    .vc .c-dpct { width: 82px; }
    .vc .c-dval { width: 112px; }
    .vc .c-iva { width: 104px; }
    .vc .c-total { width: 124px; }
    .vc .c-obs { width: 180px; }
    .vc .vc-grilla > tbody > tr > td { padding: 6px !important; border: 0 !important; border-bottom: 1px solid var(--pv-linea) !important; background: #fff; vertical-align: middle; overflow: hidden; }
    .vc .vc-grilla > tbody > tr:hover > td { background: #f8fafc; }
    .vc .vc-grilla > tbody > tr.activa > td { background: var(--pv-azul-f); }
    .vc .vc-grilla .der { text-align: right; }
    .vc .vc-grilla .form-control { width: 100%; height: 32px; padding: 4px 8px; border: 1px solid var(--pv-linea-2); border-radius: 7px; font-size: 13px; color: var(--pv-tinta); }
    .vc .vc-grilla .vc-num { text-align: right; font-variant-numeric: tabular-nums; }
    .vc .vc-grilla .form-control:focus { border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed829; }
    .vc .vc-grilla .form-control:disabled { background: var(--pv-suave); color: var(--pv-gris); }
    .vc .vc-grilla .form-control.is-invalid { border-color: var(--pv-mal); }
    .vc .vc-grilla .select2-selection { height: 32px !important; min-height: 32px !important; display: flex; align-items: center; border-color: var(--pv-linea-2) !important; border-radius: 7px !important; font-size: 13px !important; }
    .vc .vc-grilla .invalid-feedback { position: absolute; z-index: 9; width: max-content; margin-top: 2px; padding: 2px 6px; border-radius: 6px; background: var(--pv-mal-f); font-size: 11.5px; }
    /* Quitar y Producto fijos a la izquierda, Total fijo a la derecha cuando la grilla se desplaza */
    .vc .vc-fija { position: sticky; left: 0; z-index: 2; }
    .vc .vc-grilla > thead > tr > th.vc-fija { z-index: 4; }
    .vc .vc-fija-2 { left: 44px; }
    .vc .vc-grilla > * > tr > :nth-child(9) { position: sticky; right: 0; z-index: 2; box-shadow: inset 1px 0 0 var(--pv-linea); }
    .vc .vc-grilla > thead > tr > th:nth-child(9) { z-index: 4; }
    .vc .vc-borrar { width: 30px; min-height: 30px; padding: 0; }
    .vc .vc-producto { display: flex; align-items: center; gap: 6px; min-width: 0; }
    .vc .vc-producto > .select2-container { flex: 1 1 auto; min-width: 0; width: auto !important; }
    .vc-foto { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid var(--pv-linea); border-radius: 7px; background: var(--pv-suave) center / cover no-repeat; color: #98a2b3; font-size: 13px; overflow: hidden; }
    .vc-foto img { width: 100%; height: 100%; object-fit: cover; }
    .vc .vc-cantidad { position: relative; display: flex; align-items: center; }
    .vc .venta_producto_load, .vc .compra_producto_load { position: absolute; right: 8px; color: var(--pv-gris); font-size: 12px; }
    .vc .vc-precio { display: flex; gap: 4px; }
    .vc .vc-precio .form-control { min-width: 0; }
    .vc .vc-precio .pv-btn { width: 32px; min-height: 32px; padding: 0; }
    .vc .vc-stock { font-weight: 600; font-variant-numeric: tabular-nums; }
    .vc .vc-stock.ok { color: var(--pv-ok); }
    .vc .vc-stock.poco { color: var(--pv-ojo); }
    .vc .vc-stock.mal { color: var(--pv-mal); }
    .vc .vc-iva small { display: block; color: var(--pv-gris); font-size: 11px; }
    .vc .vc-monto { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .vc .vc-total-linea { font-weight: 700; }
    .vc .c-producto { width: auto; min-width: 260px; }
    .vc-vacio { padding: 28px 14px; text-align: center; color: var(--pv-gris); }
    .vc-vacio i { display: block; margin-bottom: 6px; font-size: 22px; color: #98a2b3; }
    .vc .vc-grilla:has(tbody tr) + .vc-vacio { display: none; }

    /* Producto en captura: franja debajo de la grilla; no se muestra si no hay producto */
    .vc-ver-caja { display: flex; align-items: flex-start; gap: 10px; padding: 10px 14px; border-top: 1px solid var(--pv-linea); background: var(--pv-suave); border-radius: 0 0 10px 10px; }
    .vc-ver-caja:has(.vc-sin) { display: none; }
    .vc-ver-etiqueta { flex: none; align-self: center; padding: 2px 8px; border-radius: 99px; background: var(--pv-azul-f); color: var(--pv-azul); font-size: 11.5px; font-weight: 600; white-space: nowrap; }
    .vc-ver { flex: 1 1 auto; min-width: 0; display: flex; align-items: center; gap: 12px 16px; flex-wrap: wrap; }
    .vc-ver .vc-foto { width: 56px; height: 56px; border-radius: 9px; font-size: 20px; background-color: #fff; }
    .vc-ver > div:not(.pv-chips) { min-width: 180px; max-width: 340px; }
    .vc-ver h4 { margin: 0; font-size: 13.5px; font-weight: 700; line-height: 1.3; color: var(--pv-tinta); overflow-wrap: anywhere; }
    .vc-ver .vc-codigo { display: inline; color: var(--pv-gris); font-size: 12px; }
    .vc-ver .vc-precio-grande { display: inline; margin-left: 8px; font-size: 14px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .vc-ver .vc-precio-grande small { display: inline; margin-left: 4px; font-size: 11.5px; font-weight: 500; color: var(--pv-gris); }
    .vc-ver .pv-chips { margin: 0 !important; }
    .vc-ver dl { display: flex; flex-wrap: wrap; gap: 6px 18px; margin: 0 0 0 auto; padding-left: 16px; border-left: 1px solid var(--pv-linea-2); }
    .vc-ver dt { margin: 0; font-size: 11px; font-weight: 500; color: var(--pv-gris); white-space: nowrap; }
    .vc-ver dd { margin: 0; font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }

    /* Totales */
    /* Cobro: totales y pagos en una sola tarjeta */
    .vc-cobro { overflow: hidden; }
    .vc-totales { padding: 6px 14px 8px; }
    .vc-totales .vc-fila { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 26px; font-size: 13px; }
    .vc-totales .vc-fila > span:first-child { display: inline-flex; align-items: center; gap: 6px; color: var(--pv-gris); font-weight: 500; }
    .vc-totales .vc-fila b { font-weight: 600; font-variant-numeric: tabular-nums; }
    .vc-totales .vc-fila .form-check { min-height: 0; margin: 0; padding-left: 1.6em; }
    .vc-totales .icon-info { margin: 0; }
    .vc-totales .totales_retencion_disable { background: none; opacity: .55; }
    .vc-totales #input_venta_propina { width: 130px; height: 30px; border-radius: 7px; }
    .vc-totales .vc-anticipos, .vc-totales .vc-anticipos span { color: #0b8f80 !important; }
    .vc-total { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-top: 6px; padding-top: 8px; border-top: 1px solid var(--pv-linea); }
    .vc-total span { font-size: 13px; font-weight: 700; color: var(--pv-gris); text-transform: uppercase; letter-spacing: .03em; }
    .vc-total strong { font-size: 24px; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; color: var(--pv-tinta); }

    /* Pagos */
    .vc-pagos { padding-bottom: 8px; border-top: 1px solid var(--pv-linea); background: #fcfcfd; }
    .vc-pagos .vc-titulo { padding-top: 8px; font-size: 12px; color: var(--pv-gris); text-transform: uppercase; letter-spacing: .03em; }
    .vc-pagos .dataTables_wrapper { padding: 2px 8px 0; }
    .vc-pagos table.dataTable { margin: 0 !important; border-collapse: collapse !important; }
    .vc-pagos table.dataTable thead { display: none; }
    .vc-pagos .dataTables_scrollHead { display: none; }
    /* Sin la raya oscura de Bootstrap (la cabecera está oculta y su borde quedaba sobre el primer pago) ni la de DataTables al final */
    .vc-pagos .table > :not(:first-child) { border-top: 0 !important; }
    .vc-pagos table.dataTable, .vc-pagos table.dataTable.no-footer, .vc-pagos .dataTables_scrollBody { border: 0 !important; }
    .vc-pagos table.dataTable > tbody > tr > td { padding: 2px 6px !important; border: 0 !important; vertical-align: middle; background: transparent !important; }
    .vc-pagos table.dataTable > tbody > tr > td p { margin: 0; font-size: 13px !important; font-weight: 500; }
    .vc-pagos table.dataTable > tbody > tr > td:last-child { width: 140px; }
    /* .v-pago en ventas y compras; las demás capturas pintan el input sin esa clase */
    .vc-pagos .v-pago, .vc-pagos table.dataTable td .form-control { height: 30px; padding: 4px 8px !important; background: #fff; border: 1px solid var(--pv-linea-2); border-radius: 7px; font-size: 14px !important; font-weight: 600; font-variant-numeric: tabular-nums; }
    .vc-pagos .v-pago:focus, .vc-pagos table.dataTable td .form-control:focus { border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed829; }
    .vc-pagos table.dataTable td .form-control:disabled { background: var(--pv-suave); color: #98a2b3; }
    .vc-pagos .vc-fila { display: flex; justify-content: space-between; gap: 10px; padding: 2px 14px; font-size: 13.5px; font-weight: 600; }
    /* Una línea suave separa la lista de pagos del resumen (Pagado / Faltante) */
    .vc-pagos .dataTables_wrapper + .vc-fila, .vc-pagos table + .vc-fila { margin: 8px 14px 0; padding: 8px 0 2px; border-top: 1px dashed var(--pv-linea-2); }
    .vc-pagos .vc-fila h6 { margin: 0; font-size: inherit; font-weight: 700; font-variant-numeric: tabular-nums; color: inherit; }
    .vc-pagos .vc-cambio { color: var(--pv-azul); }
    .vc-pagos .vc-faltante { color: var(--pv-mal); }

    @media (max-width: 1199px) {
        .vc-cuerpo { grid-template-columns: minmax(0, 1fr) 290px; }
        .vc-ver dl { margin-left: 0; padding-left: 0; border-left: 0; }
    }
    @media (max-width: 991px) {
        .vc-cuerpo { grid-template-columns: minmax(0, 1fr); }
        .vc-lado { position: static; }
        .vc-tabla { max-height: none; }
        .vc .vc-atajos { display: none; }
        .vc-ver-caja { flex-direction: column; align-items: stretch; }
        .vc-ver-etiqueta { align-self: flex-start; }
    }
</style>

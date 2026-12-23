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

    /* Lado derecho en dos tarjetas aparte, como en recibos: el resumen y las formas de pago.
       overflow: las franjas del pie siguen las esquinas redondeadas de la tarjeta */
    .vc-lado > .vc-tarjeta { overflow: hidden; }
    .vc-caja-titulo { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin: 0; padding: 13px 16px 7px; font-size: 14px; font-weight: 700; color: var(--pv-tinta); }
    .vc-caja-titulo small { font-size: 12px; font-weight: 500; color: var(--pv-gris); }
    .vc-tarjeta .vc-totales { padding: 0 16px 10px; }
    .vc-destacado { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding: 12px 16px; border-top: 1px solid #d6e2ff; background: var(--pv-azul-f); }
    .vc-destacado span { font-size: 12px; font-weight: 700; color: var(--pv-azul); text-transform: uppercase; letter-spacing: .04em; }
    .vc-destacado strong { font-size: 26px; font-weight: 800; line-height: 1.1; color: var(--pv-tinta); font-variant-numeric: tabular-nums; }
    .vc-destacado-sub { display: flex; justify-content: space-between; gap: 10px; margin-top: -6px; padding: 0 16px 10px; background: var(--pv-azul-f); color: var(--pv-gris); font-size: 12.5px; font-weight: 500; }
    .vc-destacado-sub b { color: var(--pv-tinta); font-weight: 700; font-variant-numeric: tabular-nums; }
    .vc-pagos-caja .vc-pagos { padding-bottom: 10px; border-top: 0; background: none; }
    /* Estado del pago al pie: gris sin valor, rojo si falta, verde completo */
    .vc-estado { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 16px; border-top: 1px solid var(--pv-linea); background: var(--pv-suave); color: var(--pv-gris); font-size: 13px; font-weight: 600; }
    .vc-estado h6 { margin: 0; font-size: 16px; font-weight: 800; color: inherit; font-variant-numeric: tabular-nums; }
    .vc-estado i { margin-right: 4px; }
    .vc-estado[data-estado="falta"], .vc-estado.vc-faltante { border-top-color: #fecdca; background: var(--pv-mal-f); color: var(--pv-mal); }
    .vc-estado[data-estado="listo"]:not(.vc-faltante) { border-top-color: #abefc6; background: var(--pv-ok-f); color: var(--pv-ok); }
    .vc-estado[data-estado="listo"]:not(.vc-faltante) h6, .vc-estado[data-estado="vacio"] h6 { display: none; }

    /* ======================================================================
       .vc-pro: columna derecha compacta de ventas, compras, recibos, pagos y gastos.
       Las formas de pago van en fichas de a dos (.vc-fichas): ícono, nombre arriba y valor abajo.
       Sirve para la tabla de DataTables (tbody > tr) y para una lista de divs (.vc-ficha).
       ====================================================================== */
    .vc-pro .vc-cuerpo { align-items: stretch; }
    .vc-pro .vc-productos { display: flex; flex-direction: column; margin: 0; }
    .vc-pro .vc-productos > .vc-tabla { flex: 1 1 auto; }
    .vc-pro .vc-lado { align-self: start; gap: 8px; }
    .vc-pro .vc-lado > .vc-tarjeta { box-shadow: 0 1px 2px #1018280d, 0 4px 12px -6px #1018281a; }
    .vc-pro .vc-caja-titulo { align-items: center; padding: 9px 14px 5px; font-size: 13.5px; }
    .vc-pro .vc-caja-titulo small b { color: var(--pv-tinta); font-weight: 700; font-variant-numeric: tabular-nums; }

    /* Resumen */
    .vc-pro .vc-tarjeta .vc-totales { padding: 0 14px 6px; }
    .vc-pro .vc-tarjeta .vc-totales .vc-fila { min-height: 22px; font-size: 12.5px; }
    .vc-pro .vc-tarjeta .vc-totales .vc-fila b { font-size: 13px; }
    .vc-pro .vc-destacado { align-items: center; padding: 7px 14px; }
    .vc-pro .vc-destacado span { font-size: 11.5px; }
    .vc-pro .vc-destacado strong { font-size: 22px; }
    .vc-pro .vc-destacado-sub { padding: 0 14px 8px; }
    .vc-pro .vc-totales .form-check { display: inline-flex; padding: 0; }
    .vc-pro .vc-totales .form-check-input { float: none; width: 15px; height: 15px; margin: 0; border-radius: 4px; }
    .vc-pro .vc-totales button.vc-fila { width: 100%; padding: 0; border: 0; background: none; cursor: pointer; }
    /* Info: el ícono del sistema en gris; se ve azul al pasar el mouse */
    .vc-pro .vc-info { position: relative; display: inline-grid; place-items: center; width: 18px; height: 18px; border-radius: 50%; color: #98a2b3; font-size: 12px; cursor: help; transition: color .15s; }
    .vc-pro .vc-info:hover, .vc-pro .vc-info:focus { color: var(--pv-azul); outline: 0; }

    /* Fichas de formas de pago */
    .vc-pro .vc-pagos { padding: 0 10px 9px; }
    .vc-pro .vc-pagos .dataTables_wrapper, .vc-pro .vc-pagos .dataTables_scroll, .vc-pro .vc-pagos .dataTables_scrollBody { padding: 0; overflow: visible !important; }
    .vc-pro table.vc-fichas, .vc-pro table.vc-fichas > tbody { display: block; width: 100% !important; margin: 0 !important; }
    .vc-pro table.vc-fichas > tbody, .vc-pro div.vc-fichas { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha) { display: grid; grid-template-columns: 30px minmax(0, 1fr); grid-template-rows: auto auto; column-gap: 9px; align-items: center; min-width: 0; padding: 7px 10px 6px 8px; border: 1px solid var(--pv-linea); border-radius: 10px; background: #fff; cursor: text; transition: border-color .15s, background .15s, box-shadow .15s; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha):hover { border-color: #b9c3d3; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha):focus-within { border-color: var(--pv-azul); box-shadow: 0 0 0 3px #1d4ed81f; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha).con-valor { border-color: #abefc6; background: #f6fef9; }
    .vc-pro .vc-fichas > tbody > tr > td, .vc-pro .vc-fichas .vc-pago-nombre { display: contents; }
    .vc-pro .vc-fichas > tbody > tr > td.dataTables_empty { display: block; grid-column: 1 / -1; padding: 4px !important; color: var(--pv-gris); font-size: 12.5px; text-align: center; }
    .vc-pro .vc-fichas > tbody > tr:only-child:has(.dataTables_empty) { grid-column: 1 / -1; }
    .vc-pro .vc-fichas > tbody > tr > td:last-child { display: block; grid-column: 2; grid-row: 2; width: auto !important; padding: 0 !important; }
    .vc-pro .vc-fichas > .vc-ficha > input { grid-column: 2; grid-row: 2; }
    .vc-pro .vc-pago-icono { grid-column: 1; grid-row: 1 / 3; display: grid; place-items: center; width: 30px; height: 30px; border-radius: 8px; background: var(--pv-azul-f); color: var(--pv-azul); font-size: 13px; transition: background .15s, color .15s; }
    .vc-pro .vc-pago-icono.anticipo { background: #e6f6f4; color: #0b8f80; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha).con-valor .vc-pago-icono { background: #dcfae6; color: var(--pv-ok); }
    .vc-pro .vc-pago-texto { grid-column: 2; grid-row: 1; display: flex; align-items: center; gap: 5px; min-width: 0; margin: 0; color: #344054; font-size: 12px !important; font-weight: 600; line-height: 1.2; cursor: help; }
    .vc-pro .vc-pago-texto > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .vc-pro .vc-pago-texto.anticipo { color: #0b8f80; }
    .vc-pro .vc-pago-error { flex: none; font-size: 11px; }
    .vc-pro .vc-lado .vc-fichas :is(.v-pago, input.form-control) { width: 100%; height: 22px; min-height: 0; padding: 0 !important; border: 0 !important; border-radius: 0; background: transparent !important; box-shadow: none !important; text-align: right; font-size: 15px !important; font-weight: 700; color: var(--pv-tinta); font-variant-numeric: tabular-nums; }
    /* Sin total todavía: la ficha se apaga */
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha):has(input:disabled) { background: var(--pv-suave); cursor: default; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha):has(input:disabled) .vc-pago-icono { background: #eef0f3; color: #98a2b3; }
    .vc-pro .vc-lado .vc-fichas input:disabled { color: #b4bcc8 !important; }
    .vc-pro .vc-pagos .vc-cambio { margin: 8px 4px 0; padding: 6px 0 0; border-top: 1px dashed var(--pv-linea-2); }
    .vc-pro .vc-estado { padding: 8px 14px; font-size: 12.5px; }
    .vc-pro .vc-estado h6 { font-size: 15px; }
    .vc-pro .vc-estado[data-estado="sobra"]:not(.vc-faltante) { border-top-color: #fedf89; background: var(--pv-ojo-f); color: var(--pv-ojo); }
    .vc-pro .vc-sin-pagos { grid-column: 1 / -1; display: flex; gap: 8px; padding: 9px 11px; border: 1px solid #fedf89; border-radius: 10px; background: var(--pv-ojo-f); color: var(--pv-ojo); font-size: 12px; font-weight: 500; line-height: 1.4; }
    .vc-pro .vc-sin-pagos i { margin-top: 2px; }
    .vc-pro .vc-sin-pagos b { font-weight: 700; }

    /* AVISOS EN VIVO
       Error: rojo y latiendo hasta que se corrija. Cambio: un destello azul en el valor que cambió.
       La info que cambió queda con un punto azul hasta que se abre. */
    @keyframes vc-latido { 0%, 100% { box-shadow: 0 0 0 0 #f0443866; } 50% { box-shadow: 0 0 0 5px #f0443800; } }
    @keyframes vc-latido-icono { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.22); } }
    @keyframes vc-destello { 0% { background-color: #dbe6ff; color: var(--pv-azul); } 100% { background-color: transparent; } }
    @keyframes vc-punto { 0% { transform: scale(.4); opacity: 0; } 60% { transform: scale(1.25); opacity: 1; } 100% { transform: scale(1); } }
    .vc-pro .vc-destello { border-radius: 5px; animation: vc-destello 1.1s ease-out; }
    .vc-pro .vc-destacado.vc-destello { border-radius: 0; }

    .vc-pro .vc-info.vc-info-nuevo { color: var(--pv-azul); }
    .vc-pro .vc-info.vc-info-nuevo::after { content: ""; position: absolute; top: -1px; right: -2px; width: 7px; height: 7px; border: 1.5px solid #fff; border-radius: 50%; background: var(--pv-azul); animation: vc-punto .35s ease-out; }
    .vc-pro .vc-info.vc-info-error { background: var(--pv-mal-f); color: var(--pv-mal); animation: vc-latido 1.6s ease-in-out infinite; }
    .vc-pro .vc-info.vc-info-error::after { display: none; }

    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha).con-error { border-color: #fda29b; background: #fffbfa; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha).con-error .vc-pago-icono { background: var(--pv-mal-f); color: var(--pv-mal); animation: vc-latido 1.6s ease-in-out infinite; }
    .vc-pro :is(.vc-fichas > tbody > tr, .vc-fichas > .vc-ficha).con-error .vc-pago-texto { color: var(--pv-mal); }
    .vc-pro .vc-fichas .vc-pago-error { color: var(--pv-mal); animation: vc-latido-icono 1.6s ease-in-out infinite; }

    .vc-pro .vc-pagos-aviso { display: flex; gap: 8px; margin: 0 10px 7px; padding: 7px 10px; border: 1px solid #fecdca; border-radius: 9px; background: var(--pv-mal-f); color: var(--pv-mal); font-size: 12px; font-weight: 500; line-height: 1.35; }
    .vc-pro .vc-pagos-aviso[hidden] { display: none; }
    .vc-pro .vc-pagos-aviso > i { margin-top: 2px; animation: vc-latido-icono 1.6s ease-in-out infinite; }
    .vc-pro .vc-pagos-aviso b { font-weight: 700; }
    .vc-pro .vc-pagos-aviso > span { flex: 1; }
    .vc-pro .vc-pagos-aviso .vc-cerrar { flex: none; align-self: flex-start; width: 20px; height: 20px; margin: -2px -4px 0 0; padding: 0; border: 0; border-radius: 6px; background: none; color: inherit; font-size: 12px; opacity: .7; cursor: pointer; }
    .vc-pro .vc-pagos-aviso .vc-cerrar:hover { background: #fee4e2; opacity: 1; }

    @media (prefers-reduced-motion: reduce) {
        .vc-pro .vc-destello, .vc-pro .vc-info, .vc-pro .vc-info::after, .vc-pro .vc-fichas *, .vc-pro .vc-pagos-aviso > i { animation: none !important; }
    }

    /* Ventana de info (va en el body, fuera de la captura): tarjeta blanca con título, datos y una nota */
    .popover.pv-pop { max-width: 300px; border: 1px solid #e4e7ec; border-radius: 12px; box-shadow: 0 12px 28px -8px #10182833, 0 2px 6px #1018280f; font-family: inherit; overflow: hidden; }
    .popover.pv-pop .popover-arrow::before { border-top-color: #e4e7ec; }
    .popover.pv-pop .popover-header { margin: 0; padding: 10px 14px 8px; border: 0; border-bottom: 1px solid #f2f4f7; background: #f9fafb; color: #101828; font-size: 12.5px; font-weight: 700; }
    .popover.pv-pop .popover-header::before { display: none; }
    .popover.pv-pop .popover-body { padding: 9px 14px 11px; color: #344054; font-size: 12px; }
    .pv-pop-datos { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; margin: 0; }
    .pv-pop-datos dt { color: #5d6b82; font-weight: 500; white-space: nowrap; }
    .pv-pop-datos dd { margin: 0; color: #101828; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .pv-pop-nota { display: flex; gap: 6px; margin: 9px 0 0; padding: 6px 9px; border-radius: 8px; background: #f2f4f7; color: #475467; font-size: 11.5px; font-weight: 500; line-height: 1.35; }
    .pv-pop-nota i { margin-top: 2px; }
    .pv-pop-nota.ok { background: #ecfdf3; color: #067647; }
    .pv-pop-nota.ojo { background: #fffaeb; color: #93370d; }
    .pv-pop-nota.mal { background: #fef3f2; color: #b42318; }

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

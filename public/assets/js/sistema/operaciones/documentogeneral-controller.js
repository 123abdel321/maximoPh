/* ============================================================
   Captura de documentos generales (la misma de Portafolio ERP).
   Todo se pide a Portafolio por el puente de Máximo (base_url_erp): la llave de la empresa no llega al navegador.
   En Máximo no lleva adjuntos ni enlaces a los informes del comprobante, que solo existen en Portafolio.
   Cada línea es una <tr data-id> y su estado vive en `filas`; los combos se vuelven select2 solo al tocarlos,
   así un documento de cientos de líneas abre de una vez.
   Fuera de este archivo solo se usan documentogeneralInit y documentogeneralDestroy.
   ============================================================ */
(function () {
    /* ---------- Ayudantes que Portafolio tiene en panel.js y Máximo no ---------- */

    var pvTexto = window.pvTexto || ((v) => $('<i>').text(v == null ? '' : v).html().replace(/"/g, '&quot;'));

    function pvConfirmar(o) {
        return Swal.fire({
            title: o.titulo, text: o.texto, icon: o.icono || (o.peligro ? 'warning' : 'question'),
            showCancelButton: true, confirmButtonText: o.confirmar || 'Aceptar', cancelButtonText: o.cancelar || 'Cancelar',
            confirmButtonColor: o.peligro ? '#b42318' : '#1d4ed8', reverseButtons: true, focusCancel: !!o.peligro,
        }).then((r) => r.isConfirmed);
    }

    var COLORES_AVATAR = [['#eff4ff', '#1d4ed8'], ['#ecfdf3', '#067647'], ['#fef6ee', '#b93815'], ['#f4f3ff', '#5925dc'], ['#fdf2fa', '#c11574'], ['#f0f9ff', '#026aa2']];
    function avatarNit(nombre, logo, clase, iniciales) {
        var limpio = String(nombre || '').replace(/[^\p{L}\p{N} ]/gu, ' ').trim(), palabras = limpio.split(/\s+/).filter(Boolean);
        var segunda = palabras.length > 3 ? palabras[2] : palabras[1], h = 0;
        iniciales = (iniciales || ((palabras[0] || '?')[0] + (segunda ? segunda[0] : ''))).slice(0, 2).toUpperCase();
        for (var letra of limpio) h = (h * 31 + letra.charCodeAt(0)) >>> 0;
        var color = COLORES_AVATAR[h % COLORES_AVATAR.length];
        return `<span class="pv-avatar ${clase || ''}" style="--av-fondo:${color[0]};--av-tinta:${color[1]}" aria-hidden="true">${pvTexto(iniciales)}</span>`;
    }
    var inicialesNit = (n) => !n || n.razon_social ? null : (((n.primer_nombre || '').trim().charAt(0) + (n.primer_apellido || '').trim().charAt(0)) || null);

    /** Lo poco de moment.js que usa esta captura: fechas locales "YYYY-MM-DD[ T]HH:mm[:ss]". */
    var moment = window.moment || function (valor) {
        var d;
        if (valor === undefined) d = new Date();
        else if (valor && valor._d) d = new Date(valor._d);
        else if (/(Z|[+-]\d{2}:?\d{2})$/.test(String(valor))) d = new Date(valor); // fechas con zona (ISO de Laravel)
        else {
            var p = String(valor || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
            d = p ? new Date(+p[1], p[2] - 1, +p[3], +(p[4] || 0), +(p[5] || 0), +(p[6] || 0)) : new Date(NaN);
        }
        var dos = (n) => String(n).padStart(2, '0');
        return {
            _d: d,
            isValid: () => !isNaN(d),
            year: () => d.getFullYear(),
            isBefore: (o) => d < moment(o)._d,
            isAfter: (o) => d > moment(o)._d,
            endOf: () => moment({ _d: new Date(d.getFullYear(), d.getMonth(), d.getDate(), 23, 59, 59) }), // solo se usa con 'day'
            format: (f) => f.replace(/YYYY|MM|DD|HH|mm|ss/g, (k) => ({ YYYY: d.getFullYear(), MM: dos(d.getMonth() + 1), DD: dos(d.getDate()), HH: dos(d.getHours()), mm: dos(d.getMinutes()), ss: dos(d.getSeconds()) })[k]),
        };
    };

    var DEBITO = 0, CREDITO = 1;
    var OTROS = 4; // tipo de comprobante: notas y demás; cualquier cuenta puede ir a cualquier lado
    var NATURALEZA_POR_TIPO = { 0: 'naturaleza_ingresos', 1: 'naturaleza_egresos', 2: 'naturaleza_compras', 3: 'naturaleza_ventas' };
    var TIPOS_CON_FACTURAS = [3, 4, 7, 8]; // cuentas por cobrar, por pagar y sus anticipos

    var filas = new Map();
    var siguienteId = 0;
    var activa = null;          // id de la línea en captura
    var estado = 'inicio';      // inicio | cargando | captura | grabando
    var editando = false;
    var tipo = null;            // tipo_comprobante
    var mensual = false;        // el consecutivo se numera por mes
    var sugerido = null;        // consecutivo que propone el sistema
    var avisosServidor = [];
    var facturaDe = null;       // línea que pidió las facturas pendientes
    var modalFacturas = null;   // facturas del modal abierto: { fila, items }
    var enfocar = null;         // a dónde va el cursor al cerrar el modal de facturas: { fila, campo }
    var fechaOriginal = null;   // fecha del documento que se está editando, tal como se abrió
    var combo = null;           // combo abierto: { id, campo, avanzar, grabar }
    var temporizador = null;
    var revisarTodo = false;     // tras un intento de grabar también se avisa de la línea en curso
    var irAlConsecutivo = false; // Enter en la fecha mientras el consecutivo aún carga
    var peticion = 0;           // descarta respuestas de una captura que ya se canceló
    var pedidoResumen = 0;      // descarta resúmenes viejos si cambian comprobante o mes rápido
    var mesResumen = null;      // comprobante|año que muestra el resumen

    var $dg = (selector) => $('#containner-documentogeneral').find(selector);
    var celda = (fila, campo) => fila.$tr.find('[data-campo=' + campo + ']');
    var valor = (fila, campo) => stringToNumberFloat(celda(fila, campo).val());
    var texto = (fila, campo) => String(celda(fila, campo).val() || '').trim();
    var lineas = () => $dg('#documentoReferenciaTable tbody tr').map((i, tr) => filas.get(Number(tr.dataset.id))).get();
    var formato = (n) => new Intl.NumberFormat('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);
    var monto = (n) => Number(n) ? formatCurrencyValue(Number(n).toFixed(2)) : '';
    var centavos = (n) => Math.round(n * 100) / 100;
    var numeroLinea = (fila) => fila.$tr.index() + 1;
    var otroLado = (lado) => lado === 'debito' ? 'credito' : 'debito';
    var ladoDe = (naturaleza) => Number(naturaleza) === CREDITO ? 'credito' : 'debito';

    /* ---------- Abrir y cerrar la vista ---------- */

    window.documentogeneralInit = function () {
        filas.clear();
        mesResumen = null; pedidoResumen++;
        $dg('#dg-resumen').prop('hidden', true);
        activa = null; editando = false; revisarTodo = false; tipo = null; mensual = false; sugerido = null; avisosServidor = []; fechaOriginal = null;

        $dg('#fecha_manual_documento').val(moment().format('YYYY-MM-DDTHH:mm'));
        iniciarComprobante();
        ponerEstado('inicio');
        setTimeout(() => $dg('#id_comprobante').select2('open'), 10);
    };

    window.documentogeneralDestroy = function () {
        peticion++;
        clearTimeout(temporizador);
        filas.clear();
    };

    function iniciarComprobante() {
        $dg('#id_comprobante').select2({
            theme: 'bootstrap-5',
            delay: 250,
            ajax: {
                url: base_url_erp + 'comprobantes/combo-comprobante',
                headers: headers,
                dataType: 'json',
                processResults: (data) => ({ results: data.data }),
            },
        }).on('select2:select', function (e) {
            var data = e.params.data;
            tipo = parseInt(data.tipo_comprobante);
            if (tipo === 5) tipo = 2; // los gastos usan las naturalezas de compras
            mensual = parseInt(data.tipo_consecutivo) === 1;
            consecutivoSiguiente();
            cargarResumen(true);
        }).on('select2:close', function () {
            if ($(this).val()) setTimeout(() => $dg('#fecha_manual_documento').trigger('focus'), 10);
        });
    }

    /* ---------- Estados de la pantalla ---------- */

    function ponerEstado(nuevo, mensaje) {
        estado = nuevo;
        var ocupado = nuevo === 'cargando' || nuevo === 'grabando';
        $dg('#iniciarCapturaDocumentos').toggle(nuevo === 'inicio');
        $dg('#iniciarCapturaDocumentosLoading').toggle(ocupado).find('span').text(mensaje || 'Cargando…');
        $dg('#agregarDocumentos, #cancelarCapturaDocumentos, #crearCapturaDocumentos').toggle(nuevo === 'captura');
        $dg('#id_comprobante, #consecutivo').prop('disabled', nuevo !== 'inicio');
        $dg('#documentoReferenciaTable').toggleClass('ocupado', nuevo === 'grabando').find('tbody').prop('inert', nuevo === 'grabando');
        revisar();
    }


    /* ---------- Resumen del comprobante en el año ---------- */

    var plural = (n, uno, varios) => new Intl.NumberFormat('de-DE').format(n) + ' ' + (n === 1 ? uno : varios);

    /** Trae la fila del resumen; sin forzar, solo si cambió el comprobante o el año. */
    function cargarResumen(forzar) {
        var id = $dg('#id_comprobante').val(), fecha = fechaDocumento();
        if (!id) { mesResumen = null; pedidoResumen++; return $dg('#dg-resumen').prop('hidden', true); }
        if (!fecha.isValid()) fecha = moment();
        var clave = id + '|' + fecha.format('YYYY');
        if (!forzar && clave === mesResumen) return;
        mesResumen = clave;

        var este = ++pedidoResumen;
        $dg('#dg-resumen').addClass('cargando');
        $.ajax({ url: base_url_erp + 'documentos-resumen-comprobante', method: 'GET', data: { id_comprobante: id, fecha: fecha.format('YYYY-MM-DD') }, headers: headers, dataType: 'json' })
            .done((res) => { if (este === pedidoResumen && res.success) pintarResumen(res.data); })
            .fail(() => { if (este === pedidoResumen) { mesResumen = null; $dg('#dg-resumen').prop('hidden', true); } })
            .always(() => { if (este === pedidoResumen) $dg('#dg-resumen').removeClass('cargando'); });
    }

    function pintarResumen(r) {
        var sellos = [];
        if (r.descuadrados) sellos.push(`<span class="pv-sello mal">${plural(r.descuadrados, 'descuadrado', 'descuadrados')}</span>`);
        if (r.faltantes) sellos.push(`<span class="pv-sello ojo" title="${pvTexto('Faltan: ' + r.huecos.join(', ') + (r.huecos.length >= 30 ? '…' : ''))}">${plural(r.faltantes, 'consecutivo faltante', 'consecutivos faltantes')}</span>`);
        if (r.anulados) sellos.push(`<span class="pv-sello">${plural(r.anulados, 'anulado', 'anulados')}</span>`);
        if (!sellos.length) sellos.push(r.documentos ? '<span class="pv-sello ok">Sin novedades</span>' : '<span class="pv-sello">Sin documentos en el año</span>');

        $dg('#dg-resumen-mes').text('· ' + r.mes);
        $dg('#dg-resumen-fila').html(`
            <td>${pvTexto(r.comprobante)}</td>
            <td class="der">${new Intl.NumberFormat('de-DE').format(r.documentos)}</td>
            <td class="der">${new Intl.NumberFormat('de-DE').format(r.movimientos)}</td>
            <td class="der">${formato(r.debito)}</td>
            <td class="der">${formato(r.credito)}</td>
            <td class="der${Number(r.diferencia) ? ' mal' : ''}">${formato(r.diferencia)}</td>
            <td><span class="dg-novedades">${sellos.join('')}</span></td>`);
        $dg('#dg-resumen').prop('hidden', false);
    }

    /* ---------- Consecutivo y fecha ---------- */

    function consecutivoSiguiente() {
        var id = $dg('#id_comprobante').val(), fecha = $dg('#fecha_manual_documento').val();
        if (!id || !fecha) return;
        var enCaptura = estado === 'captura', esta = ++peticion;
        if (!enCaptura) ponerEstado('cargando');

        $.ajax({ url: base_url_erp + 'consecutivo', method: 'GET', data: { id_comprobante: id, fecha_manual: fecha }, headers: headers, dataType: 'json' })
            .done((res) => {
                if (esta !== peticion) return;
                if (res.success) {
                    sugerido = res.data;
                    $dg('#consecutivo').val(res.data);
                }
                if (enCaptura) return revisar();
                ponerEstado('inicio');
                if (irAlConsecutivo) $dg('#consecutivo').trigger('focus').trigger('select');
                irAlConsecutivo = false;
            })
            .fail((err) => {
                if (esta !== peticion) return;
                if (!enCaptura) ponerEstado('inicio');
                agregarToast('error', 'Consecutivo', mensajeError(err, 'No se pudo consultar el consecutivo.'));
            });
    }

    function fechaCerrada() {
        var cierre = configDocumentoGeneral.cierre, fecha = $dg('#fecha_manual_documento').val();
        return !!(cierre && fecha && moment(fecha).isBefore(moment(cierre)));
    }

    /* ---------- Iniciar o abrir un documento ---------- */

    function iniciarCaptura() {
        if (estado !== 'inicio') return;
        var form = $dg('#documentoFilterForm')[0];
        if (!form.checkValidity()) return form.classList.add('was-validated');
        form.classList.remove('was-validated');

        var esta = ++peticion;
        ponerEstado('cargando');

        $.ajax({
            url: base_url_erp + 'documentos',
            method: 'GET',
            data: {
                id_comprobante: $dg('#id_comprobante').val(),
                fecha_manual: $dg('#fecha_manual_documento').val(),
                consecutivo: $dg('#consecutivo').val(),
            },
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            if (esta !== peticion) return;
            if (!res.success) {
                ponerEstado('inicio');
                return agregarToast('warning', 'No se puede abrir', arreglarMensajeError(res.message), false);
            }

            var datos = res.data || [];
            editando = datos.length > 0;
            avisosServidor = [];
            if (editando) {
                if (res.warning) avisosServidor.push({ nivel: 'ojo', texto: res.warning });
                if (datos.some((d) => Number(d.anulado))) avisosServidor.push({ nivel: 'ojo', texto: 'Este documento está anulado: si lo grabas, vuelve a quedar activo.' });
                agregarLineas(datos.map(datosDeDocumento));
                $dg('#fecha_manual_documento').val(moment(datos[0].fecha_manual).format('YYYY-MM-DDTHH:mm'));
                cargarResumen();
                fechaOriginal = moment(datos[0].fecha_manual).format('YYYY-MM-DD HH:mm:ss');
            }
            ponerEstado('captura');
            nuevaLinea();
        }).fail((err) => {
            if (esta !== peticion) return;
            ponerEstado('inicio');
            agregarToast('error', 'No se pudo iniciar la captura', mensajeError(err, 'Intenta de nuevo.'));
        });
    }

    function datosDeDocumento(d) {
        var cuenta = d.cuenta ? { ...d.cuenta, text: d.cuenta.cuenta + ' - ' + d.cuenta.nombre } : null;
        if (cuenta) aplicarNaturaleza(cuenta, d.cuenta);
        return {
            cuenta: cuenta,
            nit: d.nit ? { id: d.nit.id, text: d.nit.text || d.nit.numero_documento + ' - ' + (d.nit.nombre_completo || d.nit.razon_social || '') } : null,
            cecos: d.centro_costos ? { id: d.centro_costos.id, text: d.centro_costos.codigo + ' - ' + d.centro_costos.nombre } : null,
            factura: d.documento_referencia,
            debito: parseFloat(d.debito),
            credito: parseFloat(d.credito),
            concepto: d.concepto,
        };
    }

    /** naturaleza_origen: la de la cuenta. naturaleza_cuenta: a qué lado va en este tipo de comprobante. */
    function aplicarNaturaleza(destino, cuenta) {
        var campo = NATURALEZA_POR_TIPO[tipo];
        destino.naturaleza_origen = cuenta.naturaleza_cuenta;
        destino.naturaleza_cuenta = campo ? cuenta[campo] : cuenta.naturaleza_cuenta;
    }

    /* ---------- Líneas ---------- */

    function opcion(dato) {
        return dato ? `<option value="${pvTexto(dato.id)}" selected>${pvTexto(dato.text)}</option>` : '';
    }

    function htmlLinea(id, d) {
        return `<tr data-id="${id}">
            <td class="vc-fija"><div class="dg-linea"><span></span><button type="button" class="pv-btn peligro" data-quitar title="Quitar línea" aria-label="Quitar línea" tabindex="-1"><i class="fas fa-trash-alt"></i></button></div></td>
            <td class="vc-fija dg-fija-2"><select class="form-control dg-combo" data-campo="cuenta" aria-label="Cuenta">${opcion(d.cuenta)}</select></td>
            <td><select class="form-control dg-combo" data-campo="nit" aria-label="Nit" disabled>${opcion(d.nit)}</select></td>
            <td><select class="form-control dg-combo" data-campo="cecos" aria-label="Centro de costos" disabled>${opcion(d.cecos)}</select></td>
            <td><div class="dg-factura"><input type="text" class="form-control" data-campo="factura" aria-label="Factura o documento" value="${pvTexto(d.factura || '')}" autocomplete="off" disabled><button type="button" data-buscar-factura title="Facturas pendientes" aria-label="Facturas pendientes" tabindex="-1" style="display: none;"><i class="fas fa-search"></i></button></div></td>
            <td><input type="text" inputmode="decimal" class="form-control vc-num" data-campo="debito" aria-label="Débito" value="${monto(d.debito)}" placeholder="0" autocomplete="off" disabled></td>
            <td><input type="text" inputmode="decimal" class="form-control vc-num" data-campo="credito" aria-label="Crédito" value="${monto(d.credito)}" placeholder="0" autocomplete="off" disabled></td>
            <td><input type="text" class="form-control" data-campo="concepto" aria-label="Concepto" value="${pvTexto(d.concepto || '')}" autocomplete="off" disabled></td>
        </tr>`;
    }

    /** Al final, o justo debajo de $despues (la línea de la que salen, como las facturas de otra cuenta). */
    function agregarLineas(datos, $despues) {
        var ids = datos.map(() => siguienteId++);
        var html = datos.map((d, i) => htmlLinea(ids[i], d)).join('');
        if ($despues && $despues.length) $despues.after(html);
        else $dg('#documentoReferenciaTable tbody').append(html);

        ids.forEach((id, i) => {
            var fila = { id: id, $tr: $dg('tr[data-id=' + id + ']'), cuenta: datos[i].cuenta || null, maximo: null, elegida: false, existe: null, pendientes: null, fechaFactura: null };
            filas.set(id, fila);
            habilitar(fila);
        });
        numerar();
        return ids.map((id) => filas.get(id));
    }

    /** Lleva a la línea vacía si ya hay una; si no, agrega otra. */
    function nuevaLinea() {
        if (estado !== 'captura') return;
        var ultima = lineas().pop();
        revisarTodo = false;
        if (!ultima || ultima.cuenta) ultima = agregarLineas([{}])[0];
        activar(ultima);
        ir(ultima, 'cuenta');
    }

    function quitarLinea(fila) {
        fila.$tr.find('.select2-hidden-accessible').select2('destroy');
        fila.$tr.remove();
        filas.delete(fila.id);
        if (activa === fila.id) activar(null);
        numerar();
        revisar();
    }

    function numerar() {
        $dg('#documentoReferenciaTable tbody tr').each((i, tr) => { tr.querySelector('.dg-linea span').textContent = i + 1; });
    }

    function activar(fila) {
        var id = fila ? fila.id : null;
        if (activa === id) return;
        activa = id;
        $dg('#documentoReferenciaTable tr.activa').removeClass('activa');
        if (fila) fila.$tr.addClass('activa');
        revisar();
    }

    /** Abre los campos que la cuenta pide; los demás quedan bloqueados y vacíos, como los guarda el servidor. */
    function habilitar(fila) {
        var c = fila.cuenta;
        var campos = { nit: 'exige_nit', cecos: 'exige_centro_costos', factura: 'exige_documento_referencia', concepto: 'exige_concepto' };

        Object.keys(campos).forEach((campo) => {
            var pide = !!(c && Number(c[campos[campo]]));
            var $campo = celda(fila, campo).prop('disabled', !pide);
            if (c && !pide && $campo.val()) $campo.val($campo.is('select') ? null : '').trigger('change.select2');
            $campo.closest('td').toggleClass('no-pide', !!c && !pide).attr('title', c && !pide ? 'Esta cuenta no lo pide' : null);
        });
        celda(fila, 'debito').add(celda(fila, 'credito')).prop('disabled', !c);
        fila.$tr.find('[data-buscar-factura]').toggle(!!c && manejaFacturas(c));

        // Con un solo centro de costos no hay nada que elegir
        var cecos = configDocumentoGeneral.cecos;
        if (c && Number(c.exige_centro_costos) && cecos.length === 1 && !celda(fila, 'cecos').val()) {
            ponerOpcion(fila, 'cecos', { id: cecos[0].id, text: cecos[0].codigo + ' - ' + cecos[0].nombre });
        }
    }

    function ponerOpcion(fila, campo, dato) {
        celda(fila, campo).empty().append(new Option(dato.text, dato.id, true, true)).trigger('change.select2');
    }

    function manejaFacturas(cuenta) {
        return !!Number(cuenta.exige_documento_referencia)
            && (cuenta.tipos_cuenta || []).some((t) => TIPOS_CON_FACTURAS.includes(Number(t.id_tipo_cuenta)));
    }

    /** El comprobante crea la factura (una venta a crédito, una compra) en vez de abonarle. */
    function creaFactura(cuenta) {
        return tipo !== OTROS && Number(cuenta.naturaleza_cuenta) === Number(cuenta.naturaleza_origen);
    }

    /* ---------- Combos ---------- */

    var COMBOS = {
        cuenta: {
            url: base_url_erp + 'plan-cuenta/combo-cuenta', minimo: 2,
            data: (q) => ({ q: q, id_comprobante: $dg('#id_comprobante').val(), _type: 'query' }),
            resultados: (data) => data.data.map((c) => ({ ...c, disabled: !Number(c.auxiliar) })), // las mayores se ven, pero no reciben movimientos
        },
        nit: { url: base_url_erp + 'nit/combo-nit', minimo: 1, data: (q) => ({ q: q, totalRows: 20, _type: 'query' }) },
        cecos: { url: base_url_erp + 'centro-costos/combo-centro-costo', minimo: 0, data: (q) => ({ q: q, _type: 'query' }) },
    };

    function prepararCombo($select) {
        if ($select.hasClass('select2-hidden-accessible')) return;
        var c = COMBOS[$select.data('campo')];
        $select.select2({
            theme: 'bootstrap-5',
            dropdownCssClass: 'dg-lista',
            minimumInputLength: c.minimo,
            ajax: {
                url: c.url,
                delay: 250,
                headers: headers,
                dataType: 'json',
                data: (params) => c.data(params.term),
                processResults: (data) => ({ results: c.resultados ? c.resultados(data) : data.data }),
            },
        });
    }

    function abrirCombo($select) {
        if ($select.prop('disabled') || !$select.closest('body').length) return;
        prepararCombo($select);
        $select.select2('open');
    }

    /** Sigue al próximo campo solo si se eligió algo o se cerró con Enter; un clic por fuera no se lleva el cursor. */
    function alCerrarCombo() {
        var $select = $(this), campo = $select.data('campo'), fila = filaDe(this);
        var cerrado = combo;
        if (!fila || !cerrado) return;
        // select2 avisa que cerró antes de avisar qué se eligió
        setTimeout(() => {
            if (combo === cerrado) combo = null;
            if (!filas.has(fila.id)) return;
            if (campo === 'cuenta' && cerrado.elegida) cambiarCuenta(fila, cerrado.elegida);
            revisar();
            if (cerrado.avanzar && $select.val()) avanzar(fila, campo);
        }, 0);
    }

    function cambiarCuenta(fila, cuenta) {
        var antes = fila.cuenta;
        fila.cuenta = cuenta;
        fila.pendientes = null;
        habilitar(fila);
        // La factura es de una cuenta: con otra cuenta ya no vale su saldo
        if (!antes || antes.id != cuenta.id) olvidarFactura(fila);
        if (String(cuenta.cuenta).startsWith('11')) contrapartida(fila);
    }

    /** Caja y bancos entran con lo que falta para cuadrar y el concepto de la línea anterior. */
    function contrapartida(fila) {
        if (valor(fila, 'debito') || valor(fila, 'credito')) return;
        var falta = centavos(totales().diferencia);
        if (falta) celda(fila, falta > 0 ? 'credito' : 'debito').val(monto(Math.abs(falta)));
        if (!texto(fila, 'concepto')) celda(fila, 'concepto').val(conceptoAnterior(fila));
    }

    function conceptoAnterior(fila) {
        var $previa = fila.$tr.prevAll().filter((i, tr) => $(tr).find('[data-campo=concepto]').val()).first();
        return celda(fila, 'concepto').prop('disabled') ? '' : ($previa.find('[data-campo=concepto]').val() || '');
    }

    /* ---------- Recorrido con Enter ---------- */

    var ORDEN = ['cuenta', 'nit', 'cecos', 'factura', 'valor', 'concepto'];

    function ladoEsperado(fila) {
        if (valor(fila, 'debito')) return 'debito';
        if (valor(fila, 'credito')) return 'credito';
        return fila.cuenta && fila.cuenta.naturaleza_cuenta !== null ? ladoDe(fila.cuenta.naturaleza_cuenta) : 'debito';
    }

    function avanzar(fila, desde) {
        for (var i = ORDEN.indexOf(desde) + 1; i < ORDEN.length; i++) {
            var campo = ORDEN[i] === 'valor' ? ladoEsperado(fila) : ORDEN[i];
            if (celda(fila, campo).prop('disabled')) continue;
            // Un centro de costos ya puesto no se vuelve a preguntar
            if (campo === 'cecos' && celda(fila, 'cecos').val()) continue;
            return ir(fila, campo);
        }
        terminarLinea();
    }

    function ir(fila, campo) {
        var $campo = celda(fila, campo);

        if (campo === 'nit' && !$campo.val()) {
            var $previo = fila.$tr.prevAll().filter((i, tr) => $(tr).find('[data-campo=nit]').val()).first().find('[data-campo=nit]');
            if ($previo.length) {
                ponerOpcion(fila, 'nit', { id: $previo.val(), text: $previo.find('option:selected').text() });
                if (!texto(fila, 'concepto')) celda(fila, 'concepto').val(conceptoAnterior(fila));
            }
        }
        if ($campo.is('select')) return setTimeout(() => abrirCombo($campo), 10);

        if (campo === 'concepto' && !texto(fila, 'concepto')) $campo.val(conceptoSugerido(fila));
        setTimeout(() => $campo.trigger('focus').trigger('select'), 10);
        if (campo === 'factura' && !texto(fila, 'factura') && manejaFacturas(fila.cuenta) && !creaFactura(fila.cuenta)) buscarFacturas(fila, false);
    }

    function conceptoSugerido(fila) {
        var anterior = conceptoAnterior(fila);
        if (anterior && (tipo === OTROS || String(fila.cuenta.cuenta).startsWith('11'))) return anterior;
        var nit = celda(fila, 'nit').find('option:selected').text(), factura = texto(fila, 'factura');
        return (nit ? nit + (factura ? ' - FACTURA: ' + factura : '') : anterior).toUpperCase();
    }

    /** Fuera de las notas, un documento cuadrado se graba con el último Enter; si no, sigue otra línea. */
    function terminarLinea() {
        var t = totales();
        if (tipo !== OTROS && t.debito > 0 && t.credito > 0 && t.diferencia === 0) return grabar(false);
        nuevaLinea();
    }

    /* ---------- Facturas ---------- */

    function olvidarFactura(fila) {
        fila.maximo = null;
        fila.elegida = false;
        fila.existe = null;
        fila.fechaFactura = null;
        celda(fila, 'factura').removeClass('ok ojo');
    }

    /** Al salir con Enter: si el comprobante crea la factura, avisa si el número ya se usó. El segundo Enter sigue de largo. */
    function validarFactura(fila) {
        var numero = texto(fila, 'factura');
        if (!numero || !manejaFacturas(fila.cuenta) || fila.elegida || !creaFactura(fila.cuenta) || fila.existe !== null) return avanzar(fila, 'factura');

        $.ajax({
            url: base_url_erp + 'existe-factura',
            method: 'GET',
            data: { documento_referencia: numero, id_cuenta: fila.cuenta.id, id_nit: celda(fila, 'nit').val() },
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            if (!filas.has(fila.id) || texto(fila, 'factura') !== numero) return;
            fila.existe = !!res.data;
            // Al editar, la factura que ya existe suele ser la de este mismo documento
            if (res.data && String(res.data.id_comprobante) === String($dg('#id_comprobante').val()) && String(res.data.consecutivo) === String($dg('#consecutivo').val())) fila.existe = false;
            celda(fila, 'factura').toggleClass('ok', !fila.existe).toggleClass('ojo', fila.existe);
            revisar();
            if (!fila.existe) avanzar(fila, 'factura');
        }).fail(() => avanzar(fila, 'factura'));
    }

    function buscarFacturas(fila, aMano) {
        var nit = celda(fila, 'nit').val();
        if (!nit) {
            if (aMano) agregarToast('warning', 'Facturas pendientes', 'Elige primero el nit de la línea.', true);
            return;
        }
        var numeroAlPedir = texto(fila, 'factura');

        $.ajax({
            url: base_url_erp + 'documentos-facturas-pendientes',
            method: 'GET',
            data: {
                id_nit: nit,
                id_tipo_cuenta: fila.cuenta.tipos_cuenta.map((t) => Number(t.id_tipo_cuenta)).filter((t) => TIPOS_CON_FACTURAS.includes(t)),
                // Las facturas y sus saldos se miran a la fecha del documento, no a hoy
                fecha_manual: fechaDocumento().format('YYYY-MM-DD HH:mm:ss'),
                id_comprobante: $dg('#id_comprobante').val(),
                consecutivo: $dg('#consecutivo').val(),
                editando: editando ? 1 : 0,
                fecha_original: fechaOriginal || '',
            },
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            if (!filas.has(fila.id)) return;
            var propias = (res.facturas || []).filter((f) => f.id_cuenta == fila.cuenta.id);
            fila.pendientes = propias.length;
            revisar();
            // Sin pendientes no se interrumpe; tampoco si ya siguió escribiendo
            if (!aMano && (!propias.length || texto(fila, 'factura') !== numeroAlPedir || activa !== fila.id)) return;
            mostrarFacturas(fila, res);
        }).fail((err) => agregarToast('error', 'Facturas pendientes', mensajeError(err, 'No se pudieron consultar.')));
    }

    var fechaDocumento = () => moment($dg('#fecha_manual_documento').val());
    var enLineas = (numeros) => numeros.length === 1 ? 'la línea ' + numeros[0] : 'las líneas ' + numeros.slice(0, -1).join(', ') + ' y ' + numeros[numeros.length - 1];

    /**
     * Cuánto se le puede abonar a la factura y, si no se puede elegir, por qué.
     * El tope es el menor entre el saldo de hoy y el de la fecha del documento, menos lo que ya le abonan otras líneas.
     */
    function evaluarFactura(f, fila, enCaptura, cuentas) {
        var cuenta = f.id_cuenta == fila.cuenta.id ? fila.cuenta : cuentas[f.id_cuenta];
        var saldo = parseFloat(f.saldo) || 0, saldoFecha = parseFloat(f.saldo_fecha) || 0, signo = Math.sign(saldo);
        var pago = enCaptura[[f.id_cuenta, f.documento_referencia].join('|')] || { neto: 0, lineas: [] };
        var abonado = centavos(-pago.neto * signo); // lo que las otras líneas le bajan al saldo
        var tope = Math.sign(saldoFecha) === signo ? Math.min(Math.abs(saldo), Math.abs(saldoFecha)) : 0;
        var r = { f: f, cuenta: cuenta, propia: f.id_cuenta == fila.cuenta.id, signo: signo, disponible: centavos(tope - abonado), motivo: null, nota: null };
        var nace = moment(f.fecha_factura);

        if (nace.isAfter(fechaDocumento())) r.motivo = 'Se creó el ' + nace.format('DD/MM/YYYY HH:mm') + ', después de la fecha del documento (' + fechaDocumento().format('DD/MM/YYYY HH:mm') + ').';
        else if (!tope) r.motivo = 'A la fecha del documento no tenía saldo pendiente.';
        else if (!cuenta) r.motivo = 'No se encontró la cuenta ' + f.cuenta + ' en el plan de cuentas.';
        else if (!r.propia && !Number(cuenta.auxiliar)) r.motivo = 'La cuenta ' + cuenta.cuenta + ' no es auxiliar: no recibe movimientos.';
        else if (!r.propia && cuenta.en_comprobante === false) r.motivo = 'La cuenta ' + cuenta.cuenta + ' no se usa en este comprobante.';
        else if (r.disponible <= 0) r.motivo = 'Ya se abona completa en ' + enLineas(pago.lineas) + '.';
        else if (abonado > 0) r.nota = 'Ya se abonan ' + formato(abonado) + ' en ' + enLineas(pago.lineas) + '; quedan ' + formato(r.disponible) + '.';
        else if (Math.abs(saldoFecha) < Math.abs(saldo)) r.nota = 'A la fecha del documento el saldo era ' + formato(Math.abs(saldoFecha)) + '.';
        else if (Math.abs(saldoFecha) > Math.abs(saldo)) r.nota = 'Tiene abonos después de la fecha del documento.';
        return r;
    }

    function mostrarFacturas(fila, res) {
        facturaDe = fila.id;
        enfocar = null;
        var enCaptura = pagosEnCaptura(fila), cuentas = res.cuentas || {}, nit = res.nit || {};
        var items = (res.facturas || []).map((f) => evaluarFactura(f, fila, enCaptura, cuentas));
        var propias = items.filter((r) => r.propia), otras = items.filter((r) => !r.propia);
        modalFacturas = { fila: fila.id, items: propias.concat(otras) };

        var htmlFila = (r) => {
            var f = r.f, i = modalFacturas.items.indexOf(r);
            var estado = r.motivo ? `<span class="dg-fx-motivo"><i class="fas fa-lock"></i>${pvTexto(r.motivo)}</span>`
                : (f.vencida ? '<span class="pv-sello mal">Vencida</span> ' : '') + (r.nota ? `<span class="dg-fx-nota">${pvTexto(r.nota)}</span>` : (f.vencida ? '' : '<span class="pv-gris">Al día</span>'));
            return `<tr class="fx${r.motivo ? ' bloqueada' : ''}" data-fx="${i}" tabindex="${r.motivo ? -1 : 0}">
                <td class="dg-fx-marca"><input type="checkbox" tabindex="-1" aria-label="Elegir la factura ${pvTexto(f.documento_referencia)}"${r.motivo ? ' disabled' : ''}></td>
                <td><b>${pvTexto(f.documento_referencia)}</b></td>
                <td>${moment(f.fecha_factura).format('DD/MM/YYYY')}</td>
                <td class="der">${f.dias < 0 ? '—' : pvTexto(f.dias)}</td>
                <td class="der">${formato(f.total_facturas)}</td>
                <td class="der">${formato(f.total_abono)}</td>
                <td class="der"><b>${formato(f.saldo)}</b>${!r.motivo && r.disponible !== Math.abs(parseFloat(f.saldo)) ? `<span class="dg-fx-nota">Puedes abonar ${formato(r.disponible)}</span>` : ''}</td>
                <td>${estado}</td>
            </tr>`;
        };

        var html = `<tr class="grupo"><td colspan="8"><b>${pvTexto(fila.cuenta.text)}</b> · la cuenta de esta línea</td></tr>`;
        html += propias.length ? propias.map(htmlFila).join('') : '<tr><td colspan="8" class="vc-vacio">Esta cuenta no tiene facturas pendientes con este nit.</td></tr>';
        var grupos = {};
        otras.forEach((r) => (grupos[r.f.id_cuenta] ||= []).push(r));
        Object.values(grupos).forEach((lista) => {
            html += `<tr class="grupo"><td colspan="8"><b>${pvTexto(lista[0].f.cuenta + ' - ' + lista[0].f.nombre_cuenta)}</b> · otra cuenta: cada factura que elijas entra como una línea nueva debajo</td></tr>`;
            html += lista.map(htmlFila).join('');
        });

        var suma = (lista) => centavos(lista.reduce((s, r) => s + (parseFloat(r.f.saldo) || 0), 0));
        // Lo que el nit nos debe (cuentas de naturaleza débito, como clientes) es lo que consume su cupo
        pintarNit(nit, celda(fila, 'nit').find('option:selected').text(), suma(items.filter((r) => Number(r.f.naturaleza_cuenta) === 0 && parseFloat(r.f.saldo) > 0)));
        var vencidas = items.filter((r) => r.f.vencida), numCuentas = Object.keys(grupos).length + (propias.length ? 1 : 0);
        var $m = $dg('#modalDocumentoExtracto');
        $m.find('[data-fx=propia]').text(formato(suma(propias)));
        $m.find('[data-fx-nota=propia]').text(propias.length ? propias.length + (propias.length === 1 ? ' factura' : ' facturas') : 'Sin pendientes');
        $m.find('[data-fx=total]').text(formato(suma(items)));
        $m.find('[data-fx-nota=total]').text(items.length + (items.length === 1 ? ' factura' : ' facturas') + (numCuentas > 1 ? ' en ' + numCuentas + ' cuentas' : ''));
        $m.find('[data-fx=vencido]').text(formato(suma(vencidas))).toggleClass('mal', vencidas.length > 0);
        $m.find('[data-fx-nota=vencido]').text(nit.plazo ? 'Plazo de ' + nit.plazo + ' días' + (vencidas.length ? ' · ' + vencidas.length + ' vencidas' : '') : 'El nit no tiene plazo');

        $dg('#dg-extracto-cuenta').html(`Abonos con fecha <b>${fechaDocumento().format('DD/MM/YYYY HH:mm')}</b>: las facturas creadas después no se pueden elegir.`
            + (otras.length ? ' Las de otras cuentas entran como líneas nuevas.' : ''));
        $dg('#documentoExtractoTable tbody').html(html);
        $dg('#dg-fx-todas').prop('checked', false).prop('disabled', !propias.some((r) => !r.motivo));
        contarElegidas();
        $m.modal('show');
    }

    function pintarNit(nit, textoCombo, cartera) {
        var nombre = nit.nombre || textoCombo || 'Facturas pendientes';
        var datos = [];
        if (nit.numero_documento) datos.push(`<span><i class="fas fa-id-card"></i>${pvTexto((nit.tipo_documento ? nit.tipo_documento + ' ' : '') + nit.numero_documento + (nit.digito_verificacion !== null && nit.digito_verificacion !== undefined && nit.digito_verificacion !== '' ? '-' + nit.digito_verificacion : ''))}</span>`);
        if (nit.nombre_comercial && nit.nombre_comercial !== nombre) datos.push(`<span><i class="fas fa-store"></i>${pvTexto(nit.nombre_comercial)}</span>`);
        if (nit.ciudad) datos.push(`<span><i class="fas fa-map-marker-alt"></i>${pvTexto(nit.ciudad)}</span>`);
        if (nit.telefono) datos.push(`<span><i class="fas fa-phone"></i>${pvTexto(nit.telefono)}</span>`);
        if (nit.email) datos.push(`<span><i class="fas fa-envelope"></i>${pvTexto(nit.email)}</span>`);
        if (nit.inactivo) datos.push('<span class="pv-sello mal">Nit inactivo</span>');

        // Condiciones de crédito: plazo y cupo (con lo que queda libre según su cartera)
        var plazo = parseInt(nit.plazo) || 0, cupo = parseFloat(nit.cupo) || 0;
        var condiciones = [`<div class="dg-fx-cond"><small>Plazo</small><b>${plazo ? plazo + (plazo === 1 ? ' día' : ' días') : 'Contado'}</b><span>${plazo ? 'para pagar' : 'sin plazo'}</span></div>`];
        if (cupo) {
            var usado = Math.max(0, Number(cartera) || 0), libre = centavos(cupo - usado);
            condiciones.push(`<div class="dg-fx-cond${libre < 0 ? ' mal' : ''}"><small>Cupo</small><b>${formato(cupo)}</b><span>${libre < 0 ? 'Excedido en ' + formato(-libre) : 'Disponible ' + formato(libre)}</span></div>`);
        } else {
            condiciones.push('<div class="dg-fx-cond"><small>Cupo</small><b>Sin cupo</b><span>no asignado</span></div>');
        }

        $dg('#dg-fx-avatar').html(typeof avatarNit === 'function' ? avatarNit(nombre, nit.logo_nit, 'grande', typeof inicialesNit === 'function' ? inicialesNit(nit) : null) : '');
        $dg('#dg-fx-condiciones').html(condiciones.join(''));
        $dg('#modal-title-documento-extracto').text(nombre);
        $dg('#dg-fx-datos').html(datos.join(''));
    }

    var marcadas = () => $dg('#documentoExtractoTable tr.fx.marcada').map((i, tr) => Number(tr.dataset.fx)).get();

    function marcar(tr, si) {
        if (!tr || tr.classList.contains('bloqueada')) return;
        $(tr).toggleClass('marcada', si).find('input').prop('checked', si);
        contarElegidas();
    }

    function contarElegidas() {
        var elegidas = marcadas().map((i) => modalFacturas.items[i]);
        var total = centavos(elegidas.reduce((s, r) => s + r.disponible, 0)), n = elegidas.length;
        var $m = $dg('#modalDocumentoExtracto');
        $m.find('[data-fx=elegido]').text(formato(total)).toggleClass('ok', n > 0);
        $m.find('[data-fx-nota=elegido]').text(n ? n + (n === 1 ? ' factura' : ' facturas') : 'Marca las facturas a abonar');
        $dg('#dg-fx-abonar').prop('disabled', !n).find('span').text(n ? 'Abonar ' + n + (n === 1 ? ' factura' : ' facturas') + ' · ' + formato(total) : 'Elige las facturas');
    }

    /** Lo que las demás líneas le cambian a cada factura del mismo nit (en el sentido de la cuenta: + causa, - abona). */
    function pagosEnCaptura(fila) {
        var nit = celda(fila, 'nit').val(), pagos = {};
        lineas().forEach((otra) => {
            if (otra.id === fila.id || !otra.cuenta || celda(otra, 'nit').val() != nit || !texto(otra, 'factura')) return;
            var clave = [otra.cuenta.id, texto(otra, 'factura')].join('|');
            var causa = ladoDe(otra.cuenta.naturaleza_origen ?? otra.cuenta.naturaleza_cuenta);
            var p = pagos[clave] ||= { neto: 0, lineas: [] };
            p.neto += valor(otra, causa) - valor(otra, otroLado(causa));
            p.lineas.push(numeroLinea(otra));
        });
        return pagos;
    }

    /**
     * La primera de la misma cuenta va en la línea; las demás, y las de otras cuentas, como líneas nuevas debajo.
     * Todas quedan con su concepto. Con varias facturas el cursor baja a una línea vacía al final para la contrapartida;
     * con una sola se queda en el valor, por si el abono es parcial.
     */
    function abonarFacturas(indices) {
        var fila = filas.get(facturaDe);
        var elegidas = indices.map((i) => modalFacturas.items[i]).filter((r) => r && !r.motivo);
        if (!fila || !elegidas.length) return;

        var nit = { id: celda(fila, 'nit').val(), text: celda(fila, 'nit').find('option:selected').text() };
        var cecos = celda(fila, 'cecos').val() ? { id: celda(fila, 'cecos').val(), text: celda(fila, 'cecos').find('option:selected').text() } : null;
        var propias = elegidas.filter((r) => r.propia), nuevas = propias.slice(1).concat(elegidas.filter((r) => !r.propia));
        var conceptoBase = tipo === OTROS ? texto(fila, 'concepto') : ''; // en las notas, el que ya escribieron manda

        if (propias.length) enfocar = { fila: fila.id, campo: ponerFactura(fila, propias[0], conceptoBase) };
        if (nuevas.length) {
            var creadas = agregarLineas(nuevas.map((r) => ({
                cuenta: { ...r.cuenta },
                nit: nit,
                cecos: Number(r.cuenta.exige_centro_costos) ? cecos : null,
                concepto: '',
            })), fila.$tr);
            creadas.forEach((nueva, i) => {
                var lado = ponerFactura(nueva, nuevas[i], conceptoBase);
                if (!enfocar) enfocar = { fila: nueva.id, campo: lado };
            });
            agregarToast('info', 'Facturas agregadas', (nuevas.length === 1 ? 'Se agregó una línea' : 'Se agregaron ' + nuevas.length + ' líneas') + ' debajo de la línea ' + numeroLinea(fila) + '.', true);
        }
        if (elegidas.length > 1) {
            var ultima = lineas().pop();
            if (!ultima || ultima.cuenta) ultima = agregarLineas([{}])[0];
            enfocar = { fila: ultima.id, campo: 'cuenta' };
        }
        $dg('#modalDocumentoExtracto').modal('hide');
        revisar();
    }

    /** Pone la factura en la línea con su saldo al lado del abono y su concepto; devuelve ese lado. */
    function ponerFactura(fila, r, conceptoBase) {
        // El abono va al lado contrario de la cuenta: 1305 débito se abona al crédito
        var lado = ladoDe(fila.cuenta.naturaleza_origen);
        if (r.signo > 0) lado = otroLado(lado);
        var numero = r.f.documento_referencia;

        olvidarFactura(fila);
        fila.elegida = true;
        fila.maximo = r.disponible;
        fila.fechaFactura = r.f.fecha_factura;
        celda(fila, 'factura').val(numero).addClass('ok');
        celda(fila, lado).val(monto(fila.maximo));
        celda(fila, otroLado(lado)).val('');
        if (!celda(fila, 'concepto').prop('disabled')) {
            celda(fila, 'concepto').val(conceptoBase || (celda(fila, 'nit').find('option:selected').text() + ' - FACTURA: ' + numero).toUpperCase());
        }
        return lado;
    }

    /** El abono no pasa del saldo de la factura elegida. */
    function limitarAbono(fila, lado) {
        if (fila.maximo === null || valor(fila, lado) <= fila.maximo) return;
        celda(fila, lado).val(monto(fila.maximo));
        agregarToast('info', 'Abono ajustado', 'El saldo de la factura ' + texto(fila, 'factura') + ' es ' + formato(fila.maximo) + '.', true);
        revisar();
    }

    /* ---------- Totales, línea activa y avisos ---------- */

    function totales() {
        var debito = 0, credito = 0;
        lineas().forEach((fila) => { debito += valor(fila, 'debito'); credito += valor(fila, 'credito'); });
        debito = centavos(debito); credito = centavos(credito);
        return { debito: debito, credito: credito, diferencia: centavos(debito - credito) };
    }

    /** La línea que recibe el cuadre: la activa si no tiene valor; si no, la última con cuenta y sin valor. */
    function lineaParaCuadrar() {
        var libres = lineas().filter((f) => f.cuenta && !valor(f, 'debito') && !valor(f, 'credito'));
        return libres.find((f) => f.id === activa) || libres.pop() || null;
    }

    function pintarTotales() {
        var t = totales(), hay = t.debito > 0 || t.credito > 0, cuadrado = t.diferencia === 0;
        $dg('#general_debito').text(formato(t.debito));
        $dg('#general_credito').text(formato(t.credito));
        $dg('#general_diferencia').text(formato(Math.abs(t.diferencia))).parent().toggleClass('mal', !cuadrado).toggleClass('ok', hay && cuadrado);

        var lado = t.diferencia > 0 ? 'crédito' : 'débito', destino = !cuadrado && estado === 'captura' ? lineaParaCuadrar() : null;
        $dg('#dg-cuadrar').toggle(!!destino).attr('title', destino ? 'Poner ' + formato(Math.abs(t.diferencia)) + ' al ' + lado + ' en la línea ' + numeroLinea(destino) : '')
            .find('span').text('Cuadrar al ' + lado);

        var sellos = estado === 'inicio' || estado === 'cargando' ? '<span class="pv-sello">Sin iniciar</span>'
            : `<span class="pv-sello">${editando ? 'Editando' : 'Nuevo'}</span>`
                + (!hay ? '' : cuadrado ? '<span class="pv-sello ok"><i class="fas fa-check"></i> Cuadrado</span>' : `<span class="pv-sello mal">Falta ${lado}</span>`);
        $dg('#dg-estado').html(sellos);
        return t;
    }

    function pintarLineaActiva() {
        var fila = filas.get(activa), $ver = $dg('#dg-ver');
        if (!fila || !fila.cuenta) return $ver.empty();

        var c = fila.cuenta, partes = [`<b>Línea ${numeroLinea(fila)}</b>`];
        partes.push(`<span>${pvTexto(c.cuenta)} · ${pvTexto(c.nombre)}</span>`);
        var nit = celda(fila, 'nit').val();
        if (nit) partes.push(`<span>${pvTexto(celda(fila, 'nit').find('option:selected').text().replace(/\s+-\s*$/, ''))}</span>`);
        partes.push(`<span class="pv-sello">Naturaleza ${ladoDe(c.naturaleza_origen ?? c.naturaleza_cuenta) === 'debito' ? 'débito' : 'crédito'}</span>`);
        if (fila.maximo !== null) partes.push(`<span class="pv-sello ok">Saldo de la factura: ${formato(fila.maximo)}</span>`);
        else if (fila.pendientes === 0) partes.push('<span class="pv-sello">Sin facturas pendientes</span>');
        else if (fila.pendientes) partes.push(`<button type="button" class="pv-btn chico" data-buscar-factura>${fila.pendientes} ${fila.pendientes === 1 ? 'factura pendiente' : 'facturas pendientes'}</button>`);
        $ver.html(partes.join(''));
    }

    /** bloquea: el servidor lo rechaza o perdería datos, así que no se graba. */
    function calcularAvisos(incluirActiva) {
        var avisos = [], grupos = {};
        var anotar = (clave, nivel, textoAviso, fila, campo, bloquea) => {
            var g = grupos[clave] ||= { nivel: nivel, texto: textoAviso, lineas: [], bloquea: bloquea };
            g.lineas.push({ fila: fila, campo: campo });
        };
        var repetidas = {};

        lineas().forEach((fila) => {
            var debito = valor(fila, 'debito'), credito = valor(fila, 'credito'), c = fila.cuenta;
            var enCurso = fila.id === activa && !incluirActiva; // la línea que se está llenando no se regaña
            if (!c) {
                if (debito || credito) anotar('sin_cuenta', 'mal', 'Tiene valor pero le falta la cuenta', fila, 'cuenta', true);
                return;
            }
            if (debito && credito) anotar('dos_lados', 'mal', 'Tiene débito y crédito a la vez: deja uno solo', fila, 'debito', true);
            if (enCurso) return;

            if (!debito && !credito) return anotar('sin_valor', 'ojo', 'Sin valor: no se graba', fila, ladoEsperado(fila));
            if (Number(c.exige_nit) && !celda(fila, 'nit').val()) anotar('nit', 'mal', 'La cuenta exige nit y no lo tiene', fila, 'nit', true);
            if (Number(c.exige_centro_costos) && !celda(fila, 'cecos').val()) anotar('cecos', 'mal', 'La cuenta exige centro de costos y no lo tiene', fila, 'cecos', true);
            if (Number(c.exige_documento_referencia) && !texto(fila, 'factura')) anotar('factura', 'mal', 'La cuenta exige número de factura o documento y no lo tiene', fila, 'factura', true);
            if (fila.elegida && fila.fechaFactura && moment(fila.fechaFactura).isAfter(fechaDocumento())) {
                anotar('antes_de_factura', 'mal', 'Le abona a una factura creada después de la fecha del documento: cambia la fecha o la factura', fila, 'factura', true);
            }
            if (fila.existe) anotar('existe', 'ojo', 'Ese número de factura ya existe para el nit y la cuenta', fila, 'factura');

            var esperada = c.naturaleza_cuenta;
            if (tipo !== OTROS && esperada !== null && esperada !== undefined && (debito ? DEBITO : CREDITO) !== Number(esperada)) {
                anotar('lado_' + esperada, 'ojo', 'En este comprobante la cuenta suele ir al ' + (Number(esperada) === CREDITO ? 'crédito' : 'débito') + ', revisa el lado', fila, debito ? 'debito' : 'credito');
            }

            var clave = [c.id, celda(fila, 'nit').val(), celda(fila, 'cecos').val(), texto(fila, 'factura'), debito, credito, texto(fila, 'concepto')].join('|');
            if (repetidas[clave]) anotar('repetida', 'ojo', 'Es igual a otra línea: misma cuenta, nit, factura, valor y concepto', fila, 'cuenta');
            repetidas[clave] = true;
        });

        if (fechaCerrada()) avisos.push({ nivel: 'mal', bloquea: true, texto: 'La fecha está en un período cerrado (hasta el ' + moment(configDocumentoGeneral.cierre).format('DD/MM/YYYY') + '): no se puede grabar.' });
        else if (moment($dg('#fecha_manual_documento').val()).isAfter(moment().endOf('day'))) avisos.push({ nivel: 'ojo', texto: 'La fecha del documento está en el futuro.' });
        else if (!editando && moment($dg('#fecha_manual_documento').val()).year() !== moment().year()) avisos.push({ nivel: 'ojo', texto: 'La fecha del documento es de otro año: ' + moment($dg('#fecha_manual_documento').val()).format('YYYY') + '.' });

        var numero = Number($dg('#consecutivo').val());
        if (!editando && sugerido && numero > Number(sugerido)) avisos.push({ nivel: 'info', texto: 'El consecutivo salta la numeración: el que sigue es el ' + sugerido + ' y vas a usar el ' + numero + '.' });

        return avisosServidor.concat(avisos, Object.values(grupos))
            .sort((a, b) => ['mal', 'ojo', 'info'].indexOf(a.nivel) - ['mal', 'ojo', 'info'].indexOf(b.nivel));
    }

    function pintarAvisos(avisos) {
        var iconos = { mal: 'fa-times-circle', ojo: 'fa-exclamation-triangle', info: 'fa-info-circle' };
        $dg('#documentoReferenciaTable td.falta').removeClass('falta');

        var html = avisos.map((a) => {
            (a.nivel === 'mal' ? a.lineas || [] : []).forEach((l) => celda(l.fila, l.campo).closest('td').addClass('falta'));
            var chips = (a.lineas || []).slice(0, 8).map((l) => `<button type="button" data-ir="${l.fila.id}" data-ir-campo="${l.campo}" title="Ir a la línea">Línea ${numeroLinea(l.fila)}${l.fila.cuenta ? ' · ' + pvTexto(l.fila.cuenta.cuenta) : ''}</button>`).join('');
            if ((a.lineas || []).length > 8) chips += `<span>y ${a.lineas.length - 8} más</span>`;
            return `<div class="${a.nivel === 'ojo' ? '' : a.nivel}"><i class="fas ${iconos[a.nivel]}"></i><span>${pvTexto(a.texto)}${chips ? `<span class="pv-muestra">${chips}</span>` : ''}</span></div>`;
        });
        $dg('#dg-avisos').html(html.join(''));
    }

    function revisar() {
        clearTimeout(temporizador);
        var t = pintarTotales();
        pintarLineaActiva();
        temporizador = setTimeout(() => {
            if (estado === 'inicio' || estado === 'cargando') return $dg('#dg-avisos').empty();
            var avisos = calcularAvisos(revisarTodo);
            pintarAvisos(avisos);
            var pendientes = calcularAvisos(true); // con la línea que se está llenando
            if (!pendientes.length && t.debito > 0 && t.diferencia === 0) $dg('#dg-avisos').html('<div class="ok"><i class="fas fa-check-circle"></i> Documento cuadrado y completo, listo para grabar.</div>');
            var listo = t.debito > 0 && t.diferencia === 0 && !pendientes.some((a) => a.bloquea);
            $dg('#crearCapturaDocumentos').toggleClass('principal listo', listo)
                .prop('disabled', !(t.debito > 0 || t.credito > 0))
                .attr('title', listo ? '' : t.diferencia ? 'El documento está descuadrado' : 'Revisa los avisos');
        }, 120);
    }

    /* ---------- Grabar ---------- */

    function documentosParaGrabar() {
        return lineas().filter((f) => valor(f, 'debito') || valor(f, 'credito')).map((f) => ({
            id_cuenta: f.cuenta ? parseInt(f.cuenta.id) : '',
            id_nit: parseInt(celda(f, 'nit').val()) || '',
            id_centro_costos: parseInt(celda(f, 'cecos').val()) || '',
            documento_referencia: texto(f, 'factura'),
            debito: valor(f, 'debito'),
            credito: valor(f, 'credito'),
            concepto: texto(f, 'concepto'),
            crear_documento: !f.elegida,
        }));
    }

    function grabar(preguntar) {
        if (estado !== 'captura') return;
        var t = totales();

        if (!t.debito && !t.credito) return agregarToast('warning', 'Nada para grabar', 'Agrega al menos una línea con cuenta y valor.', true);

        var avisos = calcularAvisos(true), bloqueo = avisos.find((a) => a.bloquea);
        if (bloqueo) {
            revisarTodo = true;
            pintarAvisos(avisos);
            agregarToast('warning', 'Falta corregir', pvTexto(bloqueo.texto) + (bloqueo.lineas ? ': línea ' + bloqueo.lineas.map((l) => numeroLinea(l.fila)).slice(0, 8).join(', ') : ''), true, 5000);
            if (bloqueo.lineas) irALinea(bloqueo.lineas[0].fila, bloqueo.lineas[0].campo);
            return;
        }
        if (t.diferencia && !configDocumentoGeneral.descuadrados) {
            return agregarToast('warning', 'Documento descuadrado', 'Hay una diferencia de ' + formato(Math.abs(t.diferencia)) + '. Para grabarlo así, activa "Capturar documentos descuadrados" en Configuración > Empresa.', false);
        }
        // Un documento descuadrado siempre se confirma, aunque se grabe con el teclado
        if (!preguntar && !t.diferencia) return enviar();

        pvConfirmar({
            titulo: t.diferencia ? 'Grabar descuadrado' : editando ? 'Grabar los cambios' : 'Grabar documento',
            texto: t.diferencia
                ? 'El débito y el crédito no son iguales: hay una diferencia de ' + formato(Math.abs(t.diferencia)) + ' que va a quedar en los informes. ¿Grabarlo así?'
                : documentosParaGrabar().length + ' líneas por ' + formato(t.debito) + '.',
            confirmar: 'Grabar',
            icono: t.diferencia ? 'warning' : 'question',
        }).then((si) => { if (si) enviar(); });
    }

    function enviar() {
        if (estado !== 'captura') return;
        var datos = {
            documento: documentosParaGrabar(),
            fecha_manual: moment($dg('#fecha_manual_documento').val()).format('YYYY-MM-DD HH:mm:ss'),
            id_comprobante: $dg('#id_comprobante').val(),
            consecutivo: $dg('#consecutivo').val(),
            editing_documento: editando ? '1' : '0',
            archivos: [], // Portafolio los espera siempre, aunque vengan vacíos
        };
        ponerEstado('grabando', 'Grabando…');

        $.ajax({ url: base_url_erp + 'documentos', method: 'POST', data: JSON.stringify(datos), headers: headers, dataType: 'json' })
            .done((res) => {
                if (!res.success) {
                    ponerEstado('captura');
                    return agregarToast('error', 'No se grabó el documento', arreglarMensajeError(res.message) || 'Error inesperado');
                }
                agregarToast('exito', editando ? 'Documento actualizado' : 'Documento grabado', 'Consecutivo ' + pvTexto(datos.consecutivo) + ' por ' + formato(datos.documento.reduce((s, d) => s + d.debito, 0)) + '.', true);
                limpiarCaptura();
                $dg('#fecha_manual_documento').val(moment().format('YYYY-MM-DDTHH:mm'));
                consecutivoSiguiente();
                cargarResumen(true);
                setTimeout(() => $dg('#id_comprobante').prop('disabled', false).select2('open'), 10);
            })
            .fail((err) => {
                ponerEstado('captura');
                agregarToast('error', 'No se grabó el documento', mensajeError(err, 'Revisa la conexión e intenta de nuevo; las líneas siguen aquí.'));
            });
    }

    function mensajeError(err, porDefecto) {
        return arreglarMensajeError(err && err.responseJSON && err.responseJSON.message) || porDefecto;
    }

    function limpiarCaptura() {
        peticion++;
        filas.clear();
        $dg('#documentoReferenciaTable .select2-hidden-accessible').select2('destroy');
        $dg('#documentoReferenciaTable tbody').empty();
        activa = null; editando = false; revisarTodo = false; avisosServidor = []; facturaDe = null; combo = null; modalFacturas = null; enfocar = null; fechaOriginal = null;
        ponerEstado('inicio');
    }

    function cancelar() {
        var hay = lineas().filter((f) => f.cuenta).length;
        var listo = () => {
            limpiarCaptura();
            sugerido = null;
            $dg('#consecutivo').val('');
            $dg('#id_comprobante').val(null).trigger('change');
            cargarResumen();
        };
        if (!hay) return listo();
        pvConfirmar({
            titulo: 'Descartar la captura',
            texto: editando ? 'El documento queda como estaba; se pierden los cambios que hiciste.' : 'Se pierden ' + (hay === 1 ? 'la línea capturada.' : 'las ' + hay + ' líneas capturadas.'),
            confirmar: 'Descartar', cancelar: 'Seguir capturando', peligro: true,
        }).then((si) => { if (si) listo(); });
    }

    /* ---------- Eventos ---------- */

    var V = '#containner-documentogeneral ';
    var filaDe = (el) => filas.get(Number($(el).closest('tr').data('id')));

    function irALinea(fila, campo) {
        if (!fila) return;
        fila.$tr[0].scrollIntoView({ block: 'nearest' });
        activar(fila);
        var $campo = celda(fila, campo);
        if ($campo.is('select')) setTimeout(() => abrirCombo($campo), 60);
        else setTimeout(() => $campo.trigger('focus').trigger('select'), 60);
    }

    $(document)
        .on('click', V + '#iniciarCapturaDocumentos', iniciarCaptura)
        .on('click', V + '#agregarDocumentos', nuevaLinea)
        .on('click', V + '#cancelarCapturaDocumentos', cancelar)
        .on('click', V + '#crearCapturaDocumentos', () => grabar(true))
        .on('click', V + '#dg-cuadrar', function () {
            var fila = lineaParaCuadrar(), t = totales();
            if (!fila || !t.diferencia) return;
            var lado = t.diferencia > 0 ? 'credito' : 'debito';
            celda(fila, lado).val(monto(Math.abs(t.diferencia)));
            revisar();
            irALinea(fila, lado);
        })
        .on('click', V + '[data-quitar]', function () { var f = filaDe(this); if (f) quitarLinea(f); })
        .on('click', V + '[data-buscar-factura]', function () { var f = filaDe(this) || filas.get(activa); if (f) buscarFacturas(f, true); })
        .on('click', V + '[data-ir]', function () { irALinea(filas.get(Number(this.dataset.ir)), this.dataset.irCampo); })

        // Encabezado con Enter
        .on('keydown', V + '#fecha_manual_documento', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            irAlConsecutivo = estado === 'cargando';
            if (estado === 'inicio') $dg('#consecutivo').trigger('focus').trigger('select');
        })
        .on('keydown', V + '#consecutivo', (e) => { if (e.key === 'Enter') { e.preventDefault(); iniciarCaptura(); } })
        .on('change', V + '#fecha_manual_documento', () => {
            if (mensual && !editando && (estado === 'inicio' || estado === 'captura')) consecutivoSiguiente();
            else revisar();
            cargarResumen();
        })

        // Línea activa y combos
        .on('focusin', V + '#documentoReferenciaTable tbody tr', function () { activar(filaDe(this)); })
        .on('mousedown', V + 'select.dg-combo:not(.select2-hidden-accessible)', function (e) {
            if (this.disabled) return;
            e.preventDefault();
            activar(filaDe(this));
            abrirCombo($(this));
        })
        .on('focus', V + 'select.dg-combo:not(.select2-hidden-accessible)', function () {
            prepararCombo($(this));
            $(this).next('.select2-container').find('.select2-selection').trigger('focus');
        })
        .on('select2:open', V + 'select.dg-combo', function () {
            combo = { campo: $(this).data('campo'), avanzar: false, grabar: false, elegida: null, $select: $(this) };
            activar(filaDe(this));
        })
        .on('select2:select', V + 'select.dg-combo', function (e) {
            if (!combo) return;
            combo.avanzar = true;
            combo.elegida = e.params.data;
        })
        .on('select2:close', V + 'select.dg-combo', alCerrarCombo)

        // Montos
        .on('input', V + '[data-campo=debito], ' + V + '[data-campo=credito]', function () {
            var fila = filaDe(this), lado = this.dataset.campo;
            formatCurrency($(this));
            if (valor(fila, lado)) celda(fila, otroLado(lado)).val(''); // una línea va a un solo lado
            revisar();
        })
        .on('blur', V + '[data-campo=debito], ' + V + '[data-campo=credito]', function () {
            var fila = filaDe(this);
            if (!fila) return;
            this.value = monto(valor(fila, this.dataset.campo));
            limitarAbono(fila, this.dataset.campo);
        })
        .on('focus', V + '#documentoReferenciaTable input', function () { this.select(); })
        .on('keydown', V + '[data-campo=debito], ' + V + '[data-campo=credito]', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            var fila = filaDe(this), lado = this.dataset.campo;
            limitarAbono(fila, lado);
            // Sin valor en este lado pasa al otro; con valor (en cualquiera) sigue
            if (!valor(fila, lado) && !valor(fila, otroLado(lado))) return ir(fila, otroLado(lado));
            avanzar(fila, 'valor');
        })

        // Factura y concepto
        .on('input', V + '[data-campo=factura], ' + V + '[data-campo=concepto]', function () {
            var desde = this.selectionStart, hasta = this.selectionEnd;
            this.value = this.value.toUpperCase();
            this.setSelectionRange(desde, hasta);
            if (this.dataset.campo === 'factura') olvidarFactura(filaDe(this));
            revisar();
        })
        .on('keydown', V + '[data-campo=factura]', function (e) { if (e.key === 'Enter') { e.preventDefault(); validarFactura(filaDe(this)); } })
        .on('keydown', V + '[data-campo=concepto]', function (e) { if (e.key === 'Enter') { e.preventDefault(); terminarLinea(); } })

        // Facturas pendientes
        .on('click', V + '#documentoExtractoTable tr.fx:not(.bloqueada)', function (e) {
            if (e.target.type !== 'checkbox') marcar(this, !this.classList.contains('marcada'));
        })
        .on('change', V + '#documentoExtractoTable tr.fx input', function () { marcar(this.closest('tr'), this.checked); })
        .on('dblclick', V + '#documentoExtractoTable tr.fx:not(.bloqueada)', function () {
            marcar(this, true);
            abonarFacturas(marcadas());
        })
        .on('change', V + '#dg-fx-todas', function () {
            var si = this.checked;
            modalFacturas.items.forEach((r, i) => { if (r.propia) marcar($dg('#documentoExtractoTable tr[data-fx=' + i + ']')[0], si); });
        })
        .on('click', V + '#dg-fx-abonar', () => abonarFacturas(marcadas()))
        .on('keydown', V + '#documentoExtractoTable tr.fx', function (e) {
            var $libres = $dg('#documentoExtractoTable tr.fx:not(.bloqueada)');
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                $libres.eq(Math.min(Math.max($libres.index(this) + (e.key === 'ArrowDown' ? 1 : -1), 0), $libres.length - 1)).trigger('focus');
            } else if (e.key === ' ') {
                e.preventDefault();
                marcar(this, !this.classList.contains('marcada'));
            } else if (e.key === 'Enter') {
                e.preventDefault();
                // Sin nada marcado, Enter abona la factura en la que está
                if (!marcadas().length) marcar(this, true);
                abonarFacturas(marcadas());
            }
        })
        .on('shown.bs.modal', V + '#modalDocumentoExtracto', () => {
            var $primera = $dg('#documentoExtractoTable tr.fx:not(.bloqueada)').first();
            ($primera.length ? $primera : $dg('#modalDocumentoExtracto [data-bs-dismiss]').last()).trigger('focus');
        })
        .on('hidden.bs.modal', V + '#modalDocumentoExtracto', function () {
            var destino = enfocar ? filas.get(enfocar.fila) : filas.get(facturaDe);
            var campo = enfocar ? enfocar.campo : 'factura';
            facturaDe = null; enfocar = null; modalFacturas = null;
            if (destino) irALinea(destino, campo);
        })

        ;

    // Teclas del buscador abierto. En captura, para leerlas antes de que select2 lo cierre
    document.addEventListener('keydown', function (e) {
        if (!combo || !e.target.classList || !e.target.classList.contains('select2-search__field')) return;

        if (e.key === 'Enter') {
            if (combo.grabar) {
                e.preventDefault(); e.stopPropagation();
                combo.$select.select2('close');
                return grabar(false);
            }
            combo.avanzar = true;
            // Enter sin buscar nada: deja lo que ya tenía
            if (!e.target.value && combo.$select.val() && combo.campo !== 'cecos') {
                e.preventDefault(); e.stopPropagation();
                combo.$select.select2('close');
            }
            return;
        }
        combo.avanzar = false;
        combo.grabar = combo.campo === 'cuenta' && e.code === 'Numpad0' && !e.target.value;
    }, true);
})();

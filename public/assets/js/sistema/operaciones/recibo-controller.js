/* ============================================================
   Captura de recibos de caja (la misma de Portafolio ERP).
   Todo se pide a Portafolio por el puente de Máximo (base_url_erp): la llave de la empresa no llega al navegador.
   Al elegir el inmueble o propietario se cargan sus facturas. Lo recibido se escribe factura por factura o en "Total recibido",
   que se reparte desde la más vieja; lo que sobra queda como anticipo.
   Con el permiso de editar, escribir un consecutivo y presionar Enter abre ese recibo.
   ============================================================ */
(function (window, $) {
    'use strict';

    const TIPO_ANTICIPO_CLIENTES = 8;
    const AUTO = ['', 'CANCELO DEUDA', 'ABONO DEUDA', 'ANTICIPO RECIBO'];
    const MENSAJE_INICIAL = '<i class="fas fa-file-invoice-dollar"></i>Elige el inmueble o propietario para ver lo que debe.';

    const estado = {};
    const formato = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const pesos = (n) => formato.format(Math.abs(n) < 0.005 ? 0 : n);
    const redondo = (n) => Math.round((Number(n) + Number.EPSILON) * 100) / 100;
    const numero = (v) => Math.max(0, redondo(stringToNumberFloat(v)));
    const elemento = (id) => document.getElementById(id);
    const pvTexto = window.pvTexto || ((v) => $('<i>').text(v == null ? '' : v).html().replace(/"/g, '&quot;'));

    function limpiarEstado() {
        Object.assign(estado, {
            filas: [], formasPago: estado.formasPago || [], anticipos: [], edit: null, sugerido: null,
            cargado: false, bloqueado: false, guardando: false, turno: 0, turnoConsecutivo: 0,
        });
    }

    function error(err, titulo) {
        if (err && err.statusText === 'abort') return;
        const mensaje = err?.responseJSON?.message || 'No hay conexión con el servidor. Intenta de nuevo.';
        agregarToast('error', titulo, arreglarMensajeError(mensaje));
    }

    const api = (ruta, metodo, data) => $.ajax({
        url: base_url_erp + ruta,
        method: metodo,
        headers: headers,
        dataType: 'json',
        data: metodo === 'GET' ? data : JSON.stringify(data),
    });

    /* ---------- Cálculo ---------- */

    const deudas = () => estado.filas.filter((f) => f.cuenta_recibo);
    const anticipoDisponible = (idCuenta) => estado.anticipos.find((a) => a.id_cuenta == idCuenta)?.saldo || 0;
    const esCruce = (forma) => forma.cuenta.tipos_cuenta.some((t) => t.id_tipo_cuenta == TIPO_ANTICIPO_CLIENTES);
    const suma = (lista, campo) => redondo(lista.reduce((total, x) => total + Number(x[campo] || 0), 0));

    function totales() {
        const debe = suma(deudas(), 'saldo');
        const abono = suma(deudas(), 'valor');
        const anticipo = suma(estado.filas.filter((f) => !f.cuenta_recibo), 'valor');
        const recibe = redondo(abono + anticipo);
        const pagado = suma(estado.formasPago, 'valor');
        return { debe, abono, anticipo, recibe, pagado, falta: redondo(recibe - pagado) };
    }

    function ponerValor(fila, valor) {
        valor = numero(valor);
        fila.valor = fila.cuenta_recibo ? Math.min(valor, Number(fila.saldo)) : valor;

        // El concepto propio se respeta; el automático cambia con el valor
        if (AUTO.includes((fila.concepto || '').trim())) {
            if (!fila.valor) fila.concepto = '';
            else if (!fila.cuenta_recibo) fila.concepto = 'ANTICIPO RECIBO';
            else fila.concepto = fila.valor >= Number(fila.saldo) ? 'CANCELO DEUDA' : 'ABONO DEUDA';
        }
        pintarFila(fila);
    }

    /** Desde la factura más vieja; lo que sobra va al anticipo. */
    function repartir(total) {
        const pedido = numero(total);
        let resta = pedido;

        deudas().forEach((fila) => {
            const valor = Math.min(resta, Number(fila.saldo));
            ponerValor(fila, valor);
            resta = redondo(resta - valor);
        });

        estado.filas.filter((f) => !f.cuenta_recibo).forEach((fila) => {
            ponerValor(fila, resta);
            resta = 0;
        });

        if (resta > 0) {
            agregarToast('warning', 'Recibe más de lo que debe', `Solo se repartieron ${pesos(pedido - resta)}: no hay una cuenta de anticipos para los ${pesos(resta)} que sobran.`);
        }
        // Lo ya pagado no alcanza a quedar bien: se vuelve a escribir
        if (totales().falta < 0) estado.formasPago.forEach((forma) => { forma.valor = 0; });
        refrescar();
    }

    /* ---------- Pintar ---------- */

    function htmlFila(f) {
        const deshabilitado = estado.bloqueado ? 'disabled' : '';
        const cuenta = `${f.codigo_cuenta} - ${f.nombre_cuenta}`;
        const valor = `<input type="text" inputmode="decimal" data-type="currency" class="form-control rc-num v-valor" autocomplete="off" aria-label="Valor recibido" ${deshabilitado}>`;
        const concepto = `<input type="text" class="form-control v-concepto" maxlength="600" placeholder="Sin observación" aria-label="Concepto" ${deshabilitado}>`;

        if (!f.cuenta_recibo) {
            return `<tr data-fila="${f.id}" class="anticipo">
                <td><input type="text" class="form-control v-referencia" maxlength="20" autocomplete="off" aria-label="Referencia del anticipo" title="Referencia con la que queda el anticipo" ${deshabilitado}></td>
                <td title="${pvTexto(cuenta)}"><span class="rc-anticipo-nombre">Anticipo</span> · ${pvTexto(cuenta)}</td>
                <td colspan="3" class="pv-gris">Lo que recibes de más</td>
                <td class="rc-valor">${valor}</td><td></td><td>${concepto}</td></tr>`;
        }

        const mora = f.mora > 0
            ? `<span class="pv-sello ${f.mora > 30 ? 'mal' : 'ojo'}" title="Venció hace ${f.mora} días (plazo de ${Number(f.plazo) || 0})">${f.mora} ${f.mora === 1 ? 'día' : 'días'}</span>`
            : '<span class="pv-gris">Al día</span>';

        return `<tr data-fila="${f.id}">
            <td title="${pvTexto(f.documento_referencia || '')}">${pvTexto(f.documento_referencia || 'Sin factura')}</td>
            <td class="pv-gris" title="${pvTexto(cuenta)}">${pvTexto(cuenta)}</td>
            <td>${pvTexto(f.fecha_manual)}</td>
            <td>${mora}</td>
            <td class="der">${pesos(f.saldo)}</td>
            <td class="rc-valor">${valor}</td>
            <td class="der v-nuevo"></td>
            <td>${concepto}</td></tr>`;
    }

    function pintarFila(f) {
        const $tr = $(`#reciboTable tr[data-fila="${f.id}"]`);
        $tr.toggleClass('con-valor', f.valor > 0);
        $tr.find('.v-valor').val(f.valor ? pesos(f.valor) : '0');
        $tr.find('.v-concepto').val(f.concepto || '');
        $tr.find('.v-referencia').val(f.documento_referencia || '');
        $tr.find('.v-nuevo').text(f.cuenta_recibo ? pesos(f.saldo - f.valor) : '');
    }

    function pintarFilas() {
        $('#reciboTable tbody').html(estado.filas.map(htmlFila).join(''));
        estado.filas.forEach(pintarFila);

        const vencido = deudas().filter((f) => f.mora > 0);
        const n = deudas().length;
        $('#resumenRecibo').text(!estado.cargado ? '' : !n ? 'No debe nada'
            : `${n} ${n === 1 ? 'factura' : 'facturas'}${vencido.length ? ` · ${pesos(suma(vencido, 'saldo'))} en mora` : ''}`);
        $('#vacioRecibo').html(!estado.cargado ? MENSAJE_INICIAL : '<i class="fas fa-check-circle"></i>No tiene facturas por cobrar.');
    }

    function pintarAvisos(avisos) {
        const icono = { mal: 'fa-circle-exclamation', ojo: 'fa-triangle-exclamation', info: 'fa-circle-info' };
        $('#avisosRecibo').html((avisos || []).map((a) => {
            const mas = a.total - a.muestra.length;
            const muestra = a.muestra.map((m) => `<span title="${pvTexto(m.cuenta)}">${pvTexto(m.documento)} · ${pesos(m.saldo)}</span>`).join('') + (mas > 0 ? `<span>y ${mas} más</span>` : '');
            return `<div class="${a.tipo}"><i class="fas ${icono[a.tipo] || icono.ojo}"></i><span>${pvTexto(a.texto)}${muestra ? `<span class="pv-muestra">${muestra}</span>` : ''}</span></div>`;
        }).join(''));
    }

    /** En recibos la cuenta de la forma de pago va al débito; en crédito es un error (los cruces de anticipos no se revisan). */
    const errorPagoRecibo = (forma) => !esCruce(forma) && Number(forma.cuenta.naturaleza_ingresos) === 1;

    function pintarFormasPago() {
        const vacio = !estado.formasPagoListas ? '' : `<div class="vc-sin-pagos"><i class="fas fa-triangle-exclamation"></i><span><b>No hay formas de pago para recibos.</b> Aparecen las que tienen una cuenta de caja o bancos (o de anticipos de clientes) con naturaleza en ingresos. Revísalo en Formas de pago y en el plan de cuentas${typeof base_url_erp === 'undefined' ? '' : ' de Portafolio ERP'}.</span></div>`;
        $('#reciboFormaPago').html(estado.formasPago.map((forma) => `<div class="vc-ficha">
                ${pvFichaPago(forma.id, forma.nombre, esCruce(forma), errorPagoRecibo(forma))}
                <input type="text" inputmode="decimal" data-type="currency" class="form-control rc-num v-pago" id="recibo_forma_pago_${forma.id}" data-id="${forma.id}" value="0" autocomplete="off" aria-label="${pvTexto(forma.nombre)}" disabled></div>`).join('') || vacio);
        pvFichasPago({
            fichas: '#reciboFormaPago', aviso: '#avisoPagosRecibo', clave: 'recibo_aviso_pagos_cerrado',
            filas: estado.formasPago, uso: 'ingresos', debe: 'débito', error: errorPagoRecibo, anticipo: esCruce,
            usoTexto: (forma, anticipo) => anticipo ? 'Cruza anticipos del cliente' : 'Recibe el pago',
        });
    }

    function refrescar() {
        const t = totales();
        const debeAnticipos = suma(estado.anticipos, 'saldo');

        const textos = { recibo_saldo: t.debe, recibo_abono: t.abono, recibo_anticipo: t.anticipo, recibo_total: t.debe - t.abono, recibo_recibido: t.recibe, total_pagado_recibo: Math.min(t.pagado, t.recibe), recibo_anticipo_disp: debeAnticipos, total_faltante_recibo: Math.abs(t.falta) };
        Object.entries(textos).forEach(([id, valor]) => { if (elemento(id)) elemento(id).textContent = pesos(valor); });

        $('#recibo_anticipo_view').toggle(t.anticipo > 0);
        $('#verAnticiposRecibo').toggle(debeAnticipos > 0);
        const pago = !t.recibe ? 'vacio' : t.falta > 0 ? 'falta' : t.falta < 0 ? 'sobra' : 'listo';
        $('#total_faltante_recibo_text').html({ vacio: 'Escribe cuánto recibes', falta: 'Falta por pagar', sobra: 'Sobra', listo: '<i class="fas fa-check-circle"></i>Pago completo' }[pago]);
        $('#rc-falta').attr('data-estado', pago);

        if (document.activeElement !== elemento('total_abono_recibo')) $('#total_abono_recibo').val(t.recibe ? pesos(t.recibe) : '0');

        const activo = t.recibe > 0 && !estado.bloqueado && !estado.guardando;
        estado.formasPago.forEach((forma) => {
            const $pago = $('#recibo_forma_pago_' + forma.id);
            $pago.prop('disabled', !activo || (esCruce(forma) && !anticipoDisponible(forma.cuenta.id)));
            if (document.activeElement !== $pago[0]) $pago.val(forma.valor ? pesos(forma.valor) : '0');
        });
        pvMarcarFichas('#reciboFormaPago');

        const listo = activo && t.falta === 0;
        $('#movimientoContableRecibo').prop('disabled', !activo || !t.pagado);
        $('#crearCapturaRecibo').prop('disabled', !listo).toggleClass('principal listo', listo)
            .attr('title', listo ? '' : t.recibe ? 'Completa las formas de pago' : 'Escribe cuánto recibes')
            .html(estado.guardando ? '<i class="fas fa-spinner fa-spin"></i> <span>Grabando…</span>'
                : `<i class="fas ${listo ? 'fa-save' : 'fa-lock'}"></i> <span>${estado.edit ? 'Guardar cambios' : 'Grabar recibo'}</span>`);
    }

    /** Lo que depende de si hay un recibo abierto y no de los valores. */
    function modo() {
        const editando = !!estado.edit;
        $('#id_nit_recibo, #id_comprobante_recibo').prop('disabled', editando);
        $('#documento_referencia_recibo').prop('disabled', editando || !reciboUpdate);
        $('#fecha_manual_recibo').prop('disabled', !reciboFecha);
        $('#total_abono_recibo').prop('disabled', !estado.cargado || estado.bloqueado);
        $('#pagarTodoRecibo').toggle(estado.cargado && !estado.bloqueado && deudas().length > 0);
        $('#cancelarCapturaRecibo').toggle(estado.cargado);
        $('#textoCancelarRecibo').text(editando ? 'Salir sin guardar' : 'Cancelar recibo');
        $('#editandoRecibo').toggle(editando).text(editando ? `Editando el recibo ${estado.edit.consecutivo}` : '');
        $('#textoIniciarRecibo').text(estado.cargado ? 'Actualizar' : 'Cargar recibo');
    }

    function cargando(si) {
        $('#iniciarCapturaRecibo').toggle(!si);
        $('#iniciarCapturaReciboLoading').toggle(si);
    }

    /* ---------- Cargar ---------- */

    const consecutivoEscrito = () => ($('#documento_referencia_recibo').val() || '').trim();
    const esOtroConsecutivo = () => reciboUpdate && !estado.edit && consecutivoEscrito() && consecutivoEscrito() != estado.sugerido;

    /** `abrir`: el usuario pidió el recibo del consecutivo que escribió. */
    function cargar(abrir = false) {
        const idNit = $('#id_nit_recibo').val();
        const idComprobante = $('#id_comprobante_recibo').val();
        const consecutivo = estado.edit ? estado.edit.consecutivo : (abrir && esOtroConsecutivo() ? consecutivoEscrito() : null);

        if (!consecutivo && !idNit) {
            agregarToast('warning', 'Falta el propietario', reciboUpdate ? 'Elige el inmueble o propietario, o escribe el consecutivo del recibo que quieres editar.' : 'Elige el inmueble o propietario del recibo.');
            return;
        }
        if (!idComprobante) {
            agregarToast('warning', 'Falta el comprobante', 'Elige el comprobante del recibo.');
            return;
        }

        const turno = ++estado.turno;
        // Al actualizar se conserva lo que ya se había escrito
        const previas = estado.filas.filter((f) => f.valor > 0);
        cargando(true);

        api('recibos', 'GET', { id_recibo: estado.edit ? estado.edit.id : null, id_nit: idNit, id_comprobante: idComprobante, fecha_manual: $('#fecha_manual_recibo').val(), consecutivo }).done((res) => {
            if (turno !== estado.turno) return;

            const recienAbierto = !!res.edit && !estado.edit;
            if (consecutivo && !res.edit && !idNit) {
                agregarToast('warning', 'No existe', `No hay un recibo con el consecutivo ${consecutivo} en este comprobante.`);
                return;
            }

            estado.edit = res.edit || null;
            estado.cargado = true;
            estado.bloqueado = !!res.errores;
            estado.anticipos = res.anticipos_disponibles || [];
            estado.filas = (res.data || []).filter((f) => f.cuenta_recibo !== 'sin_deuda').map((f) => ({
                ...f,
                valor: Number(f.valor_recibido) || 0,
                referenciaPropia: !!f.documento_referencia,
                documento_referencia: f.documento_referencia || (f.cuenta_recibo ? '' : consecutivoEscrito()),
            }));

            if (recienAbierto) abrirEdicion(res.edit);
            pintarFilas();

            if (!recienAbierto) {
                const misma = (a, b) => a.id_cuenta == b.id_cuenta && !!a.cuenta_recibo === !!b.cuenta_recibo && (!a.cuenta_recibo || a.documento_referencia == b.documento_referencia);
                if (estado.edit) estado.filas.forEach((f) => { if (!previas.some((p) => misma(p, f))) ponerValor(f, 0); });
                previas.forEach((p) => {
                    const fila = estado.filas.find((f) => misma(f, p));
                    if (!fila || estado.bloqueado) return;
                    fila.concepto = p.concepto;
                    if (!fila.cuenta_recibo) Object.assign(fila, { documento_referencia: p.documento_referencia, referenciaPropia: p.referenciaPropia });
                    ponerValor(fila, p.valor);
                });
            }

            pintarAvisos(res.avisos);
            modo();
            refrescar();

            if (!estado.bloqueado) setTimeout(() => $('#total_abono_recibo').focus(), 60);
        }).fail((err) => {
            if (turno === estado.turno) error(err, 'No se pudo cargar');
        }).always(() => {
            if (turno === estado.turno) cargando(false);
        });
    }

    function abrirEdicion(recibo) {
        const nombre = recibo.nit ? `${recibo.nit.numero_documento} - ${recibo.nit.nombre_completo || recibo.nit.razon_social || ''}` : String(recibo.id_nit);
        $('#id_nit_recibo').empty().append(new Option(nombre, recibo.id_nit, true, true)).trigger('change.select2');
        $('#fecha_manual_recibo').val(String(recibo.fecha_manual).replace(' ', 'T').slice(0, 16));

        estado.formasPago.forEach((forma) => {
            forma.valor = suma(recibo.pagos.filter((p) => p.id_forma_pago == forma.id), 'valor');
        });

        const ausente = recibo.pagos.filter((p) => !estado.formasPago.some((forma) => forma.id == p.id_forma_pago));
        if (ausente.length) agregarToast('warning', 'Revisa los pagos', `Este recibo se pagó con una forma de pago que ya no se ofrece (${pesos(suma(ausente, 'valor'))}). Elige otra antes de guardar.`);
    }

    function consecutivoSiguiente() {
        const idComprobante = $('#id_comprobante_recibo').val();
        const fecha = $('#fecha_manual_recibo').val();
        if (!idComprobante || !fecha || estado.edit) return;

        const turno = ++estado.turnoConsecutivo;
        api('consecutivo', 'GET', { id_comprobante: idComprobante, fecha_manual: fecha }).done((res) => {
            // Si el usuario ya escribió uno, no se le cambia
            if (turno !== estado.turnoConsecutivo || estado.edit || esOtroConsecutivo() && estado.sugerido !== null) return;
            estado.sugerido = res.data;
            $('#documento_referencia_recibo').val(res.data);
            estado.filas.filter((f) => !f.cuenta_recibo && !f.referenciaPropia).forEach((f) => {
                f.documento_referencia = String(res.data);
                pintarFila(f);
            });
        }).fail((err) => error(err, 'No se pudo traer el consecutivo'));
    }

    function fechaActual() {
        const ahora = new Date();
        $('#fecha_manual_recibo').val(new Date(ahora - ahora.getTimezoneOffset() * 60000).toISOString().slice(0, 16));
    }

    function vaciarCaptura() {
        const turno = estado.turno + 1;
        limpiarEstado();
        estado.turno = turno; // lo que venga en camino ya no aplica
        estado.formasPago.forEach((forma) => { forma.valor = 0; });
        cargando(false);
        pintarAvisos([]);
        pintarFilas();
        modo();
        refrescar();
    }

    function cancelar() {
        vaciarCaptura();
        $('#id_nit_recibo').val(null).trigger('change.select2');
        $('#documento_referencia_recibo').val('');
        fechaActual();
        modo();
        consecutivoSiguiente();
    }

    /* ---------- Grabar ---------- */

    const movimiento = () => estado.filas.filter((f) => f.valor > 0).map((f) => ({
        id_cuenta: f.id_cuenta,
        documento_referencia: f.documento_referencia,
        concepto: f.concepto,
        cuenta_recibo: f.cuenta_recibo,
        saldo: f.saldo,
        valor_recibido: f.valor,
    }));

    const pagos = () => estado.formasPago.filter((forma) => forma.valor > 0).map((forma) => ({ id: forma.id, valor: forma.valor }));

    function guardar() {
        const t = totales();
        if (estado.guardando || estado.bloqueado || !t.recibe || t.falta !== 0) return;

        const editando = !!estado.edit;
        if (!editando && !consecutivoEscrito()) {
            agregarToast('warning', 'Falta el consecutivo', 'Todavía no llega el número del recibo. Vuelve a grabar en un momento.');
            consecutivoSiguiente();
            return;
        }

        estado.guardando = true;
        refrescar();

        api('recibos', 'POST', {
            id_recibo: editando ? estado.edit.id : null,
            id_nit: $('#id_nit_recibo').val(),
            id_comprobante: $('#id_comprobante_recibo').val(),
            fecha_manual: $('#fecha_manual_recibo').val().replace('T', ' ').slice(0, 16) + ':00',
            consecutivo: editando ? estado.edit.consecutivo : consecutivoEscrito(),
            consecutivo_sugerido: estado.sugerido,
            movimiento: movimiento(),
            pagos: pagos(),
        }).done((res) => {
            estado.guardando = false;
            if (!res.success) {
                error({ responseJSON: res }, 'No se guardó');
                refrescar();
                return;
            }

            agregarToast('exito', editando ? 'Recibo actualizado' : 'Recibo creado', `Recibo ${res.consecutivo} por ${pesos(t.recibe)}`, true);
            cancelar();
            if (res.impresion) window.open(base_web_erp + 'recibos-print?token_db=' + encodeURIComponent(tokenDbPortafolio) + '&id=' + res.impresion, '_blank');
        }).fail((err) => {
            estado.guardando = false;
            refrescar();
            error(err, 'No se guardó');
        });
    }

    function verMovimiento() {
        const $cuerpo = $('#reciboMovimientoTable tbody').html('<tr><td colspan="5" class="pv-gris"><i class="fas fa-spinner fa-spin"></i> Cargando…</td></tr>');
        $('#reciboMovimientoModal').modal('show');

        api('recibos-movimiento', 'POST', {
            id_recibo: estado.edit ? estado.edit.id : null,
            id_nit: $('#id_nit_recibo').val(),
            movimiento: JSON.stringify(movimiento()),
            pagos: JSON.stringify(pagos()),
        }).done((res) => {
            const monto = (n) => Number(n) ? pesos(Number(n)) : '';
            $cuerpo.html(res.data.map((m) => m.id_cuenta === 'TOTALES'
                ? `<tr class="total ${Number(m.concepto) ? 'mal' : ''}"><td colspan="3">${Number(m.concepto) ? 'Total · descuadrado por ' + pesos(Number(m.concepto)) : 'Total'}</td><td class="der">${pesos(Number(m.debito))}</td><td class="der">${pesos(Number(m.credito))}</td></tr>`
                : `<tr><td>${pvTexto(m.cuenta ? m.cuenta.cuenta + ' - ' + m.cuenta.nombre : '')}</td><td>${pvTexto(m.documento_referencia || '')}</td><td>${pvTexto(m.concepto || '')}</td><td class="der">${monto(m.debito)}</td><td class="der">${monto(m.credito)}</td></tr>`).join(''));
        }).fail((err) => {
            $('#reciboMovimientoModal').modal('hide');
            error(err, 'No se pudo generar el movimiento');
        });
    }

    function verAnticipos() {
        $('#reciboAnticipos tbody').html(estado.anticipos.flatMap((a) => a.documentos.map((d) =>
            `<tr><td>${pvTexto(a.cuenta + ' - ' + a.nombre_cuenta)}</td><td>${pvTexto(d.documento_referencia || 'Sin documento')}</td><td>${pvTexto(d.fecha_manual)}</td><td class="der">${pesos(d.saldo)}</td></tr>`)).join(''));
        $('#reciboFormModal').modal('show');
    }

    /* ---------- Escribir valores ---------- */

    const filaDe = (el) => estado.filas.find((f) => f.id == $(el).closest('tr').data('fila'));
    const formaDe = (el) => estado.formasPago.find((forma) => forma.id == $(el).data('id'));

    /** El saldo que se propone al llegar con el teclado solo cuenta si se confirma con Enter o se escribe. */
    function confirmarValor(el, conEnter = false) {
        const fila = filaDe(el);
        if (!fila) return;
        if (el.dataset.propuesto && !conEnter) el.value = '0';
        delete el.dataset.propuesto;

        const escrito = numero(el.value);
        if (escrito !== fila.valor || el.value === '') ponerValor(fila, escrito);
        else pintarFila(fila);
        refrescar();
    }

    /** Lo que falta por pagar sin contar esa forma de pago; un cruce no pasa del anticipo que queda. */
    function maximoPago(forma) {
        const t = totales();
        const falta = Math.max(0, redondo(t.falta + (forma.valor || 0)));
        if (!esCruce(forma)) return falta;

        const usado = suma(estado.formasPago.filter((otra) => otra !== forma && otra.cuenta.id == forma.cuenta.id), 'valor');
        return Math.max(0, Math.min(falta, redondo(anticipoDisponible(forma.cuenta.id) - usado)));
    }

    function confirmarPago(el) {
        const forma = formaDe(el);
        if (!forma || el.disabled) return;
        forma.valor = Math.min(numero(el.value), maximoPago(forma));
        el.value = forma.valor ? pesos(forma.valor) : '0';
        refrescar();
    }

    function irAPagos() {
        const primera = estado.formasPago.find((forma) => forma.valor > 0 && !elemento('recibo_forma_pago_' + forma.id).disabled)
            || estado.formasPago.find((forma) => !elemento('recibo_forma_pago_' + forma.id).disabled);
        if (primera) $('#recibo_forma_pago_' + primera.id).focus();
    }

    function eventos() {
        const $doc = $(document).off('.recibo');
        const enter = (selector, hacer) => $doc.on('keydown.recibo', selector, function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            hacer(this);
        });

        // Encabezado
        $doc.on('submit.recibo', '#reciboFilterForm', (e) => e.preventDefault());
        $doc.on('select2:select.recibo', '#id_nit_recibo', () => { vaciarCapturaConservandoConsecutivo(); cargar(); });
        $doc.on('change.recibo', '#id_comprobante_recibo', () => {
            if (estado.edit) return;
            estado.sugerido = null;
            consecutivoSiguiente();
        });
        $doc.on('change.recibo', '#fecha_manual_recibo', () => {
            if (!elemento('fecha_manual_recibo').value) return fechaActual();
            consecutivoSiguiente();
            if (estado.cargado) cargar();
        });
        enter('#documento_referencia_recibo', () => cargar(true));
        enter('#total_abono_recibo', (el) => { repartir(el.value); irAPagos(); });
        $doc.on('focus.recibo', '#total_abono_recibo', function () { setTimeout(() => this.select(), 10); });
        $doc.on('blur.recibo', '#total_abono_recibo', function () {
            if (numero(this.value) !== totales().recibe) repartir(this.value);
            else refrescar();
        });

        // Botones
        $doc.on('click.recibo', '#iniciarCapturaRecibo', () => cargar(true));
        $doc.on('click.recibo', '#cancelarCapturaRecibo', cancelar);
        $doc.on('click.recibo', '#pagarTodoRecibo', () => { repartir(totales().debe); irAPagos(); });
        $doc.on('click.recibo', '#crearCapturaRecibo', guardar);
        $doc.on('click.recibo', '#movimientoContableRecibo', verMovimiento);
        $doc.on('click.recibo', '#verAnticiposRecibo', verAnticipos);

        // Miles mientras se escribe
        $doc.on('keyup.recibo', "#capturaRecibo input[data-type='currency']", function (e) {
            if (/^[0-9.]$/.test(e.key) || e.key === 'Backspace' || e.key === 'Delete') formatCurrency($(this));
        });

        // Facturas: al entrar propone el saldo; con un clic queda puesto
        let conClic = false;
        $doc.on('mousedown.recibo', '#reciboTable .v-valor', () => { conClic = true; });
        $doc.on('input.recibo', '#reciboTable .v-valor', function () { delete this.dataset.propuesto; });
        $doc.on('focusin.recibo', '#reciboTable .v-valor', function () {
            const fila = filaDe(this);
            if (fila && fila.cuenta_recibo && !fila.valor) {
                this.value = pesos(fila.saldo);
                if (!conClic) this.dataset.propuesto = '1';
            }
            conClic = false;
            setTimeout(() => this.select(), 10);
        });
        $doc.on('focusout.recibo', '#reciboTable .v-valor', function () { confirmarValor(this); });
        enter('#reciboTable .v-valor', (el) => {
            confirmarValor(el, true);
            const campos = $('#reciboTable .v-valor').toArray();
            const siguiente = campos.slice(campos.indexOf(el) + 1).find((campo) => filaDe(campo).cuenta_recibo);
            if (siguiente) siguiente.focus();
            else irAPagos();
        });
        $doc.on('focusout.recibo', '#reciboTable .v-concepto', function () {
            const fila = filaDe(this);
            if (fila) fila.concepto = this.value.trim();
        });
        enter('#reciboTable .v-concepto', (el) => irAPagos(el.blur()));
        $doc.on('focusout.recibo', '#reciboTable .v-referencia', function () { confirmarReferencia(this); });
        enter('#reciboTable .v-referencia', (el) => $(el).closest('tr').find('.v-valor').focus());

        // Pagos: al entrar propone lo que falta
        $doc.on('focusin.recibo', '#reciboFormaPago .v-pago', function () {
            const forma = formaDe(this);
            if (forma && !forma.valor) this.value = pesos(maximoPago(forma));
            setTimeout(() => this.select(), 10);
        });
        $doc.on('focusout.recibo', '#reciboFormaPago .v-pago', function () { confirmarPago(this); });
        enter('#reciboFormaPago .v-pago', (el) => {
            confirmarPago(el);
            if (totales().falta === 0) return guardar();

            const campos = $('#reciboFormaPago .v-pago:not(:disabled)').toArray();
            (campos[campos.indexOf(el) + 1] || campos[0]).focus();
        });
    }

    /** Al cambiar de cliente se borra lo capturado, no el número ni la fecha. */
    function vaciarCapturaConservandoConsecutivo() {
        const sugerido = estado.sugerido;
        vaciarCaptura();
        estado.sugerido = sugerido;
    }

    /** Dos anticipos con la misma referencia se suman: se avisa por si fue un descuido. */
    function confirmarReferencia(el) {
        const fila = filaDe(el);
        if (!fila) return;
        const referencia = el.value.trim();
        if (referencia === fila.documento_referencia) return;

        fila.referenciaPropia = !!referencia;
        fila.documento_referencia = referencia || String(estado.edit ? estado.edit.consecutivo : consecutivoEscrito());
        el.value = fila.documento_referencia;
        if (!referencia) return;

        api('existe-factura', 'GET', { documento_referencia: referencia, id_cuenta: fila.id_cuenta, id_nit: $('#id_nit_recibo').val() }).done((res) => {
            if (res.data && fila.documento_referencia === referencia) {
                agregarToast('warning', 'Referencia repetida', `Ya tiene un anticipo con la referencia ${pvTexto(referencia)}. Si la dejas, los dos se suman.`);
            }
        });
    }

    /* ---------- Inicio ---------- */

    function combos() {
        const opciones = (url, datos, cabeceras = headers) => ({
            theme: 'bootstrap-5',
            delay: 250,
            placeholder: 'Seleccionar',
            language: { noResults: () => 'No hay resultado', searching: () => 'Buscando…' },
            ajax: {
                url,
                headers: cabeceras,
                dataType: 'json',
                data: (params) => ({ q: params.term, _type: 'query', ...datos }),
                processResults: (data) => ({ results: data.data }),
            },
        });

        // Los propietarios se buscan en Máximo: así aparecen también por su inmueble
        const propietarios = opciones('api/inmueble-combo');
        propietarios.ajax.data = (params) => ({ search: params.term });
        $('#id_nit_recibo').select2(propietarios);
        $('#id_comprobante_recibo').select2(opciones(base_url_erp + 'comprobantes/combo-comprobante', { tipo_comprobante: 0 }));

        if (comprobantesRecibos && comprobantesRecibos.length === 1) {
            const c = comprobantesRecibos[0];
            $('#id_comprobante_recibo').append(new Option(`${c.codigo} - ${c.nombre}`, c.id, true, true)).trigger('change.select2');
        }
    }

    function cargarFormasPago() {
        api('forma-pago/combo-forma-pago', 'GET', { type: 'ingresos' }).done((res) => {
            estado.formasPago = (res.data || []).map((forma) => ({ ...forma, valor: 0 }));
            estado.formasPagoListas = true;
            pintarFormasPago();
            refrescar();
        }).fail((err) => error(err, 'No se pudieron cargar las formas de pago'));
    }

    window.reciboInit = function () {
        estado.formasPago = [];
        estado.formasPagoListas = false;
        pvVigilarCambios('#capturaRecibo .vc-lado');
        limpiarEstado();
        eventos();
        combos();
        fechaActual();
        pintarFilas();
        pintarFormasPago();
        modo();
        refrescar();
        cargarFormasPago();
        consecutivoSiguiente();
        $('.water').hide();
    };
})(window, jQuery);

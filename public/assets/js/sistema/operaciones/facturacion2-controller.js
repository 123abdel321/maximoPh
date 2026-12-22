/* ============================================================
   Facturación 2.0 — vista previa del periodo (no guarda nada)
   ============================================================ */

var f2Tabla = null;
var f2Filtro = '';
var f2Espera = null;

/* ---------- Ayudas ---------- */

function f2Texto(valor) {
    return $('<i>').text(valor == null ? '' : valor).html().replace(/"/g, '&quot;');
}

function f2Pesos(valor) {
    return '$' + Math.round(parseFloat(valor) || 0).toLocaleString('es-CO');
}

function f2Celda(valor) {
    return Math.round(parseFloat(valor) || 0) ? f2Pesos(valor) : '<span class="pv-cero">$0</span>';
}

function f2Fecha(fecha) {
    if (!fecha) return '';
    return new Date(`${fecha}T00:00`).toLocaleDateString('es-CO', { day: 'numeric', month: 'short' });
}

function f2Error(err) {
    var res = err && err.responseJSON;
    if (res && res.message) return typeof res.message === 'string' ? res.message : arreglarMensajeError(res.message);
    return 'Revisa tu conexión e intenta de nuevo.';
}

/* ---------- Inicio ---------- */

function facturacion2Init() {
    f2Filtro = '';

    f2Tabla = $('#f2Tabla').DataTable({
        pageLength: 25,
        dom: 'rt<"pv-pie"ip>',
        paging: true,
        ordering: false,
        responsive: false,
        processing: true,
        serverSide: true,
        language: Object.assign({}, lenguajeDatatable, {
            processing: '<i class="fas fa-spinner fa-spin"></i> Calculando…',
            emptyTable: '<div class="pv-vacio"><i class="fas fa-file-invoice-dollar"></i><strong>No hay nada por facturar</strong>Aparecen los copropietarios con inmueble con valor o con cuota extra vigente en el periodo.</div>',
            zeroRecords: '<div class="pv-vacio"><i class="fas fa-magnifying-glass"></i><strong>Nada coincide</strong>Prueba con otra búsqueda o quita el filtro.</div>',
        }),
        ajax: {
            type: 'GET',
            headers: headers,
            url: base_url + 'facturacion2-preliquidacion',
            data: function (d) {
                d.filtro = f2Filtro;
                d.search = $('#f2Buscar').val() || '';
                delete d.columns;
                delete d.order;
            },
            dataSrc: function (res) {
                f2PintarResumen(res);
                return res.data || [];
            },
            error: function (err) {
                $('#f2Tabla_processing').hide();
                agregarToast('error', 'No se pudo calcular', f2Error(err));
            },
        },
        columns: [
            { data: f2ColCopropietario },
            { data: f2ColInmuebles },
            { data: (row) => row.saldo_anterior > 0.009 ? `<span class="${row.moroso ? 'f2-mal' : ''}">${f2Pesos(row.saldo_anterior)}</span>` : f2Celda(row.saldo_anterior), className: 'der' },
            { data: f2ColPeriodo, className: 'der' },
            { data: (row) => f2Celda(row.anticipos), className: 'der' },
            { data: f2ColAPagar, className: 'der' },
            { data: f2ColProntoPago },
            {
                className: 'acc',
                data: () => '<button type="button" class="pv-btn icono chico f2-ver" title="Ver detalle" aria-label="Ver detalle" aria-expanded="false"><i class="fas fa-chevron-down"></i></button>',
            },
        ],
    });
}

function facturacion2OnReopen() {
    f2Recargar();
}

function f2Recargar() {
    if (f2Tabla) f2Tabla.ajax.reload(null, false);
}

/* ---------- Columnas ---------- */

function f2ColCopropietario(row) {
    var marcas = [];
    if (row.moroso) marcas.push('<span class="pv-sello mal"><i class="fas fa-clock"></i> Moroso</span>');
    if (row.avisos.length) marcas.push(`<span class="pv-sello mal" title="${f2Texto(row.avisos.join(' '))}"><i class="fas fa-triangle-exclamation"></i> ${row.avisos.length === 1 ? '1 aviso' : row.avisos.length + ' avisos'}</span>`);
    if (!row.email && !row.celular) marcas.push('<span class="pv-sello"><i class="fas fa-user-slash"></i> Sin contacto</span>');
    return `<span class="f2-nombre">${f2Texto(row.nombre)}</span>
        <span class="f2-sub">${f2Texto(row.documento || '')}</span>
        ${marcas.length ? `<span class="f2-marcas">${marcas.join('')}</span>` : ''}`;
}

function f2ColInmuebles(row) {
    var nombres = row.inmuebles.map((i) => [i.zona, i.nombre].filter(Boolean).join(' ')).filter(Boolean);
    var texto = nombres.length ? `<span class="f2-inm">${f2Texto(nombres.slice(0, 3).join(', '))}${nombres.length > 3 ? ` +${nombres.length - 3}` : ''}</span>` : '<span class="pv-cero">Sin inmueble</span>';
    if (row.cuotas.length) texto += `<span class="f2-sub">${row.cuotas.length === 1 ? '1 cuota extra' : row.cuotas.length + ' cuotas extras'}</span>`;
    return texto;
}

function f2ColPeriodo(row) {
    var partes = [];
    if (row.total_cuotas) partes.push(`cuotas ${f2Pesos(row.total_cuotas)}`);
    if (row.total_intereses) partes.push(`intereses ${f2Pesos(row.total_intereses)}`);
    return f2Pesos(row.total_periodo) + (partes.length ? `<span class="f2-sub">${partes.join(' · ')}</span>` : '');
}

function f2ColAPagar(row) {
    if (row.a_pagar > 0.009) return `<b>${f2Pesos(row.a_pagar)}</b>`;
    if (row.a_pagar < -0.009) return `<span class="f2-ok">${f2Pesos(-row.a_pagar)}</span><span class="f2-sub">a favor</span>`;
    return '<span class="f2-ok"><i class="fas fa-check"></i> Cubierto</span>';
}

function f2ColProntoPago(row) {
    var p = row.pronto_pago;
    if (p.descuento > 0 && p.cubierto) return `<span class="pv-sello ok"><i class="fas fa-check"></i> ${f2Pesos(p.descuento)} al causar</span>`;
    if (p.descuento > 0) return `<span class="f2-pronto"><b>−${f2Pesos(p.descuento)}</b><span class="f2-sub">paga ${f2Pesos(p.pagar)} hasta el ${f2Fecha(p.fecha_limite)}</span></span>`;
    if (p.sin_por_mora) return '<span class="f2-sub">No aplica: es moroso</span>';
    return '<span class="pv-cero">—</span>';
}

/* ---------- Resumen, avisos y conteos ---------- */

function f2PintarResumen(res) {
    var r = res.resumen || {};

    if (res.periodo) {
        var mes = new Date(`${res.periodo}T00:00`).toLocaleDateString('es-CO', { month: 'long', year: 'numeric' });
        $('#f2Periodo').html(`Periodo <b>${f2Texto(mes)}</b>`);
    }

    var nota = (texto) => texto ? `<small>${texto}</small>` : '';
    var cifras = {
        copropietarios: `${(r.copropietarios || 0).toLocaleString('es-CO')}${nota(`${(r.inmuebles || 0).toLocaleString('es-CO')} inmuebles`)}`,
        periodo: `${f2Pesos(r.periodo)}${nota([
            r.administracion ? `admón. ${f2Pesos(r.administracion)}` : '',
            r.cuotas ? `cuotas ${f2Pesos(r.cuotas)}` : '',
            r.intereses ? `intereses ${f2Pesos(r.intereses)}` : '',
        ].filter(Boolean).join(' · '))}`,
        saldo_anterior: `${f2Pesos(r.saldo_anterior)}${nota(r.conteos && r.conteos.morosos ? `${r.conteos.morosos} morosos` : 'nadie en mora')}`,
        anticipos: f2Pesos(r.anticipos),
        a_pagar: `${f2Pesos(r.a_pagar)}${nota(r.pronto_pago ? `−${f2Pesos(r.pronto_pago)} si todos pagan a tiempo` : '')}`,
    };
    Object.keys(cifras).forEach((k) => $(`#f2Cifras [data-cifra="${k}"]`).html(cifras[k]));

    var iconos = { mal: 'fa-circle-xmark', ojo: 'fa-triangle-exclamation', info: 'fa-circle-info' };
    var avisos = (res.avisos || []).map((a) => {
        var contenido = `<i class="fas ${iconos[a.tipo] || 'fa-circle-info'}"></i><span>${f2Texto(a.texto)}</span>`;
        return a.filtro
            ? `<button type="button" class="${a.tipo}" data-filtro-aviso="${f2Texto(a.filtro)}">${contenido}<i class="fas fa-chevron-right"></i></button>`
            : `<div class="${a.tipo}">${contenido}</div>`;
    });
    if (res.bloqueado) {
        avisos.unshift('<div class="mal"><i class="fas fa-lock"></i><span><b>Hay configuración por corregir:</b> con estos errores la facturación no se podría generar bien.</span></div>');
    }
    $('#f2Avisos').html(avisos.join(''));

    f2PintarConceptos(res.por_concepto);
    f2PintarEstado(res);

    var conteos = r.conteos || {};
    $('#facturacion2 [data-conteo]').each(function () {
        var n = conteos[$(this).data('conteo')];
        $(this).text(n === undefined ? '' : n.toLocaleString('es-CO'));
    });
}

function f2CambiarFiltro(filtro) {
    f2Filtro = filtro || '';
    $('#f2Filtros button').each(function () {
        $(this).attr('aria-pressed', String(($(this).data('filtro') || '') === f2Filtro));
    });
    f2Tabla.ajax.reload();
}

/* ---------- Estado del periodo, generar y confirmar ---------- */

var f2Ultimo = null;      // última respuesta del servidor
var f2Generando = false;
var f2Canal = (typeof pusher !== 'undefined') ? pusher.subscribe('facturacion2-' + localStorage.getItem('notificacion_code')) : null;

function f2Mes(fecha, mas) {
    var p = String(fecha).substring(0, 7).split('-');
    var d = new Date(Number(p[0]), Number(p[1]) - 1, 1);
    if (mas) d.setMonth(d.getMonth() + mas);
    return d.toLocaleDateString('es-CO', { month: 'long', year: 'numeric' });
}

function f2PintarEstado(res) {
    f2Ultimo = res;
    var e = res.estado || {};
    var $estado = $('#f2Estado');
    var $generar = $('#f2Generar');
    var $confirmar = $('#f2Confirmar');
    var completo = e.generado && e.causadas >= e.facturas;

    if (!e.generado) {
        $estado.attr('class', 'pv-sello').html('<i class="fas fa-hourglass-half"></i> Sin generar');
    } else if (e.version === '2.0') {
        $estado.attr('class', 'pv-sello ' + (completo ? 'ok' : 'ojo'))
            .html(`<i class="fas ${completo ? 'fa-check' : 'fa-triangle-exclamation'}"></i> Generado con la 2.0 · ${e.causadas} de ${e.facturas} en contabilidad`);
    } else {
        $estado.attr('class', 'pv-sello ojo').html('<i class="fas fa-clock-rotate-left"></i> Generado con la facturación actual');
    }

    if (f2Generando) return;

    var motivo = '';
    if (res.bloqueado) motivo = 'Corrige primero los avisos en rojo.';
    else if (e.generado && e.version !== '2.0') motivo = 'Este periodo se generó con la facturación actual: elimínalo allá para generarlo con la 2.0.';
    else if (!(res.resumen && res.resumen.copropietarios)) motivo = 'No hay nada por facturar.';

    $generar.prop('disabled', !!motivo).attr('title', motivo)
        .find('span').text(e.generado && e.version === '2.0' ? 'Volver a generar' : 'Generar y causar');
    $confirmar.prop('hidden', !(e.generado && e.version === '2.0'))
        .prop('disabled', !completo)
        .attr('title', completo ? '' : 'Hay facturas que no llegaron a la contabilidad: vuelve a generar.')
        .find('span').text(res.periodo ? `Confirmar ${f2Mes(res.periodo)}` : 'Confirmar periodo');
}

function f2Progreso(estado, texto, hechas, total) {
    var $p = $('#f2Progreso').prop('hidden', false).removeClass('error listo');
    if (estado === 'error' || estado === 'listo') $p.addClass(estado);
    $p.find('.f2-progreso-texto > i').attr('class', estado === 'error' ? 'fas fa-circle-xmark' : (estado === 'listo' ? 'fas fa-circle-check' : 'fas fa-spinner fa-spin'));
    $('#f2ProgresoTexto').text(texto);
    $('#f2ProgresoCuenta').text(total ? `${hechas} / ${total}` : '');
    $('#f2ProgresoBarra').css('width', total ? `${Math.round(hechas * 100 / total)}%` : (estado === 'listo' ? '100%' : '5%'));
}

function f2TerminarGeneracion() {
    f2Generando = false;
    $('#f2Generar').prop('disabled', false).find('i').attr('class', 'fas fa-file-invoice-dollar');
    f2Recargar();
}

$(document).on('click', '#f2Generar', function () {
    var res = f2Ultimo || {};
    var r = res.resumen || {};
    var e = res.estado || {};
    var mes = res.periodo ? f2Mes(res.periodo) : 'el periodo';

    Swal.fire({
        title: e.generado ? `¿Volver a generar ${mes}?` : `¿Generar y causar ${mes}?`,
        html: `Se ${e.generado ? 'reemplazarán las facturas que generó antes la 2.0 y se crearán' : 'crearán'} las facturas de
            <b>${(r.copropietarios || 0).toLocaleString('es-CO')} copropietarios</b> por <b>${f2Pesos(r.periodo)}</b>
            y se causarán en la contabilidad de PortafolioERP.<br><br>
            <small>Se procesa uno a uno: si alguno falla, se detiene y te dice cuál.</small>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: e.generado ? 'Volver a generar' : 'Generar y causar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
    }).then((respuesta) => {
        if (!respuesta.isConfirmed) return;

        f2Generando = true;
        $('#f2Generar').prop('disabled', true).find('i').attr('class', 'fas fa-spinner fa-spin');
        $('#f2Confirmar').prop('disabled', true);
        f2Progreso('preparando', 'Preparando…');

        $.ajax({
            url: base_url + 'facturacion2-generar',
            method: 'POST',
            headers: headers,
            dataType: 'json',
        }).fail((err) => {
            f2Progreso('error', f2Error(err));
            agregarToast('error', 'No se pudo generar', f2Error(err));
            f2TerminarGeneracion();
        });
    });
});

if (f2Canal) {
    f2Canal.bind('notificaciones', function (data) {
        if (!data || !data.fase) return;

        if (data.fase === 'error') {
            f2Progreso('error', data.message || 'La generación se detuvo.');
            agregarToast('error', 'Generación detenida', data.message || '', true);
            f2TerminarGeneracion();
            return;
        }
        if (data.fase === 'listo') {
            f2Progreso('listo', `Listo: ${data.hechas.toLocaleString('es-CO')} facturas generadas y causadas por ${f2Pesos(data.valor)}.`, data.hechas, data.total);
            agregarToast('exito', 'Facturación lista', `${data.hechas} facturas causadas en la contabilidad.`, true);
            f2TerminarGeneracion();
            return;
        }
        f2Generando = true;
        f2Progreso(data.fase, data.texto || 'Procesando…', data.hechas || 0, data.total || 0);
    });
}

$(document).on('click', '#f2Confirmar', function () {
    var res = f2Ultimo || {};
    if (!res.periodo) return;

    Swal.fire({
        title: `¿Confirmar ${f2Mes(res.periodo)}?`,
        html: `Se cierra el periodo y la facturación pasa a <b>${f2Mes(res.periodo, 1)}</b>.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Confirmar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
    }).then((respuesta) => {
        if (!respuesta.isConfirmed) return;
        $.ajax({
            url: base_url + 'facturacion2-confirmar',
            method: 'POST',
            headers: headers,
            dataType: 'json',
        }).done((r) => {
            agregarToast('exito', 'Periodo confirmado', `Ahora se factura ${f2Mes(r.periodo)}.`, true);
            $('#f2Progreso').prop('hidden', true);
            f2Recargar();
        }).fail((err) => {
            agregarToast('error', 'No se pudo confirmar', f2Error(err));
        });
    });
});

/* ---------- Por concepto ---------- */

var F2_TIPOS = { administracion: 'Administración', cuota: 'Cuota extra o multa', anticipo: 'Se registra como anticipo', otros: 'Cuentas sin concepto' };

function f2PintarConceptos(pc) {
    if (!pc) return;
    var generado = pc.generado;

    $('#f2ConceptosNota').text(generado
        ? 'Compara lo que calcula la 2.0 con lo que ya generó la facturación actual.'
        : 'Lo que se facturaría por cada concepto.');
    $('#f2ConceptosEstado').attr('class', 'pv-sello ' + (generado ? 'ok' : ''))
        .html(generado ? '<i class="fas fa-check"></i> Periodo ya generado' : '<i class="fas fa-hourglass-half"></i> Sin generar');

    var diferencia = function (f) {
        if (!generado) return '<span class="pv-cero">—</span>';
        var d = Math.round((f.a_facturar || 0) - (f.causado || 0));
        if (!d) return '<span class="dif-ok"><i class="fas fa-check"></i> Igual</span>';
        return `<span class="dif-mal" title="${d > 0 ? 'La 2.0 factura más' : 'La 2.0 factura menos'}">${d > 0 ? '+' : '−'}${f2Pesos(Math.abs(d))}</span>`;
    };
    var generadoCelda = function (f) {
        if (!generado) return '<span class="pv-cero">—</span>';
        return f2Celda(f.causado) + (f.items_causados && f.items_causados !== f.items ? `<span class="f2-sub">${f.items_causados} ítems</span>` : '');
    };
    var fila = function (f, clase, nombre) {
        return `<tr class="${clase || ''}">
            <td class="nombre">${nombre || f2Texto(f.nombre)}</td>
            <td class="der">${(f.items || 0).toLocaleString('es-CO')}</td>
            <td class="der">${f2Celda(f.saldo_anterior)}</td>
            <td class="der">${f2Celda(f.a_facturar)}</td>
            <td class="der">${generadoCelda(f)}</td>
            <td class="der">${diferencia(f)}</td>
        </tr>`;
    };

    var filas = pc.conceptos.map((f) => fila(f, '', `${f2Texto(f.nombre)}<span class="tipo">${F2_TIPOS[f.tipo] || ''}</span>`));
    var i = pc.intereses;
    if (i && (i.items || i.saldo_anterior || i.causado || i.items_causados)) {
        filas.push(fila(i, '', `${f2Texto(i.nombre)}<span class="tipo">${i.base ? `sobre ${f2Pesos(i.base)} vencido` : 'Nadie con saldo vencido que cobre intereses'}</span>`));
    }
    if (!filas.length) filas.push('<tr><td colspan="6" class="pv-gris">No hay nada por facturar en este periodo.</td></tr>');
    else filas.push(fila(pc.total, 'total', 'Total'));
    $('#f2Conceptos tbody').html(filas.join(''));

    // En la pestaña: cuántos conceptos no cuadran con lo ya generado
    var distintos = generado ? pc.conceptos.concat(i ? [i] : []).filter((f) => Math.round((f.a_facturar || 0) - (f.causado || 0)) !== 0).length : 0;
    $('#f2Diferencias').prop('hidden', !distintos).text(distintos || '').attr('title', distintos ? `${distintos} con diferencia` : '');

    var a = pc.anticipos || {};
    $('#f2Cruces').html(a.disponibles
        ? `<span><i class="fas fa-piggy-bank"></i> Anticipos de ${a.copropietarios} ${a.copropietarios === 1 ? 'copropietario' : 'copropietarios'}: <b>${f2Pesos(a.disponibles)}</b></span>
           <span>se cruzan con este periodo <b>${f2Pesos(a.cruzan)}</b></span>
           <span>quedan para después <b>${f2Pesos(a.quedan)}</b></span>`
        : '<span><i class="fas fa-piggy-bank"></i> Nadie tiene anticipos para cruzar.</span>');
}

/* ---------- Detalle ---------- */

function f2Detalle(row) {
    var filas = [];
    var grupo = (titulo) => filas.push(`<tr class="grupo"><td colspan="2">${titulo}</td></tr>`);
    var linea = (texto, sub, valor) => filas.push(`<tr><td>${texto}${sub ? `<span class="f2-sub">${sub}</span>` : ''}</td><td class="der">${valor}</td></tr>`);

    if (row.inmuebles.length) {
        grupo('Administración');
        row.inmuebles.forEach((i) => linea(
            f2Texto([i.concepto || 'Sin concepto', i.zona, i.nombre].filter(Boolean).join(' · ')),
            [i.coeficiente ? `Coef. ${i.coeficiente}` : '', i.no_paga_admon ? 'Marcado como «no paga administración»' : ''].filter(Boolean).join(' · '),
            f2Pesos(i.valor)
        ));
    }
    if (row.cuotas.length) {
        grupo('Cuotas extras y multas');
        row.cuotas.forEach((c) => linea(
            f2Texto([c.concepto, c.inmueble].filter(Boolean).join(' · ')),
            [c.observacion ? f2Texto(c.observacion) : '', c.a_anticipo ? 'Se registra como anticipo: no cambia lo que debe' : ''].filter(Boolean).join(' · '),
            f2Pesos(c.valor)
        ));
    }
    if (row.intereses.length) {
        grupo('Intereses de mora');
        row.intereses.forEach((i) => linea(
            f2Texto(i.concepto),
            i.valor_fijo ? 'Valor fijo del concepto' : `${i.tasa} % sobre ${f2Pesos(i.base)} vencido · ${i.documentos === 1 ? '1 documento' : i.documentos + ' documentos'}`,
            f2Pesos(i.valor)
        ));
    }
    filas.push(`<tr class="total"><td>Total del periodo</td><td class="der">${f2Pesos(row.total_periodo)}</td></tr>`);

    var p = row.pronto_pago;
    var explica = '';
    if (p.descuento > 0 && p.cubierto) {
        explica = `<p class="f2-explica ok">Sus anticipos ya cubren el mes: el descuento de ${f2Pesos(p.descuento)} se aplica al causar.</p>`;
    } else if (p.descuento > 0) {
        explica = `<p class="f2-explica ok">Si paga ${f2Pesos(p.pagar)} hasta el ${f2Fecha(p.fecha_limite)} gana ${f2Pesos(p.descuento)} de descuento y queda en cero${row.moroso ? ' (como es moroso, debe pagar toda la deuda)' : ''}.</p>`;
    } else if (p.sin_por_mora) {
        explica = '<p class="f2-explica ojo">No tiene pronto pago porque es moroso y el concepto no tiene activo «Pronto pago morosos».</p>';
    }

    var aPagar = row.a_pagar < 0 ? `${f2Pesos(-row.a_pagar)} a favor` : f2Pesos(row.a_pagar);

    return `<div class="f2-detalle">
        <div>
            <h6>Qué se factura</h6>
            <table class="f2-lineas"><tbody>${filas.join('')}</tbody></table>
        </div>
        <div>
            <h6>Su cuenta</h6>
            <div class="f2-cuenta"><dl>
                <dt>Saldo anterior${row.moroso ? ' (en mora)' : ''}</dt><dd>${f2Pesos(row.saldo_anterior)}</dd>
                <dt>Este periodo</dt><dd>${f2Pesos(row.total_periodo)}</dd>
                <dt>Anticipos</dt><dd>−${f2Pesos(row.anticipos)}</dd>
                <dt class="total">A pagar</dt><dd class="total">${aPagar}</dd>
            </dl></div>
            ${explica}
            ${row.avisos.length ? `<ul class="f2-avisos-nit">${row.avisos.map((a) => `<li>${f2Texto(a)}</li>`).join('')}</ul>` : ''}
        </div>
    </div>`;
}

/* ---------- Eventos ---------- */

$(document).on('click', '#facturacion2 .f2-ver', function () {
    var $tr = $(this).closest('tr');
    var fila = f2Tabla.row($tr);
    var abierta = fila.child.isShown();

    if (abierta) {
        fila.child.hide();
    } else {
        fila.child(f2Detalle(fila.data()), 'pv-hijo').show();
    }
    $tr.toggleClass('abierta', !abierta);
    $(this).attr('aria-expanded', String(!abierta)).find('i').toggleClass('fa-chevron-down fa-chevron-up');
});

$(document).on('click', '#f2Filtros button', function () {
    f2CambiarFiltro($(this).data('filtro'));
});

$(document).on('click', '#f2Avisos [data-filtro-aviso]', function () {
    $('#f2Pestanas [data-pestana="lista"]').trigger('click');
    f2CambiarFiltro($(this).data('filtro-aviso'));
    document.getElementById('f2Tabla').scrollIntoView({ behavior: 'smooth', block: 'start' });
});

$(document).on('input', '#f2Buscar', function () {
    clearTimeout(f2Espera);
    f2Espera = setTimeout(() => f2Tabla.ajax.reload(), 300);
});

$(document).on('click', '#f2Recalcular', f2Recargar);

$(document).on('click', '#f2Pestanas [data-pestana]', function () {
    var pestana = $(this).data('pestana');
    $('#f2Pestanas [data-pestana]').each(function () {
        var activa = $(this).data('pestana') === pestana;
        $(this).toggleClass('active', activa).attr('aria-selected', String(activa));
    });
    $('#facturacion2 [data-panel]').each(function () {
        $(this).prop('hidden', $(this).data('panel') !== pestana);
    });
    if (pestana === 'lista' && f2Tabla) f2Tabla.columns.adjust();
});

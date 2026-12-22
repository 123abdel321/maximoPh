/* ============================================================
   Notificaciones de Máximo: mismo diseño y lógica que PortafolioERP.
   WhatsApp y correos enviados por Eco.
   Los dos canales comparten todo; lo que cambia está en CANALES_ECO.
   ============================================================ */

// Ayudas del diseño .pv (en PortafolioERP vienen de panel.js)
window.pvTexto = window.pvTexto || function (valor) {
    return $('<i>').text(valor == null ? '' : valor).html().replace(/"/g, '&quot;');
};
window.pvVacio = window.pvVacio || function (icono, titulo, texto) {
    return `<div class="pv-vacio"><i class="fas ${icono}"></i><strong>${titulo}</strong>${texto}</div>`;
};

const CANALES_ECO = {
    whatsapp: {
        ruta: 'whatsapp',
        destino: 'phone',
        nombreDestino: 'celular',
        estados: {
            en_cola: ['ojo', 'fa-clock', 'En cola'],
            pendiente: ['azul', 'fa-paper-plane', 'Enviando'],
            enviado: ['azul', 'fa-paper-plane', 'Enviado'],
            entregado: ['ok', 'fa-check', 'Entregado'],
            abierto: ['ok', 'fa-check-double', 'Leído'],
            leido: ['ok', 'fa-check-double', 'Leído'],
            fallido: ['mal', 'fa-circle-xmark', 'No enviado'],
        },
    },
    email: {
        ruta: 'email',
        destino: 'email',
        nombreDestino: 'correo',
        estados: {
            en_cola: ['ojo', 'fa-clock', 'En cola'],
            enviado: ['azul', 'fa-paper-plane', 'Enviado'],
            diferido: ['ojo', 'fa-rotate', 'Reintentando'],
            entregado: ['ok', 'fa-check', 'Entregado'],
            leido: ['ok', 'fa-envelope-open', 'Abierto'],
            fallido: ['mal', 'fa-circle-xmark', 'No enviado'],
        },
    },
};

// Nombre claro de lo que se envió (contexto en Eco: la vista del correo o la plantilla de WhatsApp)
const CONTEXTOS_ECO = {
    'emails.factura': 'Factura',
    'envio_factura': 'Factura',
    'emails.general': 'Correo redactado',
    'emails.mensaje': 'Mensaje',
    'emails.recover': 'Recuperar contraseña',
    'emails.welcome': 'Bienvenida',
    'emails.capturas.factura': 'Factura electrónica',
    'emails.capturas.nomina': 'Desprendible de nómina',
    'emails.acuse-result': 'Acuse de recibo',
    'emails.registro.verificacion': 'Verificación de registro',
    'emails.suscripcion.cobro': 'Cobro de suscripción',
    'emails.suscripcion.pago-automatico': 'Pago automático',
    'general_documento_portafolioerp': 'Documento',
    'nomina_documento_portafolioerp': 'Desprendible de nómina',
};

// Eventos del detalle: [color, ícono, texto]
const EVENTOS_ECO = {
    processed: ['azul', 'fa-gear', 'Procesado por el servidor de correo'],
    enviado: ['azul', 'fa-paper-plane', 'Enviado'],
    sent: ['azul', 'fa-paper-plane', 'Enviado'],
    pendiente: ['', 'fa-hourglass-half', 'En proceso de envío'],
    deferred: ['ojo', 'fa-rotate', 'El servidor de destino lo aplazó; se reintenta'],
    delivered: ['ok', 'fa-check', 'Entregado'],
    entregado: ['ok', 'fa-check', 'Entregado'],
    open: ['ok', 'fa-envelope-open', 'Abierto por el destinatario'],
    abierto: ['ok', 'fa-check-double', 'Leído por el destinatario'],
    read: ['ok', 'fa-check-double', 'Leído por el destinatario'],
    click: ['ok', 'fa-arrow-pointer', 'El destinatario abrió un enlace'],
    bounce: ['mal', 'fa-circle-xmark', 'Rebotado: el correo no existe o no acepta mensajes'],
    dropped: ['mal', 'fa-ban', 'Descartado por el servidor de correo'],
    blocked: ['mal', 'fa-ban', 'Bloqueado por el servidor de destino'],
    spamreport: ['mal', 'fa-triangle-exclamation', 'Marcado como spam'],
    fallido: ['mal', 'fa-circle-xmark', 'No se pudo entregar'],
    failed: ['mal', 'fa-circle-xmark', 'No se pudo entregar'],
    undelivered: ['mal', 'fa-circle-xmark', 'No se pudo entregar'],
    JOB_FAILURE: ['mal', 'fa-bug', 'Falló el envío'],
    'Error API (Fatal)': ['mal', 'fa-bug', 'Falló al recibirlo'],
    'Error API (Validación)': ['mal', 'fa-circle-exclamation', 'Datos inválidos'],
    'Error despachador': ['mal', 'fa-circle-exclamation', 'No se pudo despachar'],
    reenviado: ['', 'fa-share', 'Reemplazado por un reenvío'],
    sin_saldo: ['mal', 'fa-wallet', 'No salió: no había saldo'],
    reenvio: ['azul', 'fa-rotate-right', 'Reenvío'],
};

const estadoEco = { whatsapp: null, email: null };
let detalleEcoActual = null;   // { canal, fila }
let reenvioEcoActual = null;   // { canal, ids, fila }
let saldoEco = null;           // { whatsapp, email } como lo da Eco
let consumoEcoCanal = null;    // canal abierto en el detalle del consumo
let comprasEnviosEco = null;   // compras de la empresa (solo quien puede pagar)

function notificacionesInit() {
    Object.keys(CANALES_ECO).forEach((canal) => {
        estadoEco[canal] = { tabla: null, elegidos: new Set(), cargado: false };
        iniciarFechasEco(canal);
        iniciarTerceroEco(canal);
        iniciarTablaEco(canal);
    });

    iniciarRedactarEco();

    cargarSaldoEco();
    if (tokenEcoNotificaciones) {
        recargarCanalEco('whatsapp');
        cargarResumenEco('email'); // el número de no enviados del otro canal se ve en su pestaña
    }
    $('.water').hide();
}

/* ---------- Ayudas ---------- */

function encabezadosEco() {
    return { Authorization: tokenEcoNotificaciones, Accept: 'application/json' };
}

function $canalEco(canal) {
    return $(`#notificacionesEco .nt-canal[data-canal=${canal}]`);
}

function filtrosEco(canal) {
    return {
        estado: $(`#estado_eco_${canal}`).val(),
        id_nit: $(`#id_nit_eco_${canal}`).val() || '',
        fecha_desde: $(`#fecha_desde_eco_${canal}`).val(),
        fecha_hasta: $(`#fecha_hasta_eco_${canal}`).val(),
    };
}

function contextoEco(contexto) {
    if (!contexto) return 'Notificación';
    if (CONTEXTOS_ECO[contexto]) return CONTEXTOS_ECO[contexto];
    const ultimo = String(contexto).split('.').pop().replace(/[_-]+/g, ' ').replace(/portafolioerp/i, '').trim();
    return ultimo ? ultimo.charAt(0).toUpperCase() + ultimo.slice(1) : 'Notificación';
}

function fechaEco(texto) {
    if (!texto) return { corta: '', larga: '', hace: '' };
    const fecha = new Date(String(texto).replace(' ', 'T'));
    if (isNaN(fecha)) return { corta: pvTexto(texto), larga: pvTexto(texto), hace: '' };

    const minutos = Math.round((Date.now() - fecha.getTime()) / 60000);
    let hace = '';
    if (minutos < 1) hace = 'hace un momento';
    else if (minutos < 60) hace = `hace ${minutos} min`;
    else if (minutos < 60 * 24) hace = `hace ${Math.round(minutos / 60)} h`;
    else if (minutos < 60 * 24 * 7) hace = `hace ${Math.round(minutos / 1440)} d`;

    return {
        corta: fecha.toLocaleString('es-CO', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }),
        larga: fecha.toLocaleString('es-CO', { dateStyle: 'long', timeStyle: 'short' }),
        hace: hace,
    };
}

function destinoEco(canal, fila) {
    const valor = fila[CANALES_ECO[canal].destino] || '';
    if (canal === 'whatsapp') {
        const numero = String(valor).replace(/^57(?=\d{10}$)/, '');
        return numero.length === 10 ? `${numero.slice(0, 3)} ${numero.slice(3, 6)} ${numero.slice(6)}` : valor;
    }
    return valor;
}

function selloEstadoEco(canal, fila) {
    const reenvio = fila.reenvio || {};
    if (fila.reenviado_a) {
        return `<span class="pv-sello gris" title="Este envío falló y se reemplazó por el #${fila.reenviado_a}"><i class="fas fa-share"></i> Reenviado</span>`;
    }
    if (reenvio.sin_saldo) {
        return `<span class="pv-sello mal" title="No salió porque no había saldo. Al comprar envíos puedes reenviarlo"><i class="fas fa-wallet"></i> Sin saldo</span>`;
    }
    if (reenvio.atascado) {
        return `<span class="pv-sello mal" title="Lleva más de una hora en cola sin salir"><i class="fas fa-hourglass-end"></i> Atascado</span>`;
    }
    const [color, icono, texto] = CANALES_ECO[canal].estados[fila.status] || ['gris', 'fa-circle-question', fila.status || 'Desconocido'];
    return `<span class="pv-sello ${color}"><i class="fas ${icono}"></i> ${pvTexto(texto)}</span>`;
}

function errorLegibleEco(texto) {
    if (!texto) return '';
    const limpio = String(texto).replace(/\s+/g, ' ').trim();
    return limpio.length > 160 ? limpio.slice(0, 157) + '…' : limpio;
}

function mensajeErrorEco(err, porDefecto) {
    const res = err && err.responseJSON;
    if (res && res.message) return typeof res.message === 'string' ? res.message : arreglarMensajeError(res.message);
    if (err && err.status === 0) return 'No hay conexión con el servicio de envíos.';
    return porDefecto;
}

/* ---------- Filtros ---------- */

function iniciarFechasEco(canal) {
    const hoy = new Date();
    const dos = (n) => ('0' + n).slice(-2);
    const desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    $(`#fecha_desde_eco_${canal}`).val(`${desde.getFullYear()}-${dos(desde.getMonth() + 1)}-01`);
    $(`#fecha_hasta_eco_${canal}`).val(`${hoy.getFullYear()}-${dos(hoy.getMonth() + 1)}-${dos(hoy.getDate())}`);
}

function iniciarTerceroEco(canal) {
    $(`#id_nit_eco_${canal}`).select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: 'Todos los terceros',
        allowClear: true,
        language: {
            noResults: () => 'No hay resultados',
            searching: () => 'Buscando…',
            inputTooShort: () => 'Escribe 1 o más caracteres',
        },
        ajax: {
            url: base_url_erp + 'nit/combo-nit',
            headers: headersERP,
            dataType: 'json',
            data: (params) => ({ search: params.term }),
            processResults: (data) => ({ results: data.data }),
        },
    });
}

/* ---------- Lista ---------- */

function iniciarTablaEco(canal) {
    const config = CANALES_ECO[canal];
    const vacio = pvVacio('fa-inbox', 'No hay envíos', 'Prueba con otras fechas u otro estado.');

    estadoEco[canal].tabla = $(`#${canal}EcoTable`).DataTable({
        dom: 'r<"pv-tabla"t><"pv-pie"ip>',
        pageLength: 25,
        paging: true,
        responsive: false,
        processing: true,
        serverSide: true,
        autoWidth: false,
        ordering: false,
        deferLoading: 0,
        language: { ...lenguajeDatatable, sEmptyTable: vacio, sZeroRecords: vacio },
        ajax: {
            type: 'GET',
            url: base_url_eco + config.ruta + '/list',
            headers: encabezadosEco(),
            data: (d) => Object.assign(d, filtrosEco(canal)),
            error: (err) => {
                $(`#${canal}EcoTable tbody`).html(`<tr><td colspan="6">${pvVacio('fa-plug-circle-xmark', 'No se pudo cargar la lista', pvTexto(mensajeErrorEco(err, 'Inténtalo de nuevo en un momento.')))}</td></tr>`);
            },
        },
        createdRow: (row, fila) => {
            const reenvio = fila.reenvio || {};
            $(row).attr('data-id', fila.id)
                .toggleClass('no-enviado', !fila.reenviado_a && (fila.status === 'fallido' || !!reenvio.atascado))
                .toggleClass('elegido', estadoEco[canal].elegidos.has(fila.id));
        },
        columns: [
            {
                className: 'c-check',
                data: (fila) => (fila.reenvio && fila.reenvio.reenviable)
                    ? `<input type="checkbox" class="nt-elegir" value="${fila.id}" ${estadoEco[canal].elegidos.has(fila.id) ? 'checked' : ''} aria-label="Elegir para reenviar">`
                    : '',
            },
            {
                data: (fila) => {
                    const meta = fila.filter_metadata || {};
                    const nombre = [meta.nombre_completo, meta.apartamentos].filter(Boolean).map(pvTexto).join(' · ');
                    return `<span class="nt-destino">${pvTexto(destinoEco(canal, fila))}</span>${nombre ? `<span class="nt-sub">${nombre}</span>` : ''}`;
                },
            },
            {
                data: (fila) => {
                    const reenvioDe = fila.reenvio_de ? `<span class="nt-sub"><i class="fas fa-rotate-right"></i> Reenvío del #${fila.reenvio_de}</span>` : '';
                    return `${pvTexto(contextoEco(fila.contexto))}<span class="nt-sub">#${fila.id}</span>${reenvioDe}`;
                },
            },
            {
                className: 'c-estado',
                data: (fila) => {
                    const reenvio = fila.reenvio || {};
                    if (reenvio.sin_saldo && !fila.reenviado_a) {
                        const nota = reenvio.reenviable ? 'Compra envíos y reenvíalo' : (reenvio.motivo_no_reenviable || '');
                        return selloEstadoEco(canal, fila) + (nota ? `<span class="nt-sub">${pvTexto(nota)}</span>` : '');
                    }
                    const error = !fila.reenviado_a && fila.status === 'fallido' && reenvio.ultimo_error;
                    return selloEstadoEco(canal, fila) + (error ? `<span class="nt-error" title="${pvTexto(reenvio.ultimo_error)}">${pvTexto(errorLegibleEco(reenvio.ultimo_error))}</span>` : '');
                },
            },
            {
                className: 'c-fecha',
                data: (fila) => {
                    const f = fechaEco(fila.fecha_creacion);
                    return `<span class="nt-fecha" title="${pvTexto(f.larga)}">${pvTexto(f.corta)}</span>${f.hace ? `<span class="nt-sub">${f.hace}</span>` : ''}`;
                },
            },
            {
                className: 'acc',
                data: (fila) => {
                    const reenvio = fila.reenvio || {};
                    const reenviar = reenvio.reenviable
                        ? `<button type="button" class="pv-btn chico nt-reenviar" title="Reenviar"><i class="fas fa-paper-plane"></i> Reenviar</button>`
                        : '';
                    return `${reenviar}<button type="button" class="pv-btn icono chico nt-ver" title="Ver detalle" aria-label="Ver detalle"><i class="fas fa-eye"></i></button>`;
                },
            },
        ],
        drawCallback: () => actualizarSeleccionEco(canal),
    });
}

function recargarCanalEco(canal, conservarPagina = false) {
    const estado = estadoEco[canal];
    if (!estado || !estado.tabla || !tokenEcoNotificaciones) return;
    estado.cargado = true;
    estado.elegidos.clear();
    estado.tabla.ajax.reload(null, !conservarPagina);
    cargarResumenEco(canal);
}

function cargarResumenEco(canal) {
    if (!tokenEcoNotificaciones) return;
    const filtros = filtrosEco(canal);
    delete filtros.estado;

    $.ajax({
        url: base_url_eco + CANALES_ECO[canal].ruta + '/resumen',
        method: 'GET',
        data: filtros,
        headers: encabezadosEco(),
        dataType: 'json',
    }).done((res) => {
        if (!res.success) return;
        Object.entries(res.data).forEach(([clave, valor]) => {
            $(`#resumen_eco_${canal} [data-cifra=${clave}]`).text(Number(valor || 0).toLocaleString('es-CO'));
        });
        $(`#alerta_eco_${canal}`).text(res.data.no_enviados > 0 ? res.data.no_enviados.toLocaleString('es-CO') : '');
        estadoEco[canal].sinSaldo = Number(res.data.sin_saldo || 0);
        pintarSinSaldoEco(canal);
    }).fail(() => {
        $(`#resumen_eco_${canal} [data-cifra]`).text('—');
    });
}

/** Marca la cifra del resumen que corresponde al estado elegido. */
function marcarResumenEco(canal) {
    const estado = $(`#estado_eco_${canal}`).val() || '';
    $(`#resumen_eco_${canal} > button`).each(function () {
        $(this).attr('aria-pressed', String($(this).data('estado') === estado));
    });
}

/* ---------- Selección para reenviar varios ---------- */

function actualizarSeleccionEco(canal) {
    const estado = estadoEco[canal];
    const $canal = $canalEco(canal);
    const n = estado.elegidos.size;

    $canal.find('.nt-seleccion').prop('hidden', n === 0);
    $canal.find('.nt-cuantos').text(n === 1 ? '1 envío elegido' : `${n} envíos elegidos`);

    const $casillas = $canal.find('.nt-elegir');
    const marcadas = $casillas.filter(':checked').length;
    $canal.find('.nt-todos')
        .prop('checked', $casillas.length > 0 && marcadas === $casillas.length)
        .prop('indeterminate', marcadas > 0 && marcadas < $casillas.length)
        .prop('disabled', $casillas.length === 0);
}

/* ---------- Detalle ---------- */

function abrirDetalleEco(canal, fila) {
    detalleEcoActual = { canal, fila };
    const meta = fila.filter_metadata || {};
    const f = fechaEco(fila.fecha_creacion);
    const datos = [
        [canal === 'whatsapp' ? 'Celular' : 'Correo', pvTexto(destinoEco(canal, fila))],
        ['Tercero', meta.nombre_completo ? pvTexto(meta.nombre_completo) + (meta.numero_documento ? ` <span class="pv-gris">· ${pvTexto(meta.numero_documento)}</span>` : '') : '<span class="pv-gris">—</span>'],
        ['Qué se envió', pvTexto(contextoEco(fila.contexto))],
        ['Estado', selloEstadoEco(canal, fila)],
        ['Creado', pvTexto(f.larga)],
        ['Envío', `#${fila.id}` + (fila.reenvio_de ? ` · reenvío del #${fila.reenvio_de}` : '') + (fila.reenviado_a ? ` · reemplazado por el #${fila.reenviado_a}` : '')],
    ];
    if (fila.reenvio && !fila.reenvio.reenviable && fila.reenvio.motivo_no_reenviable && (fila.status === 'fallido' || fila.reenvio.atascado) && !fila.reenviado_a) {
        datos.push(['No se puede reenviar', `<span class="pv-gris">${pvTexto(fila.reenvio.motivo_no_reenviable)}</span>`]);
    }

    $('#notificacionDetalleTitulo').text(`${canal === 'whatsapp' ? 'WhatsApp' : 'Correo'} #${fila.id}`);
    $('#notificacionDetalleDatos').html(datos.map(([dt, dd]) => `<div><dt>${dt}</dt><dd>${dd}</dd></div>`).join(''));
    $('#notificacionDetalleLinea').html(`<li><span class="nt-punto"><i class="fas fa-spinner fa-spin"></i></span><div><b>Cargando el recorrido…</b></div></li>`);
    $('#notificacionDetalleReenviar').prop('hidden', !(fila.reenvio && fila.reenvio.reenviable));
    $('#notificacionDetalleModal').modal('show');

    $.ajax({
        url: base_url_eco + CANALES_ECO[canal].ruta + '/detail',
        method: 'GET',
        data: { id: fila.id, start: 0, length: 100 },
        headers: encabezadosEco(),
        dataType: 'json',
    }).done((res) => {
        pintarLineaEco(fila, (res.data || []).slice().reverse());
    }).fail((err) => {
        $('#notificacionDetalleLinea').html(`<li class="mal"><span class="nt-punto"><i class="fas fa-plug-circle-xmark"></i></span><div><b>No se pudo cargar el recorrido</b><small>${pvTexto(mensajeErrorEco(err, 'Inténtalo de nuevo.'))}</small></div></li>`);
    });
}

function pintarLineaEco(fila, eventos) {
    const creado = fechaEco(fila.fecha_creacion);
    const items = [`<li class="azul"><span class="nt-punto"><i class="fas fa-inbox"></i></span><div><b>Recibido para enviar</b><small>${pvTexto(creado.larga)}</small></div></li>`];

    eventos.forEach((ev) => {
        const [color, icono, texto] = EVENTOS_ECO[ev.event] || ['', 'fa-circle', ev.event || 'Evento'];
        const extra = (ev.campos_adicionales && ev.campos_adicionales.mensaje) || '';
        const error = ev.error_message ? `<span class="nt-error">${pvTexto(ev.error_message)}${ev.error_code ? ` (código ${pvTexto(ev.error_code)})` : ''}</span>` : '';
        items.push(`<li class="${color}"><span class="nt-punto"><i class="fas ${icono}"></i></span><div>
            <b>${pvTexto(texto)}</b>${extra ? `<small>${pvTexto(extra)}</small>` : ''}${error}
            <small>${pvTexto(fechaEco(ev.fecha_creacion).larga)}</small></div></li>`);
    });

    if (!eventos.length) {
        items.push(`<li><span class="nt-punto"><i class="fas fa-hourglass-half"></i></span><div><b>Sin novedades todavía</b><small>Aquí aparece cada cambio que informe el proveedor.</small></div></li>`);
    }

    $('#notificacionDetalleLinea').html(items.join(''));
}

/* ---------- Reenviar ---------- */

function abrirReenvioEco(canal, filas) {
    const config = CANALES_ECO[canal];
    const uno = filas.length === 1;
    reenvioEcoActual = { canal, ids: filas.map((f) => f.id), fila: uno ? filas[0] : null };

    $('#notificacionReenviarTitulo').text(uno ? `Reenviar ${canal === 'whatsapp' ? 'el WhatsApp' : 'el correo'} #${filas[0].id}` : `Reenviar ${filas.length} envíos`);
    $('#notificacionReenviarCampo').prop('hidden', !uno);
    $('#notificacionReenviarEtiqueta').text(`Enviar al ${config.nombreDestino}`);
    $('#notificacionReenviarDestino')
        .attr({ type: canal === 'email' ? 'email' : 'tel', inputmode: canal === 'email' ? 'email' : 'numeric' })
        .val(uno ? (canal === 'whatsapp' ? String(filas[0].phone || '').replace(/^57(?=\d{10}$)/, '') : filas[0].email) : '');
    $('#notificacionReenviarTexto').text(uno
        ? ''
        : `Se reenviarán a su mismo ${config.nombreDestino}. Si se acaba el saldo, los que falten quedan pendientes.`);
    $('#notificacionReenviarConfirmar').prop('disabled', false).html(`<i class="fas fa-paper-plane"></i> ${uno ? 'Reenviar' : `Reenviar ${filas.length}`}`);

    const dialogo = document.getElementById('notificacionReenviarDialogo');
    dialogo.showModal();
    if (uno) setTimeout(() => $('#notificacionReenviarDestino').trigger('focus').trigger('select'), 50);
}

function confirmarReenvioEco() {
    if (!reenvioEcoActual) return;
    const { canal, ids, fila } = reenvioEcoActual;
    const ruta = CANALES_ECO[canal].ruta;
    const $boton = $('#notificacionReenviarConfirmar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Reenviando…');

    const peticion = fila
        ? { url: `${base_url_eco}${ruta}/${fila.id}/reenviar`, data: { destino: $('#notificacionReenviarDestino').val().trim() } }
        : { url: `${base_url_eco}${ruta}/reenviar`, data: { ids } };

    $.ajax({
        url: peticion.url,
        method: 'POST',
        data: JSON.stringify(peticion.data),
        contentType: 'application/json',
        headers: encabezadosEco(),
        dataType: 'json',
    }).done((res) => {
        document.getElementById('notificacionReenviarDialogo').close();
        $('#notificacionDetalleModal').modal('hide');

        if (fila) {
            agregarToast('exito', 'Reenvío en camino', res.message || 'El envío quedó en cola.', true);
        } else if (res.fallidos > 0) {
            const motivos = [...new Set((res.data || []).filter((r) => !r.ok).map((r) => r.message))].slice(0, 3).join(' ');
            agregarToast('warning', `${res.reenviados} de ${ids.length} reenviados`, motivos);
        } else {
            agregarToast('exito', 'Reenvíos en camino', `${res.reenviados} envíos quedaron en cola.`, true);
        }
        recargarCanalEco(canal, true);
        cargarSaldoEco();
    }).fail((err) => {
        $boton.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Reenviar');
        const res = err.responseJSON || {};
        if (res.codigo === 'sin_saldo' || res.sin_saldo) {
            agregarToast('error', 'Sin saldo', mensajeErrorEco(err, 'Compra envíos para poder reenviar.'));
        } else if (!fila && res.data) {
            const motivos = [...new Set(res.data.map((r) => r.message))].slice(0, 3).join(' ');
            agregarToast('error', 'No se reenvió ninguno', motivos);
        } else {
            agregarToast('error', 'No se pudo reenviar', mensajeErrorEco(err, 'Inténtalo de nuevo.'));
        }
        if (!fila) recargarCanalEco(canal, true);
    });
}

/* ---------- Saldo ---------- */

// Envíos disponibles en Eco. Si Eco no responde, la pantalla sigue funcionando sin las tarjetas.
function cargarSaldoEco() {
    if (!tokenEcoNotificaciones) return;

    $.ajax({
        url: base_url_eco + 'saldo',
        method: 'GET',
        headers: encabezadosEco(),
        dataType: 'json',
    }).done((res) => {
        if (!res.success) return;
        const { whatsapp, email } = res.data;
        saldoEco = { whatsapp, email };
        $('#saldo-eco').html(
            tarjetaSaldoEco('WhatsApp', 'fab fa-whatsapp', whatsapp, 'whatsapp') +
            tarjetaSaldoEco('Correos', 'fas fa-envelope', email, 'email')
        );
        if ($('#notificacionConsumoModal').hasClass('show')) pintarConsumoEco();
        if ($('#notificacionesEmailRedactarModal').hasClass('show')) pintarBotonRedactar();
        Object.keys(CANALES_ECO).forEach(pintarSinSaldoEco);
    }).fail(() => {
        $('#saldo-eco').empty();
    });
}

function tarjetaSaldoEco(titulo, icono, saldo, canal) {
    const numero = (n) => Number(n || 0).toLocaleString('es-CO');
    const enviadosMes = saldo.usados_mes + saldo.excedidos_mes;
    const paquete = (saldo.paquetes || []).find((p) => p.vence);
    const vence = paquete ? ` (${numero(paquete.disponibles)} vencen el ${new Date(`${paquete.vence}T00:00`).toLocaleDateString('es-CO', { day: 'numeric', month: 'long' })})` : '';
    let principal = '';
    let detalle = '';
    let barra = '';
    let aviso = '';
    let comprar = '';

    if (saldo.credencial_propia) {
        principal = 'Cuenta propia';
        detalle = 'Envías con tu propio proveedor: no gasta saldo.';
    } else if (saldo.sin_limite) {
        principal = `${numero(enviadosMes)} <small>enviados este mes</small>`;
        detalle = 'Sin límite por ahora.' + (saldo.saldo_comprado > 0 ? ` Comprados: ${numero(saldo.saldo_comprado)}${vence}.` : '');
    } else {
        const gratis = saldo.gratis_por_mes;
        const usados = Math.min(saldo.usados_mes, gratis);
        const porcentaje = gratis > 0 ? Math.round(usados * 100 / gratis) : 100;
        const agotado = saldo.disponibles <= 0;
        const pocos = !agotado && saldo.disponibles <= Math.ceil(gratis * 0.1);
        const color = agotado ? 'mal' : (pocos ? 'ojo' : '');

        const hoy = new Date();
        const renueva = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 1).toLocaleDateString('es-CO', { day: 'numeric', month: 'long' });
        const partes = [];
        if (gratis > 0) partes.push(`Gratis del mes: ${numero(usados)} de ${numero(gratis)} usados`);
        if (saldo.saldo_comprado > 0) partes.push(`Comprados: ${numero(saldo.saldo_comprado)}${vence}`);

        principal = `${numero(saldo.disponibles)} <small>disponibles</small>`;
        detalle = partes.join(' · ') || 'Sin envíos gratis ni comprados.';
        if (gratis > 0) {
            barra = `<div class="nt-barra" role="progressbar" aria-label="Gratis del mes usados" aria-valuenow="${porcentaje}" aria-valuemin="0" aria-valuemax="100"><span class="${color}" style="width: ${porcentaje}%;"></span></div>
                <p class="nt-renueva">Los ${numero(gratis)} gratis vuelven el ${renueva}</p>`;
        }

        // Comprar: solo quien paga y en el canal que se puede acabar. Resaltado si ya no le quedan
        if (puedeComprarEnviosEco()) comprar = agotado || pocos ? 'principal' : 'normal';

        const documentos = canal === 'email' ? 'Las facturas se siguen creando, pero el correo no le llega al cliente' : 'Los documentos se siguen creando, pero el WhatsApp no le llega al cliente';
        if (agotado && saldo.bloquea_sin_saldo) aviso = `Se acabaron tus envíos. ${documentos} hasta que tengas saldo.`;
        else if (agotado) aviso = `Se acabaron tus envíos. Por ahora siguen saliendo (${numero(saldo.excedidos_mes)} sin saldo este mes).`;
        else if (pocos) aviso = `Te quedan pocos envíos${saldo.bloquea_sin_saldo ? ': cuando se acaben, no saldrán hasta que compres' : ''}.`;
    }

    return `<div class="pv-caja nt-saldo">
            <i class="${icono}" aria-hidden="true"></i>
            <div class="w-100">
                <h4>${titulo}</h4>
                <strong>${principal}</strong>
                <p>${detalle}</p>
                ${barra}
                ${aviso ? `<p class="mal">${aviso}</p>` : ''}
                ${saldo.credencial_propia && !comprar ? '' : `<div class="nt-saldo-acciones">
                    ${saldo.credencial_propia ? '' : `<button type="button" class="nt-ver-consumo" data-canal="${canal}">Ver detalle del consumo <i class="fas fa-chevron-right" aria-hidden="true"></i></button>`}
                    ${comprar ? `<button type="button" class="pv-btn chico nt-comprar${comprar === 'principal' ? ' principal' : ''}" data-canal="${canal}"><i class="fas fa-cart-shopping" aria-hidden="true"></i> Comprar más</button>` : ''}
                </div>`}
            </div>
        </div>`;
}

/* ---------- No salieron por falta de saldo ---------- */

/** ¿Ya puede volver a enviar? Con saldo (o sin límite) se ofrece reenviar; sin saldo, comprar. */
function haySaldoEco(canal) {
    const s = saldoEco && saldoEco[canal];
    if (!s) return false;
    return !!(s.credencial_propia || s.sin_limite || s.disponibles > 0);
}

function pintarSinSaldoEco(canal) {
    const estado = estadoEco[canal];
    const n = (estado && estado.sinSaldo) || 0;
    const $aviso = $canalEco(canal).find('.nt-sin-saldo');
    $aviso.prop('hidden', n === 0);
    if (!n) return;

    const numero = (x) => Number(x).toLocaleString('es-CO');
    const nombre = canal === 'email' ? (n === 1 ? 'correo' : 'correos') : (n === 1 ? 'WhatsApp' : 'mensajes de WhatsApp');
    const s = saldoEco && saldoEco[canal];
    const puede = haySaldoEco(canal);
    const limite = s && !s.sin_limite && !s.credencial_propia ? s.disponibles : null;

    let texto = `${numero(n)} ${nombre} no ${n === 1 ? 'salió' : 'salieron'} por falta de saldo.`;
    if (!puede) texto += ' Compra envíos y podrás reenviarlos desde aquí.';
    else if (limite !== null && limite < n) texto += ` Tienes ${numero(limite)} disponibles: se reenvían hasta donde alcance.`;
    else texto += ' Ya tienes saldo: puedes reenviarlos.';

    $aviso.find('.nt-sin-saldo-texto').text(texto);
    $aviso.find('.nt-reenviar-sin-saldo').prop('hidden', !puede)
        .find('span').text(n === 1 ? 'Reenviar' : `Reenviar ${numero(Math.min(n, 100))}`);
    $aviso.find('.nt-comprar').prop('hidden', puede || !puedeComprarEnviosEco());
}

/** Reenvía los que no salieron por saldo: hasta 100 a la vez, con los filtros de fecha y tercero actuales. */
function reenviarSinSaldoEco(canal) {
    const filtros = filtrosEco(canal);
    filtros.estado = 'sin_saldo';
    const $boton = $canalEco(canal).find('.nt-reenviar-sin-saldo').prop('disabled', true);

    $.ajax({
        url: base_url_eco + CANALES_ECO[canal].ruta + '/list',
        method: 'GET',
        data: Object.assign({ draw: 1, start: 0, length: 100 }, filtros),
        headers: encabezadosEco(),
        dataType: 'json',
    }).done((res) => {
        const filas = (res.data || []).filter((f) => f.reenvio && f.reenvio.reenviable);
        if (!filas.length) {
            agregarToast('info', 'Nada para reenviar', 'Esos envíos ya no se pueden reenviar: el contenido se guarda 30 días.', true);
            recargarCanalEco(canal, true);
            return;
        }
        abrirReenvioEco(canal, filas);
    }).fail((err) => {
        agregarToast('error', 'No se pudo cargar', mensajeErrorEco(err, 'Inténtalo de nuevo.'));
    }).always(() => $boton.prop('disabled', false));
}

/* ---------- Eventos ---------- */

// Pestañas: el canal se carga la primera vez que se abre
$(document).on('shown.bs.tab', '#notificacionesEco .nt-canales .nav-link', function () {
    const canal = $(this).attr('aria-controls');
    if (!estadoEco[canal]) return;
    if (!estadoEco[canal].cargado) recargarCanalEco(canal);
    else estadoEco[canal].tabla.columns.adjust();
});

// Cambiar un filtro recarga la lista y el resumen
$(document).on('change', '#notificacionesEco .nt-canal select, #notificacionesEco .nt-canal input[type=date]', function () {
    const canal = $(this).closest('.nt-canal').data('canal');
    marcarResumenEco(canal);
    recargarCanalEco(canal);
});

$(document).on('click', '#notificacionesEco .nt-actualizar', function () {
    recargarCanalEco($(this).closest('.nt-canal').data('canal'), true);
    cargarSaldoEco();
});

// Buscar mientras se escribe (con una pausa para no consultar por cada letra)
let buscarEcoEspera = null;
$(document).on('input', '#notificacionesEco .nt-buscar input', function () {
    const canal = $(this).closest('.nt-canal').data('canal');
    const texto = $(this).val().trim();
    clearTimeout(buscarEcoEspera);
    buscarEcoEspera = setTimeout(() => {
        estadoEco[canal].elegidos.clear();
        estadoEco[canal].tabla.search(texto).draw();
    }, 400);
});

// Una cifra del resumen filtra por ese grupo; tocarla de nuevo quita el filtro
$(document).on('click', '#notificacionesEco .nt-resumen > button', function () {
    const canal = $(this).closest('.nt-canal').data('canal');
    const $estado = $(`#estado_eco_${canal}`);
    const grupo = $(this).data('estado') || '';
    const actual = $estado.val() || '';
    const nuevo = grupo && grupo === actual ? '' : grupo;

    // Los grupos que no son un estado del combo se agregan como opción oculta
    if (nuevo && !$estado.find(`option[value="${nuevo}"]`).length) {
        $estado.append(new Option($(this).find('.nt-dt').text().trim(), nuevo, false, false)).find(`option[value="${nuevo}"]`).prop('hidden', true);
    }
    $estado.val(nuevo).trigger('change');
});

$(document).on('change', '#notificacionesEco .nt-elegir', function () {
    const canal = $(this).closest('.nt-canal').data('canal');
    const id = Number($(this).val());
    if (this.checked) estadoEco[canal].elegidos.add(id);
    else estadoEco[canal].elegidos.delete(id);
    $(this).closest('tr').toggleClass('elegido', this.checked);
    actualizarSeleccionEco(canal);
});

$(document).on('change', '#notificacionesEco .nt-todos', function () {
    const $canal = $(this).closest('.nt-canal');
    $canal.find('.nt-elegir').prop('checked', this.checked).trigger('change');
});

$(document).on('click', '#notificacionesEco .nt-quitar-seleccion', function () {
    const $canal = $(this).closest('.nt-canal');
    estadoEco[$canal.data('canal')].elegidos.clear();
    $canal.find('.nt-elegir').prop('checked', false).closest('tr').removeClass('elegido');
    actualizarSeleccionEco($canal.data('canal'));
});

$(document).on('click', '#notificacionesEco .nt-reenviar-seleccion', function () {
    const canal = $(this).closest('.nt-canal').data('canal');
    const ids = [...estadoEco[canal].elegidos];
    if (!ids.length) return;
    abrirReenvioEco(canal, ids.map((id) => ({ id })));
});

function filaEco(boton) {
    const $tr = $(boton).closest('tr');
    const canal = $tr.closest('.nt-canal').data('canal');
    return { canal, fila: estadoEco[canal].tabla.row($tr).data() };
}

$(document).on('click', '#notificacionesEco .nt-ver', function () {
    const { canal, fila } = filaEco(this);
    if (fila) abrirDetalleEco(canal, fila);
});

$(document).on('click', '#notificacionesEco .nt-reenviar', function () {
    const { canal, fila } = filaEco(this);
    if (fila) abrirReenvioEco(canal, [fila]);
});

// Abrir el detalle al hacer clic en la fila (no en sus botones ni casillas)
$(document).on('click', '#notificacionesEco .nt-tabla tbody tr[data-id] td', function (e) {
    if ($(e.target).closest('button, input, a, [data-ficha-nit]').length) return;
    const { canal, fila } = filaEco(this);
    if (fila) abrirDetalleEco(canal, fila);
});

$(document).on('click', '#notificacionDetalleReenviar', function () {
    if (!detalleEcoActual) return;
    abrirReenvioEco(detalleEcoActual.canal, [detalleEcoActual.fila]);
});

$(document).on('submit', '#notificacionReenviarForm', function (e) {
    e.preventDefault();
    confirmarReenvioEco();
});

/* ---------- Detalle del consumo y compra de envíos ---------- */

function puedeComprarEnviosEco() {
    return Number($('#saldo-eco').data('comprar')) === 1;
}

// Los paquetes se compran en Portafolio ERP (Suscripción), con el mismo pago de los componentes.
// canal: el que se muestra primero en la compra (se pueden comprar los dos a la vez)
function irAComprarEnviosEco(canal) {
    canal = typeof canal === 'string' ? canal : 'email';
    $('#notificacionConsumoModal').modal('hide');
    comprarEnviosPortafolio(canal); // sistema.js: entra a Portafolio ERP y abre la compra
}

function abrirConsumoEco(canal) {
    if (!saldoEco || !saldoEco[canal]) return;
    consumoEcoCanal = canal;
    pintarConsumoEco();
    $('#notificacionConsumoModal').modal('show');

}

function pintarConsumoEco() {
    const canal = consumoEcoCanal;
    const s = saldoEco && saldoEco[canal];
    if (!s) return;

    const numero = (n) => Number(n || 0).toLocaleString('es-CO');
    const fecha = (iso, opciones) => new Date(iso.length === 10 ? `${iso}T00:00` : iso).toLocaleDateString('es-CO', opciones);
    const nombre = canal === 'email' ? 'correos' : 'mensajes de WhatsApp';
    const mes = new Date().toLocaleDateString('es-CO', { month: 'long', year: 'numeric' });
    const comprados = s.comprados_mes || 0;
    const total = s.usados_mes + comprados + s.excedidos_mes;
    const agotado = !s.sin_limite && s.disponibles <= 0;
    let html = '';

    if (agotado) {
        html += `<div class="nt-aviso-saldo"><i class="fas fa-circle-exclamation"></i><span>${s.bloquea_sin_saldo
            ? `Se acabaron tus ${nombre}. Los nuevos no saldrán hasta que compres un paquete: ${canal === 'email' ? 'las facturas se siguen creando, pero sin el correo al cliente' : 'los documentos se siguen creando, pero sin el WhatsApp al cliente'}.`
            : `Se acabaron tus ${nombre}. Por ahora siguen saliendo y quedan contados como enviados sin saldo.`}</span></div>`;
    }

    // Este mes
    const cifra = (titulo, valor, nota, clase = '') => `<div class="${clase}"><span>${titulo}</span><strong>${valor}</strong>${nota ? `<small>${nota}</small>` : ''}</div>`;
    html += `<section class="nt-seccion"><h6>Este mes · ${pvTexto(mes)}</h6><div class="nt-mes">`;
    html += cifra('Enviados', numero(total), '');
    if (s.sin_limite) {
        html += cifra('Disponibles', 'Sin límite', 'Por ahora no gastan saldo');
    } else {
        if (s.gratis_por_mes > 0) html += cifra('Gratis del mes', `${numero(Math.min(s.usados_mes, s.gratis_por_mes))} <small style="display:inline">de ${numero(s.gratis_por_mes)}</small>`, 'Se renuevan el 1 de cada mes');
        html += cifra('De paquetes', numero(comprados), 'Se usan cuando se acaban los gratis');
        if (s.excedidos_mes > 0) html += cifra('Sin saldo', numero(s.excedidos_mes), 'Salieron sin envíos disponibles', 'mal');
        html += cifra('Disponibles hoy', numero(s.disponibles), '', agotado ? 'mal' : '');
    }
    html += '</div></section>';

    // Paquetes vigentes
    const paquetes = s.paquetes || [];
    html += '<section class="nt-seccion"><h6>Paquetes vigentes</h6>';
    if (!paquetes.length) {
        html += `<p class="nt-vacio-sec">No tienes paquetes con ${nombre} disponibles.</p>`;
    } else {
        html += '<ul class="nt-paquetes">' + paquetes.map((p) => {
            const cantidad = p.cantidad || p.disponibles;
            const usados = Math.max(cantidad - p.disponibles, 0);
            const porcentaje = cantidad ? Math.round(usados * 100 / cantidad) : 0;
            return `<li>
                    <span><b>${numero(p.disponibles)}</b> disponibles <small>de ${numero(cantidad)}</small></span>
                    <small>${p.vence ? `Vence el ${fecha(p.vence, { day: 'numeric', month: 'long', year: 'numeric' })}` : 'No vence'}</small>
                    <div class="nt-barra" role="progressbar" aria-label="Usados del paquete" aria-valuenow="${porcentaje}" aria-valuemin="0" aria-valuemax="100"><span style="width: ${porcentaje}%;"></span></div>
                </li>`;
        }).join('') + '</ul>';
        if (paquetes.length > 1) html += '<p class="nt-vacio-sec mt-2">Se gasta primero el que vence antes.</p>';
    }
    html += '</section>';

    // Compras: se ven en Portafolio ERP (Suscripción)
    if (false) {
        html += '<section class="nt-seccion"><h6>Compras</h6>';
        const compras = comprasEnviosEco === null ? null : comprasEnviosEco.filter((c) => c.tipo === canal);
        if (compras === null) {
            html += '<p class="nt-vacio-sec"><i class="fas fa-spinner fa-spin"></i> Cargando compras...</p>';
        } else if (!compras.length) {
            html += `<p class="nt-vacio-sec">Todavía no has comprado ${nombre}.</p>`;
        } else {
            const estados = { 1: ['ok', 'Aprobado'], 2: ['ojo', 'En proceso'], 0: ['mal', 'Rechazado'] };
            html += '<table><thead><tr><th>Fecha</th><th>Paquete</th><th class="der">Valor</th><th>Estado</th></tr></thead><tbody>' + compras.map((c) => {
                const [clase, texto] = estados[c.estado] || estados[0];
                const estado = c.estado === 1 && !c.cargada ? ['ojo', 'Cargando'] : [clase, texto];
                return `<tr>
                        <td>${c.fecha ? fecha(c.fecha, { day: '2-digit', month: 'short', year: 'numeric' }) : ''}</td>
                        <td>${pvTexto(c.nombre)}</td>
                        <td class="der">$ ${numero(c.valor)}</td>
                        <td><span class="pv-sello ${estado[0]}">${estado[1]}</span></td>
                    </tr>`;
            }).join('') + '</tbody></table>';
        }
        html += '</section>';
    }

    $('#notificacionConsumoTitulo').text(canal === 'email' ? 'Consumo de correos' : 'Consumo de WhatsApp');
    $('#notificacionConsumoCuerpo').html(html);
    $('#notificacionConsumoComprar').prop('hidden', !puedeComprarEnviosEco() || s.sin_limite);
}

$(document).on('click', '#notificacionesEco .nt-ver-consumo', function () {
    abrirConsumoEco($(this).data('canal'));
});

$(document).on('click', '#notificacionesEco .nt-comprar', function () { irAComprarEnviosEco($(this).data('canal')); });
$(document).on('click', '#notificacionConsumoComprar', function () { irAComprarEnviosEco(consumoEcoCanal); });

// Aviso de envíos que no salieron por falta de saldo
$(document).on('click', '#notificacionesEco .nt-ver-sin-saldo', function () {
    const canal = $(this).closest('.nt-canal').data('canal');
    $(`#estado_eco_${canal}`).val('sin_saldo').trigger('change');
});

$(document).on('click', '#notificacionesEco .nt-reenviar-sin-saldo', function () {
    reenviarSinSaldoEco($(this).closest('.nt-canal').data('canal'));
});

/* ============================================================
   Redactar correo o WhatsApp (propio de Máximo)
   Solo llega a quien tiene inmueble o cuota extra / multa.
   ============================================================ */

var quillEditorNotify = null;
var uploadedFilesNotify = [];
var pondNotificaciones = null;
var $comboEmailNitRedactar = null;
var $comboEmailZonaRedactar = null;
var limpiarInputFileNotificaciones = false;
var channelEmailGeneral = pusher.subscribe('facturacion-email-'+localStorage.getItem("notificacion_code"));

const MAX_WHATSAPP_REDACTAR = 1000;
let canalRedactar = 'email';
let alcanceRedactar = null;      // respuesta de notificaciones-destinatarios
let pedidoAlcanceRedactar = 0;   // descarta respuestas viejas
let esperaAlcanceRedactar = null;

const $modalRedactar = () => $('#notificacionesEmailRedactarModal');

function iniciarRedactarEco() {
    quillEditorNotify = null; // el de una apertura anterior ya no está en pantalla
    uploadedFilesNotify = [];
    if (document.querySelector('#email-files')) initFilesPEco();
    initCombosRedactarEco();
}

/* ---------- Adjunto (FilePond) ---------- */

function initFilesPEco() {
    pondNotificaciones = FilePond.create(document.querySelector('#email-files'), {
        allowImagePreview: true,
        imagePreviewUpscale: true,
        allowMultiple: false,   // los jobs envían un solo archivo
        maxFiles: 1,
        instantUpload: true,
        credits: false,
        labelIdle: 'Arrastra el archivo aquí o <span class="filepond--label-action">búscalo</span>',
        labelFileProcessing: 'Subiendo',
        labelFileProcessingComplete: 'Listo',
        labelFileProcessingError: 'No se pudo subir',
        labelTapToCancel: 'toca para cancelar',
        labelTapToRetry: 'toca para reintentar',
        labelTapToUndo: 'toca para quitar',
    });

    pondNotificaciones.setOptions({
        server: {
            process: {
                url: '/archivos-cache',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json',
                },
                onload: (response) => {
                    const subido = JSON.parse(response);
                    uploadedFilesNotify = [{ id: subido.id, url: subido.path }];
                    return subido.path;
                },
                onerror: (response) => {
                    console.error('Error al subir el archivo: ', response);
                }
            },
            revert: {
                url: '/archivos-cache',
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
            }
        }
    });

    pondNotificaciones.on('addfile', estadoAdjuntoRedactar);
    pondNotificaciones.on('processfilestart', estadoAdjuntoRedactar);
    pondNotificaciones.on('processfile', estadoAdjuntoRedactar);
    pondNotificaciones.on('processfileabort', estadoAdjuntoRedactar);

    clearFilesInputNotificaciones();
}

function clearFilesInputNotificaciones() {
    uploadedFilesNotify = [];
    if (!pondNotificaciones) return;
    pondNotificaciones.off('removefile');
    pondNotificaciones.removeFiles();
    pondNotificaciones.on('removefile', (error, file) => {
        uploadedFilesNotify = [];
        estadoAdjuntoRedactar();
        if (error || limpiarInputFileNotificaciones) {
            limpiarInputFileNotificaciones = false;
            return;
        }
        const id = file.getMetadata('id');
        if (!id) return; // solo estaba en caché: FilePond ya lo revirtió
        $.ajax({
            url: base_url + 'archivo-general',
            method: 'DELETE',
            data: JSON.stringify({ id, relationType: file.getMetadata('relation_type') }),
            headers: headers,
            dataType: 'json',
        }).fail((res) => {
            agregarToast('error', 'No se pudo quitar el archivo', res.message);
        });
    });
}

/** Mientras un archivo sube no se puede enviar (antes bloqueaba siempre que no hubiera adjunto). */
function adjuntoSubiendoRedactar() {
    if (!pondNotificaciones) return false;
    const { PROCESSING_QUEUED, PROCESSING } = FilePond.FileStatus;
    return pondNotificaciones.getFiles().some((f) => f.status === PROCESSING || f.status === PROCESSING_QUEUED);
}

function estadoAdjuntoRedactar() {
    pintarVistaWhatsappRedactar();
    pintarBotonRedactar();
}

/* ---------- Combos ---------- */

function opcionesComboRedactar(url, placeholder, extra = {}) {
    return {
        theme: 'bootstrap-5',
        dropdownParent: $modalRedactar(),
        delay: 250,
        placeholder,
        allowClear: true,
        width: '100%',
        language: {
            noResults: () => 'No hay resultados',
            searching: () => 'Buscando…',
            inputTooShort: () => 'Escribe 1 o más caracteres',
        },
        ajax: {
            url,
            headers: headers,
            dataType: 'json',
            data: (params) => ({ search: params.term, ...extra }),
            processResults: (data) => ({ results: data.data }),
        }
    };
}

function initCombosRedactarEco() {
    // Solo copropietarios o residentes con inmueble o cuota extra
    $comboEmailNitRedactar = $('#id_nit_redactar_email').select2(
        opcionesComboRedactar('api/inmueble-combo', 'Busca por nombre, documento o apartamento', { facturables: 1 })
    );
    $comboEmailZonaRedactar = $('#id_zona_redactar_email').select2(
        opcionesComboRedactar('api/zona-combo', 'Selecciona una zona')
    );
}

/* ---------- Para quién ---------- */

function paraRedactar() {
    return $('input[name="redactar_para"]:checked').val() || 'todos';
}

/** Lo que se manda al backend: solo el filtro que corresponde a la opción elegida. */
function filtroRedactar() {
    const para = paraRedactar();
    return {
        id_zona: para === 'zona' ? ($comboEmailZonaRedactar.val() || null) : null,
        id_nit: para === 'persona' ? ($comboEmailNitRedactar.val() || null) : null,
    };
}

function cambiarParaRedactar() {
    const para = paraRedactar();
    $('#redactarCampoZona').prop('hidden', para !== 'zona');
    $('#redactarCampoPersona').prop('hidden', para !== 'persona');
    if (para === 'zona' && !$comboEmailZonaRedactar.val()) setTimeout(() => $comboEmailZonaRedactar.select2('open'), 50);
    if (para === 'persona' && !$comboEmailNitRedactar.val()) setTimeout(() => $comboEmailNitRedactar.select2('open'), 50);
    pedirAlcanceRedactar();
}

function pedirAlcanceRedactar() {
    clearTimeout(esperaAlcanceRedactar);
    const para = paraRedactar();
    const filtro = filtroRedactar();
    const $caja = $('#redactarAlcance').removeClass('ok mal');

    if ((para === 'zona' && !filtro.id_zona) || (para === 'persona' && !filtro.id_nit)) {
        alcanceRedactar = null;
        $caja.html(`<i class="fas fa-circle-info"></i><div>${para === 'zona' ? 'Elige la zona para ver a cuántos les llega.' : 'Busca a la persona que recibirá el mensaje.'}</div>`);
        pintarBotonRedactar();
        return;
    }

    alcanceRedactar = null;
    $caja.html('<i class="fas fa-spinner fa-spin"></i><div>Contando destinatarios…</div>');
    pintarBotonRedactar();

    const pedido = ++pedidoAlcanceRedactar;
    esperaAlcanceRedactar = setTimeout(() => {
        $.ajax({
            url: base_url + 'notificaciones-destinatarios',
            method: 'GET',
            data: { canal: canalRedactar, ...filtro },
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            if (pedido !== pedidoAlcanceRedactar || !res.success) return;
            alcanceRedactar = res.data;
            pintarAlcanceRedactar();
        }).fail(() => {
            if (pedido !== pedidoAlcanceRedactar) return;
            alcanceRedactar = null;
            $caja.html('<i class="fas fa-triangle-exclamation"></i><div>No pudimos contar los destinatarios. Puedes enviar igual.</div>');
            pintarBotonRedactar();
        });
    }, 150);
}

function pintarAlcanceRedactar() {
    const a = alcanceRedactar;
    const $caja = $('#redactarAlcance').removeClass('ok mal');
    if (!a) return;

    const n = (x) => Number(x || 0).toLocaleString('es-CO');
    const dato = canalRedactar === 'email' ? 'correo' : 'celular';
    const para = paraRedactar();

    if (a.fuera) {
        $caja.addClass('mal').html(`<i class="fas fa-user-slash"></i><div><strong>Esta persona no tiene inmueble ni cuota extra.</strong> Solo se les escribe a copropietarios y residentes activos.</div>`);
        pintarBotonRedactar();
        return;
    }

    const extras = [];
    if (a.sin_contacto) extras.push(`${n(a.sin_contacto)} sin ${dato} registrado`);
    if (a.apagados) extras.push(`${n(a.apagados)} con las notificaciones apagadas`);

    let titulo;
    if (para === 'persona') {
        titulo = a.reciben ? `Le llega a esta persona.` : `A esta persona no le llega: ${a.sin_contacto ? `no tiene ${dato}` : 'tiene las notificaciones apagadas'}.`;
    } else {
        const donde = para === 'zona' ? ' de esta zona' : '';
        titulo = a.reciben
            ? `Le llega a <strong>${n(a.reciben)}</strong> de ${n(a.copropietarios)} ${a.copropietarios === 1 ? 'copropietario' : 'copropietarios'}${donde}.`
            : `<strong>Nadie${donde} lo recibiría</strong>: ninguno tiene ${dato} o todos tienen las notificaciones apagadas.`;
    }

    const lista = para !== 'persona' && extras.length
        ? `<ul>${extras.map((e) => `<li>${e}</li>`).join('')}</ul>`
        : '';

    $caja.addClass(a.reciben ? 'ok' : 'mal')
        .html(`<i class="fas ${a.reciben ? 'fa-circle-check' : 'fa-circle-exclamation'}"></i><div>${titulo}${lista}</div>`);
    pintarBotonRedactar();
}

/* ---------- Mensaje ---------- */

function obtenerContenidoCorreo() {
    if (!quillEditorNotify) return '';
    return quillEditorNotify.getText().trim() ? quillEditorNotify.root.innerHTML : '';
}

function plantillaWhatsappRedactar() {
    return $('input[name="tipo_envio_whatsapp"]:checked').val() || 'general_text';
}

function pintarContadorWhatsappRedactar() {
    const largo = ($('#whatsapp_mensaje').val() || '').length;
    $('#contador_whatsapp').text(`${largo.toLocaleString('es-CO')} / ${MAX_WHATSAPP_REDACTAR.toLocaleString('es-CO')}`);
    $('#contador_whatsapp_caja')
        .toggleClass('cerca', largo >= MAX_WHATSAPP_REDACTAR * 0.9 && largo < MAX_WHATSAPP_REDACTAR)
        .toggleClass('lleno', largo >= MAX_WHATSAPP_REDACTAR);
}

function pintarVistaWhatsappRedactar() {
    const texto = $('#whatsapp_mensaje').val() || '';
    const conPdf = plantillaWhatsappRedactar() === 'general_media';
    const archivo = pondNotificaciones && pondNotificaciones.getFiles()[0];
    const hora = new Date().toLocaleTimeString('es-CO', { hour: 'numeric', minute: '2-digit' });

    const adjunto = conPdf
        ? `<div class="adjunto"><i class="fas fa-file-pdf"></i>${archivo ? pvTexto(archivo.filename) : 'Documento.pdf'}</div>`
        : '';
    const cuerpo = texto.trim() ? pvTexto(texto) : '<span class="vacio">Tu mensaje aparecerá aquí</span>';
    $('#redactarVistaWhatsapp').html(`${adjunto}${cuerpo}<time>${hora}</time>`);
}

function pintarAdjuntoRedactar() {
    const whatsapp = canalRedactar === 'whatsapp';
    const conPdf = plantillaWhatsappRedactar() === 'general_media';
    $('#contenedor_archivos').prop('hidden', whatsapp && !conPdf);
    $('#redactarAdjuntoTitulo').text(whatsapp ? 'Documento PDF' : 'Adjunto');
    $('#redactarAdjuntoNota').text(whatsapp ? 'Obligatorio · un archivo' : 'Opcional · un archivo');
}

/* ---------- Pie: saldo y botón ---------- */

function pintarSaldoRedactar() {
    const s = saldoEco && saldoEco[canalRedactar];
    const $saldo = $('#redactarSaldo').removeClass('mal').empty();
    if (!s) return;
    if (s.credencial_propia || s.sin_limite) {
        $saldo.text('Envíos sin límite');
        return;
    }
    const n = (x) => Number(x || 0).toLocaleString('es-CO');
    const disponibles = Number(s.disponibles || 0);
    const necesarios = alcanceRedactar ? alcanceRedactar.reciben : 0;
    const nombre = canalRedactar === 'email' ? 'correos' : 'WhatsApp';

    if (disponibles <= 0) {
        $saldo.addClass('mal').html(`Sin saldo de ${nombre}: quedarán pendientes hasta que compres. ${puedeComprarEnviosEco() ? '<a class="nr-comprar">Comprar</a>' : ''}`);
    } else if (necesarios > disponibles) {
        $saldo.addClass('mal').html(`Tienes ${n(disponibles)} disponibles: ${n(necesarios - disponibles)} quedarán pendientes. ${puedeComprarEnviosEco() ? '<a class="nr-comprar">Comprar</a>' : ''}`);
    } else {
        $saldo.text(`${n(disponibles)} ${nombre} disponibles`);
    }
}

function pintarBotonRedactar() {
    const para = paraRedactar();
    const a = alcanceRedactar;
    const adicionales = canalRedactar === 'email' ? $('#correos_adicionales_email').val() : $('#whatsapp_adicionales_email').val();
    const hayAdicionales = !!(adicionales || '').trim();

    const $btn = canalRedactar === 'email' ? $('#sendEmailRedactado') : $('#sendWhatsappRedactado');
    const nombre = canalRedactar === 'email' ? 'correo' : 'WhatsApp';
    let texto = `Enviar ${nombre}`;
    if (a && a.reciben && para !== 'persona') texto = `Enviar a ${a.reciben.toLocaleString('es-CO')}`;

    const faltaFiltro = (para === 'zona' && !filtroRedactar().id_zona) || (para === 'persona' && !filtroRedactar().id_nit);
    const nadie = a && !a.reciben && !hayAdicionales;

    $btn.find('span').text(texto);
    $btn.prop('disabled', faltaFiltro || nadie || adjuntoSubiendoRedactar());
    // La prueba usa los datos de los copropietarios elegidos: sin ninguno no hay nada que probar
    $('#redactarPrueba').prop('disabled', faltaFiltro || !(a && a.reciben) || adjuntoSubiendoRedactar());
    pintarSaldoRedactar();
}

/* ---------- Abrir y limpiar ---------- */

function clearFormNotificaciones() {
    limpiarInputFileNotificaciones = true;
    $('input[name="redactar_para"][value="todos"]').prop('checked', true);
    $('input[name="tipo_envio_whatsapp"][value="general_text"]').prop('checked', true);
    $comboEmailNitRedactar && $comboEmailNitRedactar.val(null).trigger('change.select2');
    $comboEmailZonaRedactar && $comboEmailZonaRedactar.val(null).trigger('change.select2');
    $('#redactarCampoZona, #redactarCampoPersona').prop('hidden', true);
    $('#asunto_email, #correos_adicionales_email, #whatsapp_adicionales_email, #whatsapp_mensaje').val('');
    $('#form-notificaciones-email').removeClass('was-validated');
    $modalRedactar().find('.modal-content').removeClass('enviando');

    if (quillEditorNotify) {
        quillEditorNotify.setContents([]);
    } else {
        quillEditorNotify = new Quill('#editor-correo', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            },
            placeholder: 'Escribe aquí el mensaje para los copropietarios…'
        });
    }

    clearFilesInputNotificaciones();
}

function abrirRedactarEco(canal) {
    canalRedactar = canal;
    clearFormNotificaciones();

    const email = canal === 'email';
    $modalRedactar().find('.modal-content').attr('data-canal', canal);
    $('#redactarIcono').attr('class', email ? 'fas fa-envelope' : 'fab fa-whatsapp');
    $('#textNotificacionesRedactar').text(email ? 'Redactar correo' : 'Redactar WhatsApp');

    pintarContadorWhatsappRedactar();
    pintarVistaWhatsappRedactar();
    pintarAdjuntoRedactar();
    pedirAlcanceRedactar();
    if (!saldoEco) cargarSaldoEco();

    $modalRedactar().modal('show');
}

$(document).on('shown.bs.modal', '#notificacionesEmailRedactarModal', function () {
    if (canalRedactar === 'email') $('#asunto_email').trigger('focus');
    else $('#whatsapp_mensaje').trigger('focus');
});

$(document).on('click', '#redactarEmail', () => abrirRedactarEco('email'));
$(document).on('click', '#redactarWhatsapp', () => abrirRedactarEco('whatsapp'));

$(document).on('change', 'input[name="redactar_para"]', cambiarParaRedactar);
$(document).on('change', '#id_zona_redactar_email, #id_nit_redactar_email', pedirAlcanceRedactar);
$(document).on('input', '#correos_adicionales_email, #whatsapp_adicionales_email', pintarBotonRedactar);

$(document).on('change', 'input[name="tipo_envio_whatsapp"]', function () {
    pintarAdjuntoRedactar();
    pintarVistaWhatsappRedactar();
});

$(document).on('input', '#whatsapp_mensaje', function () {
    pintarContadorWhatsappRedactar();
    pintarVistaWhatsappRedactar();
});

$(document).on('click', '#notificacionesEmailRedactarModal .nr-comprar', function () {
    irAComprarEnviosEco(canalRedactar);
});

/* ---------- Enviar ---------- */

function validarRedactar() {
    if (canalRedactar === 'email') {
        if (!$('#asunto_email').val().trim()) return ['Falta el asunto', 'Escribe un asunto para que sepan de qué se trata.', '#asunto_email'];
        if (!obtenerContenidoCorreo()) return ['Falta el mensaje', 'Escribe el contenido del correo.', null];
    } else {
        if (!$('#whatsapp_mensaje').val().trim()) return ['Falta el mensaje', 'Escribe el texto del WhatsApp.', '#whatsapp_mensaje'];
        if (plantillaWhatsappRedactar() === 'general_media' && !uploadedFilesNotify.length) {
            return ['Falta el PDF', 'Adjunta el documento o cambia a "Solo texto".', null];
        }
    }
    if (adjuntoSubiendoRedactar()) return ['Archivo subiendo', 'Espera a que el archivo termine de subir.', null];
    return null;
}

function enviarRedactarEco(prueba = null) {
    if (prueba && prueba.type) prueba = null; // llamado desde un clic: es el evento, no una prueba
    const error = validarRedactar();
    if (error) {
        agregarToast('error', error[0], error[1]);
        if (error[2]) $(error[2]).trigger('focus');
        else if (canalRedactar === 'email' && quillEditorNotify) quillEditorNotify.focus();
        return;
    }

    const email = canalRedactar === 'email';
    const filtro = filtroRedactar();
    const data = email
        ? {
            mensaje: obtenerContenidoCorreo(),
            asunto: $('#asunto_email').val().trim(),
            ...filtro,
            correos: $('#correos_adicionales_email').val(),
            archivos: uploadedFilesNotify,
        }
        : {
            plantilla: plantillaWhatsappRedactar(),
            mensaje: $('#whatsapp_mensaje').val(),
            ...filtro,
            numeros: $('#whatsapp_adicionales_email').val(),
            archivos: plantillaWhatsappRedactar() === 'general_media' ? uploadedFilesNotify : [],
        };

    if (prueba) {
        data.prueba_destino = prueba.destino;
        data.prueba_cantidad = prueba.cantidad;
    }

    const $contenido = $modalRedactar().find('.modal-content').addClass('enviando');
    const canal = canalRedactar;

    $.ajax({
        url: base_url + (email ? 'email-send' : 'whatsapp-send'),
        method: 'POST',
        data: JSON.stringify(data),
        headers: headers,
        dataType: 'json',
    }).done((res) => {
        $contenido.removeClass('enviando');
        if (!res.success) {
            agregarToast('error', 'No se pudo enviar', res.message || '');
            return;
        }
        cargarSaldoEco();
        if (prueba) {
            // El modal sigue abierto: si la prueba sale bien, se envía de verdad sin volver a redactar
            agregarToast('exito', 'Prueba en camino', `Te llegarán ${prueba.cantidad} ${email ? 'correos' : 'WhatsApp'} a ${prueba.destino}, cada uno con los datos de un copropietario.`, true);
            return;
        }
        $modalRedactar().modal('hide');
        recargarCanalEco(canal, true);
        agregarToast('exito', 'En camino', res.message || (email ? 'Los correos se están enviando.' : 'Los WhatsApp se están enviando.'), true);
    }).fail((err) => {
        $contenido.removeClass('enviando');
        const mensaje = err.responseJSON ? err.responseJSON.message : 'Revisa tu conexión e intenta de nuevo.';
        agregarToast('error', 'No se pudo enviar', arreglarMensajeError(mensaje));
    });
}

$(document).on('click', '#sendEmailRedactado, #sendWhatsappRedactado', () => enviarRedactarEco());

/* ---------- Prueba: todos los mensajes a mí, con los datos de cada copropietario ---------- */

$(document).on('click', '#redactarPrueba', function () {
    const error = validarRedactar();
    if (error) {
        agregarToast('error', error[0], error[1]);
        return;
    }

    const email = canalRedactar === 'email';
    const clave = email ? 'redactar_prueba_email' : 'redactar_prueba_whatsapp';
    const sugerido = localStorage.getItem(clave) || (email ? ($(this).data('email') || '') : '');
    const reciben = alcanceRedactar ? alcanceRedactar.reciben : 0;
    const maximo = Math.max(1, Math.min(100, reciben || 1));
    const opciones = [1, 5, 10, 20, 50, 100].filter((n) => n <= maximo);
    if (!opciones.includes(maximo)) opciones.push(maximo);
    const porDefecto = Math.min(10, maximo);

    Swal.fire({
        title: 'Enviarme una prueba',
        html: `<div class="nr-prueba">
                <p>Te llegan a ti, uno por copropietario, con su nombre y sus datos tal como lo recibirían ellos.
                   A los copropietarios no les llega nada.</p>
                <label for="redactarPruebaDestino">${email ? 'Tu correo' : 'Tu celular'}</label>
                <input id="redactarPruebaDestino" type="${email ? 'email' : 'tel'}" value="${$('<i>').text(sugerido).html()}"
                       placeholder="${email ? 'tucorreo@ejemplo.com' : '3001234567'}" autocomplete="off">
                <label for="redactarPruebaCantidad">¿Cuántos?</label>
                <select id="redactarPruebaCantidad">
                    ${opciones.map((n) => `<option value="${n}" ${n === porDefecto ? 'selected' : ''}>${n} ${n === 1 ? (email ? 'correo' : 'mensaje') : (email ? 'correos' : 'mensajes')}${n === reciben ? ' (todos)' : ''}</option>`).join('')}
                </select>
                <small><i class="fas fa-coins"></i> Cada mensaje de prueba gasta saldo como un envío normal.</small>
            </div>`,
        // Dentro del modal de redactar: si queda afuera, Bootstrap le quita el foco y no deja escribir
        target: document.getElementById('notificacionesEmailRedactarModal'),
        showCancelButton: true,
        confirmButtonText: 'Enviarme la prueba',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusConfirm: false,
        didOpen: () => {
            const campo = document.getElementById('redactarPruebaDestino');
            campo.focus();
            campo.select();
        },
        preConfirm: () => {
            let destino = $('#redactarPruebaDestino').val().trim();
            if (email) {
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(destino)) {
                    Swal.showValidationMessage('Escribe un correo válido.');
                    return false;
                }
            } else {
                destino = destino.replace(/\D/g, '').replace(/^57(?=3\d{9}$)/, '');
                if (!/^3\d{9}$/.test(destino)) {
                    Swal.showValidationMessage('Escribe un celular de 10 dígitos, por ejemplo 3001234567.');
                    return false;
                }
            }
            return { destino, cantidad: Number($('#redactarPruebaCantidad').val()) };
        },
    }).then((r) => {
        if (!r.isConfirmed) return;
        localStorage.setItem(clave, r.value.destino);
        enviarRedactarEco(r.value);
    });
});

channelEmailGeneral.bind('notificaciones', function(data) {
    cargarSaldoEco();
    if (data.tipo == 'exito') {
        let mensaje = data.prueba
            ? `Se enviaron ${data.total_envios} de prueba a ${data.prueba}.`
            : `Total enviados: ${data.total_envios}`;
        agregarToast('exito', data.prueba ? 'Prueba enviada' : 'Envíos terminados', mensaje, true);
        if (data.message) agregarToast('error', 'Envíos sin salir', data.message);
    } else {
        const errorMessage = data.message || 'Falló el envío';
        agregarToast('error', 'Error en el envío', errorMessage, true);
    }
});

var facturaiones_table = null;
var $comboPeriodoFacturaciones = null;
var filtroRapidoFacturaciones = '';
var buscarFacturacionesTimer = null;
let channelEmailNofiticacion = pusher.subscribe('facturacion-email-'+localStorage.getItem("notificacion_code"));
let channelFacturaNofiticacion = pusher.subscribe('facturacion-factura-'+localStorage.getItem("notificacion_code"));

/* ---------- Ayudas ---------- */

function fcTexto(valor) {
    return $('<i>').text(valor == null ? '' : valor).html().replace(/"/g, '&quot;');
}

function fcNumero(valor) {
    return Number(valor || 0).toLocaleString('es-CO');
}

function fcMonto(valor) {
    return (parseFloat(valor) || 0).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/** Celda de dinero: los ceros atenuados para que resalten los valores. */
function fcCelda(valor) {
    return parseFloat(valor) ? fcMonto(valor) : '<span class="fc-cero">0,00</span>';
}

function fcError(err, porDefecto) {
    var res = err && err.responseJSON;
    if (res && res.message) return typeof res.message === 'string' ? res.message : arreglarMensajeError(res.message);
    return porDefecto || 'Inténtalo de nuevo.';
}

function filtrosFacturaciones() {
    return {
        factura_fisica: $("#nit_fisica_facturaciones").is(':checked') ? '1' : '',
        periodo: formatoFechaFacturacion(),
        id_nit: $("#id_nit_facturaciones").val() || '',
        id_zona: $("#id_zona_facturaciones").val() || '',
    };
}

function opcionesSelect2Facturaciones(placeholder, url) {
    return {
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: placeholder,
        allowClear: true,
        language: {
            noResults: () => "No hay resultado",
            searching: () => "Buscando..",
            inputTooShort: () => "Por favor introduce 1 o más caracteres",
        },
        ajax: {
            url: url,
            headers: headers,
            dataType: 'json',
            data: (params) => ({ search: params.term }),
            processResults: (data) => ({ results: data.data }),
        }
    };
}

/* ---------- Inicio ---------- */

function facturacionesInit() {
    filtroRapidoFacturaciones = '';

    facturaiones_table = $('#FacturacionesInformeTable').DataTable({
        pageLength: 20,
        dom: 'rt<"fc-pie"ip>',
        paging: true,
        ordering: false,
        responsive: false,
        processing: true,
        serverSide: true,
        deferLoading: 0,
        language: Object.assign({}, lenguajeDatatable, {
            processing: '<i class="fas fa-spinner fa-spin"></i> Cargando…',
            emptyTable: '<div class="fc-vacio"><i class="fas fa-building"></i><strong>No hay copropietarios para mostrar</strong>Solo aparecen los terceros con inmueble o cuota extra que tengan movimientos.</div>',
            zeroRecords: '<div class="fc-vacio"><i class="fas fa-magnifying-glass"></i><strong>Nada coincide</strong>Prueba con otra búsqueda o quita el filtro.</div>',
        }),
        ajax: {
            type: "GET",
            headers: headers,
            url: base_url + 'facturaciones',
            data: function (d) {
                Object.assign(d, filtrosFacturaciones());
                d.filtro = filtroRapidoFacturaciones;
                d.search = { value: $('#buscar_facturaciones').val() || '' };
                delete d.columns;
            },
            dataSrc: function (res) {
                pintarResumenFacturaciones(res.resumen);
                return res.data || [];
            },
            error: function (err) {
                $('#FacturacionesInformeTable_processing').hide();
                agregarToast('error', 'No se pudo cargar', fcError(err));
            },
        },
        columns: [
            {
                className: 'c-ubicacion',
                data: (row) => row.apartamentos ? fcTexto(row.apartamentos) : '<span class="fc-cero">Sin inmueble</span>',
            },
            {
                data: (row) => {
                    var marcas = [];
                    if (row.inmuebles) marcas.push(`<span class="fc-sello azul"><i class="fas fa-building"></i> ${row.inmuebles === 1 ? '1 inmueble' : row.inmuebles + ' inmuebles'}</span>`);
                    if (row.cuotas_extras) marcas.push(`<span class="fc-sello ojo"><i class="fas fa-receipt"></i> ${row.cuotas_extras === 1 ? '1 cuota extra' : row.cuotas_extras + ' cuotas extras'}</span>`);
                    return `<span class="fc-nombre">${fcTexto(row.nombre_nit || 'Sin nombre')}</span>
                        <span class="fc-sub">${fcTexto(row.numero_documento || '')}</span>
                        ${marcas.length ? `<span class="fc-marcas">${marcas.join('')}</span>` : ''}`;
                },
            },
            { data: (row) => fcCelda(row.saldo_anterior), className: 'der' },
            { data: (row) => fcCelda(row.total_facturas), className: 'der' },
            { data: (row) => fcCelda(row.total_abono), className: 'der' },
            {
                className: 'der',
                data: (row) => {
                    var saldo = parseFloat(row.saldo_final) || 0;
                    if (saldo > 0.009) return `<span class="mal">${fcMonto(saldo)}</span>`;
                    if (saldo < -0.009) return `<span class="ok" title="Saldo a favor">${fcMonto(saldo)}</span><span class="fc-sub">a favor</span>`;
                    return '<span class="ok"><i class="fas fa-check"></i> Al día</span>';
                },
            },
            {
                data: (row) => {
                    var correo = [row.email, row.email_1, row.email_2].find((c) => c && String(c).trim());
                    var celular = [row.telefono_1, row.telefono_2].find((t) => t && String(t).trim());
                    return (correo
                            ? `<span class="fc-contacto" title="${fcTexto(correo)}"><i class="fas fa-envelope"></i>${fcTexto(correo)}</span>`
                            : '<span class="fc-contacto falta"><i class="fas fa-envelope"></i>Sin correo</span>')
                        + (celular
                            ? `<span class="fc-contacto"><i class="fas fa-phone"></i>${fcTexto(celular)}</span>`
                            : '<span class="fc-contacto falta"><i class="fas fa-phone"></i>Sin celular</span>');
                },
            },
            {
                className: 'acc',
                data: (row) => {
                    var tieneCorreo = [row.email, row.email_1, row.email_2].some((c) => c && String(c).trim());
                    var tieneCelular = [row.telefono_1, row.telefono_2].some((t) => t && String(t).trim());
                    var html = `<button type="button" class="fc-btn icono imprimir-facturaciones" data-id="${row.id_nit}" title="Ver factura en PDF" aria-label="Ver factura en PDF"><i class="fa-solid fa-file-pdf"></i></button>`;
                    html += `<button type="button" class="fc-btn icono imprimir-pazysalvo" data-id="${row.id_nit}" title="Paz y salvo" aria-label="Paz y salvo"><i class="fa-solid fa-file-circle-check"></i></button>`;
                    if (tieneTokenEco && enviar_facturas) {
                        html += `<button type="button" class="fc-btn icono enviar-facturaciones" data-id="${row.id}" title="${tieneCorreo ? 'Enviar por correo' : 'No tiene correo'}" aria-label="Enviar por correo" ${tieneCorreo ? '' : 'disabled'}><i class="fas fa-envelope"></i></button>`;
                    }
                    if (tieneTokenEco && whatsapp_facturas) {
                        html += `<button type="button" class="fc-btn icono whatsapp-facturaciones" data-id="${row.id}" title="${tieneCelular ? 'Enviar por WhatsApp' : 'No tiene celular'}" aria-label="Enviar por WhatsApp" ${tieneCelular ? '' : 'disabled'}><i class="fa-brands fa-whatsapp"></i></button>`;
                    }
                    return html;
                },
            },
        ],
    });

    facturaiones_table.on('click', '.imprimir-facturaciones', function () {
        window.open("/facturacion-show-pdf?id_nit=" + $(this).data('id') + "&periodo=" + formatoFechaFacturacion(), "_blank");
    });

    facturaiones_table.on('click', '.imprimir-pazysalvo', function () {
        window.open("/paz-y-salvo-nit?id_nit=" + $(this).data('id') + "&periodo=" + formatoFechaFacturacion(), "_blank");
    });

    facturaiones_table.on('click', '.enviar-facturaciones', function () {
        var data = getDataById($(this).data('id'), facturaiones_table);
        if (data) enviarUnaFacturacion('email', data, $(this));
    });

    facturaiones_table.on('click', '.whatsapp-facturaciones', function () {
        var data = getDataById($(this).data('id'), facturaiones_table);
        if (data) enviarUnaFacturacion('whatsapp', data, $(this));
    });

    $('#id_nit_facturaciones').select2(opcionesSelect2Facturaciones('Todos', 'api/inmueble-combo'));
    $('#id_zona_facturaciones').select2(opcionesSelect2Facturaciones('Todas', 'api/zona-combo'));

    $comboPeriodoFacturaciones = $('#periodo_facturaciones').select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: "Seleccione un periodo",
        ajax: {
            url: base_url + 'periodo-facturacion-combo',
            headers: headers,
            dataType: 'json',
            processResults: (data) => ({ results: data.data }),
        }
    });

    if (periodo_facturaciones) {
        var newOption = new Option(periodo_facturaciones.text, periodo_facturaciones.id, true, true);
        $comboPeriodoFacturaciones.append(newOption).trigger('change');
    }

    if (periodo_facturaciones) {
        facturaiones_table.ajax.reload();
    } else {
        pintarResumenFacturaciones(null);
    }

    $("#periodo_facturaciones, #id_nit_facturaciones, #id_zona_facturaciones, #nit_fisica_facturaciones").on('change', function () {
        recargarFacturaciones();
    });

    cargarEnviosFacturaciones();
}

function recargarFacturaciones() {
    if (!facturaiones_table || !$("#periodo_facturaciones").val()) return;
    facturaiones_table.ajax.reload();
}

/* ---------- Cifras, avisos y filtros rápidos ---------- */

function pintarResumenFacturaciones(resumen) {
    var $cifras = $('#facturacionesCifras');
    if (!resumen) {
        $cifras.find('[data-cifra]').text('—').removeClass('mal ok');
        $('#facturacionesAvisos').empty();
        $('#facturacionesFiltros [data-conteo]').text('');
        return;
    }

    $cifras.find('[data-cifra=nits]').text(fcNumero(resumen.nits));
    ['saldo_anterior', 'total_facturas', 'total_abono', 'saldo_final'].forEach((clave) => {
        $cifras.find(`[data-cifra=${clave}]`).text('$ ' + fcMonto(resumen[clave]));
    });
    $cifras.find('[data-cifra=saldo_final]')
        .toggleClass('mal', resumen.saldo_final > 0.009)
        .toggleClass('ok', resumen.saldo_final <= 0.009);

    Object.entries(resumen.conteos || {}).forEach(([clave, valor]) => {
        $(`#facturacionesFiltros [data-conteo=${clave}]`).text(fcNumero(valor));
    });

    // Avisos: datos que impiden que la factura llegue
    var avisos = [];
    var c = resumen.conteos || {};
    if (tieneTokenEco && enviar_facturas && c.sin_correo > 0) {
        avisos.push(`<button type="button" data-filtro="sin_correo"><i class="fas fa-envelope-circle-check"></i>
            ${fcNumero(c.sin_correo)} ${c.sin_correo === 1 ? 'copropietario no tiene' : 'copropietarios no tienen'} correo: no recibirán la factura por email.
            <i class="fas fa-chevron-right"></i></button>`);
    }
    if (tieneTokenEco && whatsapp_facturas && c.sin_celular > 0) {
        avisos.push(`<button type="button" data-filtro="sin_celular"><i class="fas fa-mobile-screen"></i>
            ${fcNumero(c.sin_celular)} ${c.sin_celular === 1 ? 'copropietario no tiene' : 'copropietarios no tienen'} celular: no recibirán la factura por WhatsApp.
            <i class="fas fa-chevron-right"></i></button>`);
    }
    $('#facturacionesAvisos').html(avisos.join(''));
}

function elegirFiltroFacturaciones(filtro) {
    filtroRapidoFacturaciones = filtro || '';
    $('#facturacionesFiltros button').each(function () {
        $(this).attr('aria-pressed', String(($(this).data('filtro') || '') === filtroRapidoFacturaciones));
    });
    recargarFacturaciones();
}

$(document).on('click', '#facturacionesInforme #facturacionesFiltros button, #facturacionesInforme #facturacionesAvisos button', function () {
    elegirFiltroFacturaciones($(this).data('filtro'));
});

$(document).on('input', '#facturacionesInforme #buscar_facturaciones', function () {
    clearTimeout(buscarFacturacionesTimer);
    buscarFacturacionesTimer = setTimeout(recargarFacturaciones, 350);
});

/* ---------- Consumo de envíos (Eco) ---------- */

function cargarEnviosFacturaciones() {
    var $caja = $('#facturacionesEnvios');
    if (!tieneTokenEco || !$caja.length) return;

    $.ajax({
        url: base_url_eco + 'saldo',
        method: 'GET',
        headers: { Authorization: tieneTokenEco, Accept: 'application/json' },
        dataType: 'json',
    }).done((res) => {
        if (!res.success) return $caja.empty();
        var whatsapp = res.data.whatsapp;
        var email = res.data.email;
        var comprar = Number($caja.data('comprar')) === 1 && [whatsapp, email].some((s) => s && !s.sin_limite && !s.credencial_propia);

        $caja.html(
            saldoEnviosFacturaciones('WhatsApp', 'fa-brands fa-whatsapp', whatsapp) +
            saldoEnviosFacturaciones('Correos', 'fas fa-envelope', email) +
            (comprar ? `<div class="fc-envios-comprar"><button type="button" class="fc-btn principal" id="facturacionesComprarEnvios" data-canal="${canalPorComprar(whatsapp, email)}"><i class="fas fa-cart-shopping"></i> Comprar envíos</button></div>` : '')
        );
    }).fail(() => {
        $caja.empty(); // si Eco no responde, el informe sigue funcionando sin el consumo
    });
}

/** El canal que se ofrece primero al comprar: el que tiene menos envíos disponibles. */
function canalPorComprar(whatsapp, email) {
    const quedan = (s) => (!s || s.sin_limite || s.credencial_propia) ? Infinity : s.disponibles;
    return quedan(whatsapp) < quedan(email) ? 'whatsapp' : 'email';
}

$(document).on('click', '#facturacionesComprarEnvios', function () {
    comprarEnviosPortafolio($(this).data('canal'));
});

function saldoEnviosFacturaciones(titulo, icono, saldo) {
    if (!saldo) return '';
    var enviadosMes = (saldo.usados_mes || 0) + (saldo.excedidos_mes || 0);
    var paquete = (saldo.paquetes || []).find((p) => p.vence);
    var vence = paquete
        ? ` · ${fcNumero(paquete.disponibles)} vencen el ${new Date(`${paquete.vence}T00:00`).toLocaleDateString('es-CO', { day: 'numeric', month: 'long' })}`
        : '';
    var cifra = '';
    var nota = '';
    var barra = '';
    var aviso = '';

    if (saldo.credencial_propia) {
        cifra = `<span class="cifra">Cuenta propia</span>`;
        nota = 'Envías con tu propio proveedor: no gasta saldo.';
    } else if (saldo.sin_limite) {
        cifra = `<span class="cifra">${fcNumero(enviadosMes)} <small>enviados este mes</small></span>`;
        nota = 'Sin límite por ahora' + (saldo.saldo_comprado > 0 ? ` · comprados: ${fcNumero(saldo.saldo_comprado)}${vence}` : '');
    } else {
        var gratis = saldo.gratis_por_mes || 0;
        var total = gratis + (saldo.saldo_comprado || 0); // lo que había para gastar este mes
        var agotado = saldo.disponibles <= 0;
        var pocos = !agotado && saldo.disponibles <= Math.max(Math.ceil((gratis || 10) * 0.1), 5);
        var color = agotado ? 'mal' : (pocos ? 'ojo' : '');
        var usadoPct = total > 0 ? Math.min(100, Math.round((total - saldo.disponibles) * 100 / total)) : 100;

        cifra = `<span class="cifra ${color}">${fcNumero(saldo.disponibles)} <small>disponibles</small></span>`;
        barra = `<div class="fc-barra-uso ${color}" role="img" aria-label="Usado el ${usadoPct}%"><b style="width: ${usadoPct}%"></b></div>`;
        var partes = [`${fcNumero(enviadosMes)} enviados este mes`];
        if (gratis > 0) partes.push(`gratis: ${fcNumero(Math.min(saldo.usados_mes, gratis))} de ${fcNumero(gratis)}`);
        if (saldo.saldo_comprado > 0) partes.push(`comprados: ${fcNumero(saldo.saldo_comprado)}${vence}`);
        nota = partes.join(' · ');

        if (agotado && saldo.bloquea_sin_saldo) aviso = 'Sin saldo: las facturas que envíes quedan en espera hasta que compres.';
        else if (agotado) aviso = `Sin saldo: por ahora siguen saliendo (${fcNumero(saldo.excedidos_mes)} de más este mes).`;
        else if (pocos) aviso = 'Te quedan pocos envíos.';
    }

    return `<dl class="fc-saldo">
        <i class="${icono}" aria-hidden="true"></i>
        <div>
            <dt>${titulo}</dt>
            <dd>${cifra}${barra}<span class="nota">${nota}</span>${aviso ? `<span class="aviso">${aviso}</span>` : ''}</dd>
        </div>
    </dl>`;
}

/* ---------- Envíos ---------- */

function enviarUnaFacturacion(canal, data, $boton) {
    var esCorreo = canal === 'email';
    Swal.fire({
        title: esCorreo ? '¿Enviar la factura por correo?' : '¿Enviar la factura por WhatsApp?',
        text: `Se enviará la factura de ${data.nombre_nit}${data.apartamentos ? ' (' + data.apartamentos + ')' : ''}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1d4ed8',
        cancelButtonText: 'Cancelar',
        confirmButtonText: 'Enviar',
        reverseButtons: true,
    }).then((result) => {
        if (!result.isConfirmed) return;
        var icono = $boton.html();
        $boton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: base_url + (esCorreo ? 'facturacion-email' : 'facturacion-whatsapp'),
            method: 'GET',
            data: { factura_fisica: '', periodo: formatoFechaFacturacion(), id_nit: data.id_nit },
            headers: headers,
            dataType: 'json',
        }).done(() => {
            agregarToast('info', 'Enviando', 'Te avisamos cuando la factura haya salido.', true);
            setTimeout(cargarEnviosFacturaciones, 4000);
        }).fail((err) => {
            agregarToast('error', 'No se pudo enviar', fcError(err));
        }).always(() => {
            $boton.prop('disabled', false).html(icono);
        });
    });
}

function enviarVariasFacturaciones(canal) {
    var esCorreo = canal === 'email';
    var total = Number($('#facturacionesFiltros [data-conteo=todos]').text().replace(/\./g, '')) || 0;
    var $boton = $(esCorreo ? '#enviarEmailFacturas' : '#enviarWhatsappFacturas');

    Swal.fire({
        title: esCorreo ? '¿Enviar las facturas por correo?' : '¿Enviar las facturas por WhatsApp?',
        html: `Se enviarán las facturas de los copropietarios filtrados${total ? ` (<b>${fcNumero(total)}</b>)` : ''}.<br>
            <small>Cada envío descuenta de tu saldo. Los que no tengan ${esCorreo ? 'correo' : 'celular'} se omiten.</small>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1d4ed8',
        cancelButtonText: 'Cancelar',
        confirmButtonText: 'Enviar',
        reverseButtons: true,
    }).then((result) => {
        if (!result.isConfirmed) return;
        var icono = $boton.html();
        $boton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Enviando…');

        $.ajax({
            url: base_url + (esCorreo ? 'facturacion-email' : 'facturacion-whatsapp'),
            method: 'GET',
            data: filtrosFacturaciones(),
            headers: headers,
            dataType: 'json',
        }).done(() => {
            agregarToast('info', 'Enviando facturas', 'Te avisamos cuando hayan salido.', true);
            setTimeout(cargarEnviosFacturaciones, 8000);
        }).fail((err) => {
            agregarToast('error', 'No se pudo enviar', fcError(err));
        }).always(() => {
            $boton.prop('disabled', false).html(icono);
        });
    });
}

$(document).on('click', '#containner-facturaciones #enviarEmailFacturas', () => enviarVariasFacturaciones('email'));
$(document).on('click', '#containner-facturaciones #enviarWhatsappFacturas', () => enviarVariasFacturaciones('whatsapp'));

$(document).on('click', '#containner-facturaciones #imprimirMultipleFacturacion', function () {
    var $boton = $(this);

    Swal.fire({
        title: '¿Imprimir las facturas?',
        text: 'Se generan en PDF las facturas de los copropietarios filtrados. Te avisamos al terminar cada parte.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1d4ed8',
        cancelButtonText: 'Cancelar',
        confirmButtonText: 'Generar PDF',
        reverseButtons: true,
    }).then((result) => {
        if (!result.isConfirmed) return;
        var icono = $boton.html();
        $boton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generando…');

        $.ajax({
            url: base_url + 'facturacion-multiple',
            method: 'POST',
            data: JSON.stringify(filtrosFacturaciones()),
            headers: headers
        }).done((res) => {
            agregarToast('info', 'Generando facturas en PDF', res.message, true);
        }).fail((err) => {
            agregarToast('error', 'No se pudo generar', fcError(err));
        }).always(() => {
            $boton.prop('disabled', false).html(icono);
        });
    });
});

function formatoFechaFacturacion() {
    var periodo = String($("#periodo_facturaciones").val() || '');
    if (periodo.length < 8) return '';
    return `${periodo.slice(0, 4)}-${periodo.slice(4, 6)}-${periodo.slice(6, 8)}`;
}

function formatInmuebleRecibo (inmueble) {
    if (inmueble.loading) return inmueble.text;
    var persona = '';
    if (inmueble && inmueble.personas && inmueble.personas.length) {
        persona = ' - ' + inmueble.personas[0].nit.nombre_completo
    }
    return inmueble.text + persona;
}

function formatInmuebleReciboSelection (inmueble) {
    var persona = '';
    if (inmueble && inmueble.personas && inmueble.personas.length) {
        persona = ' - ' + inmueble.personas[0].nit.nombre_completo
    }
    return inmueble.text + persona;
}

/* ---------- Notificaciones en vivo ---------- */

channelEmailNofiticacion.bind('notificaciones', function(data) {
    if (data.message) agregarToast('error', 'Envíos sin salir', data.message);
    if (data.tipo === 'error') return;

    agregarToast('exito', 'Facturas enviadas', `Total de facturas enviadas: ${data.total_envios}`, true);
    cargarEnviosFacturaciones();
});

channelFacturaNofiticacion.bind('notificaciones', function(data) {
    // Las rutas relativas son del bucket de DigitalOcean
    function buildFullUrl(url) {
        if (!url.startsWith('http://') && !url.startsWith('https://')) {
            const baseUrl = 'https://porfaolioerpbucket.nyc3.digitaloceanspaces.com';
            return baseUrl + (url.startsWith('/') ? url : '/' + url);
        }
        return url;
    }

    if (data.action === 3) {
        // Una parte del PDF quedó lista
        agregarToast('exito', 'PDF generado', data.message || 'Una parte de las facturas se generó con éxito.', true);
        if (data.urf_factura) window.open(buildFullUrl(data.urf_factura), "_blank");
    } else if (data.action === 4) {
        agregarToast('error', 'Error en PDF', data.message || 'Falló una de las partes de las facturas.', true);
    } else {
        agregarToast(data.tipo || 'info', 'Proceso en curso', data.message || 'Procesando sus facturas...', true);
    }
});

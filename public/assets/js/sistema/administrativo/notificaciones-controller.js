var $comboEmailNit = null;
var $comboEmailZona = null;
var email_eco_table = null;
var quillEditorNotify = null;
var uploadedFilesNotify = [];
var pondNotificaciones = null;
var emailFilterCorreos = null;
var whatsapp_eco_table = null;
var id_email_eco_filter = null;
var $comboEmailEcoEmail = null;
var id_whatsapp_eco_filter = null;
var $comboEmailEcoWhatsapp = null;
var $comboEmailNitRedactar = null;
var email_eco_detalle_table = null;
var whatsapp_eco_detalle_table = null;
var limpiarInputFileNotificaciones = false;
var channelEmailGeneral = pusher.subscribe('facturacion-email-'+localStorage.getItem("notificacion_code"));

function notificacionesInit() {
    quillEditorNotify = null; // el de una apertura anterior ya no está en pantalla
    uploadedFilesNotify = [];
    $('#contenedor_archivos').hide();
    initFilesPEco();
    initFechasEco();
    initTablesEco();
    initCombosEco();

    cargarSaldoEco();
    $('.water').hide();
}

function initFilesPEco() {
    pondNotificaciones = FilePond.create(document.querySelector('#email-files'), {
        allowImagePreview: true,
        imagePreviewUpscale: true,
        allowMultiple: true,
        instantUpload: true,
    });

    $('.filepond--credits').remove();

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
                    const uploadedImagePath = JSON.parse(response);
                    uploadedFilesNotify.push({
                        'id': uploadedImagePath.id,
                        'url': uploadedImagePath.path
                    });
                    return uploadedImagePath.path;
                },
                onerror: (response) => {
                    console.error('Error al subir la imagen: ', response);
                }
            },
            revert: {
                url: '/archivos-cache',
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                onload: (response) => {
                    // Aquí también puedes actualizar el array si necesitas
                    console.log('Archivo revertido del servidor: ',response);
                }
            }
        }
    });

    pondNotificaciones.on('addfile', actualizarEstadopondNotificaciones);
    pondNotificaciones.on('processfile', actualizarEstadopondNotificaciones);
    pondNotificaciones.on('processfileprogress', actualizarEstadopondNotificaciones);
    pondNotificaciones.on('removefile', actualizarEstadopondNotificaciones);

    clearFilesInputNotificaciones();
}

function clearFormNotificaciones() {
    limpiarInputFileNotificaciones = true;
    $("#id_nit_email").val('').change();
    $("#id_zona_email").val('').change();
    $("#asunto_email").val('');
    $("#correos_adicionales_email").val('');
    
    if (quillEditorNotify) {
        quillEditorNotify.setContents([]);
    } else {
        quillEditorNotify = new Quill('#editor-correo', {
            theme: 'snow',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            },
            placeholder: 'Redacta tu mensaje aquí...'
        });
    }

    clearFilesInputNotificaciones();
}

function clearFilesInputNotificaciones() {
    uploadedFilesNotify = [];
    pondNotificaciones.off('removefile');
    pondNotificaciones.removeFiles();
    pondNotificaciones.on('removefile', (error, file) => {
        if (error) {
            console.error('Error al eliminar archivo:', error);
            return;
        }

        const id = file.getMetadata('id');
        const relationType = file.getMetadata('relation_type');

        if (limpiarInputFileNotificaciones) {
            limpiarInputFileNotificaciones = false;
            return;
        }

        $.ajax({
            url: base_url + 'archivo-general',
            method: 'DELETE',
            data: JSON.stringify({
                id: id,
                relationType: relationType
            }),
            headers: headers,
            dataType: 'json',
        }).done((res) => {
        }).fail((res) => {
            agregarToast('error', 'Eliminación errada', res.message);
        });
    });
}

function actualizarEstadopondNotificaciones() {
    const algunArchivoCargando = pondNotificaciones.getFiles().some(file => file.status === 5);
    $("#sendEmailRedactado").prop("disabled", !algunArchivoCargando);
}

// Envíos disponibles en Eco. Si Eco no responde, la pantalla sigue funcionando sin las tarjetas.
function cargarSaldoEco() {
    if (!tokenEcoNotificaciones) return;

    $.ajax({
        url: base_url_eco + 'saldo',
        method: 'GET',
        headers: {
            "Authorization": tokenEcoNotificaciones,
            "Accept": "application/json"
        },
        dataType: 'json',
    }).done((res) => {
        if (!res.success) return;
        const { whatsapp, email } = res.data;
        // Solo a quien puede pagar y cuando hay algún envío que se pueda acabar
        const comprar = $('#saldo-eco').data('comprar') && [whatsapp, email].some((s) => !s.sin_limite && !s.credencial_propia);
        $('#saldo-eco').html(
            tarjetaSaldoEco('WhatsApp', 'fab fa-whatsapp text-success', whatsapp) +
            tarjetaSaldoEco('Correos', 'fas fa-envelope text-warning', email) +
            (comprar ? '<div class="col-12 mb-3"><a class="btn btn-primary mb-0" href="/envios/comprar" target="_blank" rel="noopener">Comprar envíos</a></div>' : '')
        );
    }).fail(() => {
        $('#saldo-eco').empty();
    });
}

function tarjetaSaldoEco(titulo, icono, saldo) {
    const numero = (n) => Number(n || 0).toLocaleString('es-CO');
    const enviadosMes = saldo.usados_mes + saldo.excedidos_mes;
    const paquete = (saldo.paquetes || []).find((p) => p.vence);
    const vence = paquete ? ` (${numero(paquete.disponibles)} vencen el ${new Date(`${paquete.vence}T00:00`).toLocaleDateString('es-CO', { day: 'numeric', month: 'long' })})` : '';
    let principal = '';
    let detalle = '';
    let aviso = '';

    if (saldo.credencial_propia) {
        principal = 'Cuenta propia';
        detalle = 'Envías con tu propio proveedor: no gasta saldo.';
    } else if (saldo.sin_limite) {
        principal = `${numero(enviadosMes)} <span class="text-sm font-weight-normal">enviados este mes</span>`;
        detalle = 'Sin límite por ahora.';
        if (saldo.saldo_comprado > 0) detalle += ` Comprados: ${numero(saldo.saldo_comprado)}${vence}.`;
    } else {
        const gratis = saldo.gratis_por_mes;
        const usados = Math.min(saldo.usados_mes, gratis);
        const porcentaje = gratis > 0 ? Math.round(usados * 100 / gratis) : 100;
        const agotado = saldo.disponibles <= 0;
        const pocos = !agotado && saldo.disponibles <= Math.ceil(gratis * 0.1);
        const color = agotado ? 'danger' : (pocos ? 'warning' : 'success');

        principal = `<span class="text-${color}">${numero(saldo.disponibles)}</span> <span class="text-sm font-weight-normal">disponibles</span>`;
        detalle = `Gratis usados este mes: ${numero(usados)} de ${numero(gratis)} · Comprados: ${numero(saldo.saldo_comprado)}${vence}
            <div class="progress mt-2" style="height: 5px;">
                <div class="progress-bar bg-${color}" role="progressbar" style="width: ${porcentaje}%; height: 5px;" aria-valuenow="${porcentaje}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>`;

        if (agotado && saldo.bloquea_sin_saldo) {
            aviso = 'Se acabaron tus envíos. Los mensajes nuevos no saldrán hasta que tengas saldo.';
        } else if (agotado) {
            aviso = `Se acabaron tus envíos. Por ahora los mensajes siguen saliendo (${numero(saldo.excedidos_mes)} sin saldo este mes).`;
        } else if (pocos) {
            aviso = 'Te quedan pocos envíos.';
        }
    }

    return `
        <div class="col-12 col-md-6 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <i class="${icono} me-3" aria-hidden="true" style="font-size: 1.8rem;"></i>
                        <div class="w-100">
                            <p class="text-xs mb-0 font-weight-bold">${titulo}</p>
                            <h5 class="mb-0 font-weight-bolder">${principal}</h5>
                            <div class="text-xs text-secondary">${detalle}</div>
                            ${aviso ? `<p class="text-xs text-danger font-weight-bold mb-0 mt-2">${aviso}</p>` : ''}
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
}

function initFechasEco() {
    var fechaEcoNow = new Date();
    var fechaDesde = fechaEcoNow.getFullYear()+'-'+("0" + (fechaEcoNow.getMonth() + 1)).slice(-2)+'-'+("0" + (fechaEcoNow.getDate())).slice(-2);

    $('#fecha_desde_eco_email').val(fechaEcoNow.getFullYear()+'-'+("0" + (fechaEcoNow.getMonth() + 1)).slice(-2)+'-01');
    $('#fecha_hasta_eco_email').val(fechaDesde);

    $('#fecha_desde_eco_whatsapp').val(fechaEcoNow.getFullYear()+'-'+("0" + (fechaEcoNow.getMonth() + 1)).slice(-2)+'-01');
    $('#fecha_hasta_eco_whatsapp').val(fechaDesde);
}

function initTablesEco() {
    email_eco_table = $('#emailEcoTable').DataTable({
        pageLength: 20,
        dom: 'Brtip',
        paging: true,
        responsive: false,
        processing: true,
        serverSide: true,
        fixedHeader: true,
        deferLoading: 0,
        initialLoad: false,
        ordering: false,
        language: lenguajeDatatable,
        sScrollX: "100%",
        fixedColumns : {
            left: 0,
            right : 1,
        },
        ajax:  {
            type: "GET",
            headers: {
                "Authorization": tokenEcoNotificaciones,
                "Content-Type": "application/json",
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: base_url_eco + 'email/list',
            data: function ( d ) {
                d.estado = $('#estado_eco_email').val();
                d.email = emailFilterCorreos;
                d.fecha_desde = $('#fecha_desde_eco_email').val();
                d.fecha_hasta = $('#fecha_hasta_eco_email').val();
            }
        },
        columns: [
            {"data": 'id'},
            {"data":'email'},
            {"data": function (row, type, set){
                if (row.filter_metadata && row.filter_metadata.nombre_completo) {
                    return row.filter_metadata.nombre_completo
                }
                return '';
            }},
            {"data": function (row, type, set){
                if (row.filter_metadata && row.filter_metadata.apartamentos) {
                    return `<div  class="text-wrap width-150">${row.filter_metadata.apartamentos}</div >`;
                }
                return '';
            }},
            {"data":'contexto'},
            {
                "data": function (row, type, set){
                    
                    const baseStyle = 'style="margin-bottom: 0rem !important; min-width: 90px;"';
                    const iconStyle = 'style="margin-right: 5px;"';

                    if (row.status == 'en_cola' || row.status == 'pendiente') {// 🟡 EN COLA / PENDIENTE: Estado intermedio, esperando (fa-clock)
                        return `<span class="badge bg-warning rounded-pill" ${baseStyle}>
                                    <i class="fas fa-clock" ${iconStyle}></i> EN COLA
                                </span>`;
                    }
                    if (row.status == 'enviado') {// 🔵 ENVIADO: Indica que salió de nuestro sistema (fa-paper-plane)
                        return `<span class="badge bg-primary rounded-pill" ${baseStyle}>
                                    <i class="fas fa-paper-plane" ${iconStyle}></i> ENVIADO
                                </span>`;
                    }
                    if (row.status == 'abierto') {// 🟢 ABIERTO: El usuario lo vio (fa-envelope-open)
                        return `<span class="badge bg-success rounded-pill" ${baseStyle}>
                                    <i class="fas fa-envelope-open" ${iconStyle}></i> ABIERTO
                                </span>`;
                    }
                    if (row.status == 'entregado') {// 🔵 ENTREGADO: Entregado al buzón (fa-check-circle)
                        return `<span class="badge bg-info rounded-pill" ${baseStyle}>
                                    <i class="fas fa-check-circle" ${iconStyle}></i> ENTREGADO
                                </span>`;
                    }
                    if (row.status == 'rechazado' || row.status == 'fallido') {// 🔴 RECHAZADO / FALLIDO: Error o rechazo (fa-times-circle)
                        return `<span class="badge bg-danger rounded-pill" ${baseStyle}>
                                    <i class="fas fa-times-circle" ${iconStyle}></i> RECHAZADO
                                </span>`;
                    }
                    if (row.status == 'diferido') {// 🟡 EN COLA / PENDIENTE: Estado intermedio, esperando (fa-clock)
                        return `<span class="badge bg-warning rounded-pill" ${baseStyle}>
                                    <i class="fas fa-clock" ${iconStyle}></i> DIFERIDO
                                </span>`;
                    }
                    
                    if (row.status == 'leido') { // 🟢 LEÍDO
                        return `<span class="badge bg-success rounded-pill" ${baseStyle}>
                                    <i class="fas fa-eye" ${iconStyle}></i> LEÍDO
                                </span>`;
                    }
                    // ⚫ POR DEFECTO: Estado desconocido (fa-question-circle)
                    return `<span class="badge bg-dark rounded-pill" ${baseStyle}>
                                <i class="fas fa-question-circle" ${iconStyle}></i> DESCONOCIDO
                            </span>`;
                }
            },
            {"data":'fecha_creacion'},
            {
                "data": function (row, type, set){
                    var html = '';
                    html+= `
                        <span
                            id="detalleemail_${row.id}"
                            href="javascript:void(0)"
                            class="btn badge bg-gradient-info detalle-email-eco"
                            style="margin-bottom: 0rem !important; min-width: 50px;"
                        >
                            Detalles
                        </span>&nbsp;`;
                    return html;
                }
            },
        ],
    });

    whatsapp_eco_table = $('#whatsappEcoTable').DataTable({
        pageLength: 20,
        dom: 'Brtip',
        paging: true,
        responsive: false,
        processing: true,
        serverSide: true,
        fixedHeader: true,
        deferLoading: 0,
        initialLoad: false,
        ordering: false,
        language: lenguajeDatatable,
        sScrollX: "100%",
        fixedColumns : {
            left: 0,
            right : 1,
        },
        ajax:  {
            type: "GET",
            headers: {
                "Authorization": tokenEcoNotificaciones,
                "Content-Type": "application/json",
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: base_url_eco + 'whatsapp/list',
            data: function ( d ) {
                d.estado = $('#estado_eco_whatsapp').val();
                d.id_nit = $('#id_nit_eco_whatsapp').val();
                d.fecha_desde = $('#fecha_desde_eco_whatsapp').val();
                d.fecha_hasta = $('#fecha_hasta_eco_whatsapp').val();
            }
        },
        columns: [
            {"data": 'id'},
            {"data":'phone'},
            {"data": function (row, type, set){
                if (row.filter_metadata) {
                    return row.filter_metadata.nombre_completo
                }
                return '';
            }},
            {"data": function (row, type, set){
                if (row.filter_metadata) {
                    return `<div  class="text-wrap width-150">${row.filter_metadata.apartamentos}</div >`;
                }
                return '';
            }},
            {"data":'contexto'},
            {
                "data": function (row, type, set){
                    
                    const baseStyle = 'style="margin-bottom: 0rem !important; min-width: 90px;"';
                    const iconStyle = 'style="margin-right: 5px;"';

                    if (row.status == 'en_cola' || row.status == 'pendiente') {// 🟡 EN COLA / PENDIENTE: Estado intermedio, esperando (fa-clock)
                        return `<span class="badge bg-warning rounded-pill" ${baseStyle}>
                                    <i class="fas fa-clock" ${iconStyle}></i> EN COLA
                                </span>`;
                    }
                    if (row.status == 'enviado') {// 🔵 ENVIADO: Indica que salió de nuestro sistema (fa-paper-plane)
                        return `<span class="badge bg-primary rounded-pill" ${baseStyle}>
                                    <i class="fas fa-paper-plane" ${iconStyle}></i> ENVIADO
                                </span>`;
                    }
                    if (row.status == 'abierto') {// 🟢 ABIERTO: El usuario lo vio (fa-envelope-open)
                        return `<span class="badge bg-success rounded-pill" ${baseStyle}>
                                    <i class="fas fa-envelope-open" ${iconStyle}></i> ABIERTO
                                </span>`;
                    }
                    if (row.status == 'entregado') {// 🟢 ENTREGADO: Entregado al buzón (fa-check-circle)
                        return `<span class="badge bg-success rounded-pill" ${baseStyle}>
                                    <i class="fas fa-check-circle" ${iconStyle}></i> ENTREGADO
                                </span>`;
                    }
                    if (row.status == 'rechazado' || row.status == 'fallido') {// 🔴 RECHAZADO / FALLIDO: Error o rechazo (fa-times-circle)
                        return `<span class="badge bg-danger rounded-pill" ${baseStyle}>
                                    <i class="fas fa-times-circle" ${iconStyle}></i> RECHAZADO
                                </span>`;
                    }
                    // ⚫ POR DEFECTO: Estado desconocido (fa-question-circle)
                    return `<span class="badge bg-dark rounded-pill" ${baseStyle}>
                                <i class="fas fa-question-circle" ${iconStyle}></i> DESCONOCIDO
                            </span>`;
                }
            },
            {"data":'fecha_creacion'},
            {
                "data": function (row, type, set){
                    var html = '';
                    html+= `
                        <span
                            id="detalleemail_${row.id}"
                            href="javascript:void(0)"
                            class="btn badge bg-gradient-info detalle-whatsapp-eco"
                            style="margin-bottom: 0rem !important; min-width: 50px;"
                        >
                            Detalles
                        </span>&nbsp;`;
                    return html;
                }
            },
        ],
    });

    email_eco_detalle_table = $('#emailEcoDetalleTable').DataTable({
        pageLength: 20,
        dom: 'Brtip',
        paging: true,
        responsive: false,
        processing: true,
        serverSide: true,
        fixedHeader: true,
        deferLoading: 0,
        initialLoad: false,
        ordering: false,
        language: lenguajeDatatable,
        sScrollX: "100%",
        fixedColumns : {
            left: 0,
            right : 1,
        },
        ajax:  {
            type: "GET",
            headers: {
                "Authorization": tokenEcoNotificaciones,
                "Content-Type": "application/json",
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: base_url_eco + 'email/detail',
            data: function ( d ) {
                d.id = $("#id_email_eco").val();;
            }
        },
        columns: [
            // 1. COLUMNA EVENTO (Mejorada con Badges e Íconos)
            {"data": function (row, type, set){
                const baseIconStyle = 'style="margin-right: 5px;"';
                
                // Mapeo de eventos a íconos, colores y textos
                const events = {
                    'open': { text: 'Abierto', color: 'success', icon: 'fa-envelope-open' },
                    'delivered': { text: 'Entregado', color: 'primary', icon: 'fa-check-circle' },
                    'processed': { text: 'Procesado', color: 'info', icon: 'fa-cogs' },
                    'bounce': { text: 'Rebotado', color: 'danger', icon: 'fa-times-circle' },
                    'deferred': { text: 'Diferido', color: 'warning', icon: 'fa-clock' },
                    'click': { text: 'Click', color: 'success', icon: 'fa-mouse-pointer' },
                    'dropped': { text: 'Abandonó', color: 'secondary', icon: 'fa-minus-circle' },
                    'spamreport': { text: 'Spam', color: 'danger', icon: 'fa-exclamation-triangle' },
                    // Eventos de tu API
                    'enviado': { text: 'Enviado (API)', color: 'info', icon: 'fa-paper-plane' },
                    'entregado': { text: 'Entregado (API)', color: 'primary', icon: 'fa-check-circle' },
                    'abierto': { text: 'Abierto (API)', color: 'success', icon: 'fa-envelope-open' },
                    'Error API (Validación)': { text: 'Fallo Validación', color: 'danger', icon: 'fa-exclamation-circle' },
                    'Error API (Fatal)': { text: 'Fallo Fatal', color: 'danger', icon: 'fa-bug' },
                };

                const eventData = events[row.event] || { text: row.event, color: 'dark', icon: 'fa-question-circle' };
                
                // Usando íconos de Font Awesome (asumo que está cargado)
                return `<span class="badge bg-${eventData.color} rounded-pill" style="min-width: 100px;">
                            <i class="fa ${eventData.icon}" ${baseIconStyle}></i> 
                            ${eventData.text}
                        </span>`;
            }},
            
            // 2. COLUMNA MENSAJE (Muestra el mensaje de error o el estado si no hay error)
            {"data": function (row, type, set){
                if (row.error_message && row.error_message.length > 0) {
                    // Si hay error, mostrarlo en rojo/advertencia
                    return row.error_message;
                }
                // Si es un evento de éxito, muestra el tipo de evento
                return row.event;
            }},
            
            // 4. COLUMNA FECHA/HORA
            {"data": 'fecha_creacion'}
        ]
    });

    whatsapp_eco_detalle_table = $('#whatsappEcoDetalleTable').DataTable({
        pageLength: 20,
        dom: 'Brtip',
        paging: true,
        responsive: false,
        processing: true,
        serverSide: true,
        fixedHeader: true,
        deferLoading: 0,
        initialLoad: false,
        ordering: false,
        language: lenguajeDatatable,
        sScrollX: "100%",
        fixedColumns : {
            left: 0,
            right : 1,
        },
        ajax:  {
            type: "GET",
            headers: {
                "Authorization": tokenEcoNotificaciones,
                "Content-Type": "application/json",
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: base_url_eco + '/whatsapp/detail',
            data: function ( d ) {
                d.id = $("#id_whatsapp_eco").val();
            }
        },
        columns: [
            // 1. COLUMNA EVENTO (Mejorada con Badges e Íconos)
            {"data": function (row, type, set){
                const baseIconStyle = 'style="margin-right: 5px;"';
                
                // Mapeo de eventos a íconos, colores y textos
                const events = {
                    'open': { text: 'Abierto', color: 'success', icon: 'fa-envelope-open' },
                    'delivered': { text: 'Entregado', color: 'primary', icon: 'fa-check-circle' },
                    'processed': { text: 'Procesado', color: 'info', icon: 'fa-cogs' },
                    'bounce': { text: 'Rebotado', color: 'danger', icon: 'fa-times-circle' },
                    'deferred': { text: 'Diferido', color: 'warning', icon: 'fa-clock' },
                    'click': { text: 'Click', color: 'success', icon: 'fa-mouse-pointer' },
                    'dropped': { text: 'Abandonó', color: 'secondary', icon: 'fa-minus-circle' },
                    'spamreport': { text: 'Spam', color: 'danger', icon: 'fa-exclamation-triangle' },
                    // Eventos de tu API
                    'enviado': { text: 'Enviado', color: 'info', icon: 'fa-paper-plane' },
                    'entregado': { text: 'Entregado', color: 'primary', icon: 'fa-check-circle' },
                    'abierto': { text: 'Abierto', color: 'success', icon: 'fa-envelope-open' },
                    'Error API (Validación)': { text: 'Fallo Validación', color: 'danger', icon: 'fa-exclamation-circle' },
                    'Error API (Fatal)': { text: 'Fallo Fatal', color: 'danger', icon: 'fa-bug' },
                };

                const eventData = events[row.event] || { text: row.event, color: 'dark', icon: 'fa-question-circle' };
                
                // Usando íconos de Font Awesome (asumo que está cargado)
                return `<span class="badge bg-${eventData.color} rounded-pill" style="min-width: 100px;">
                            <i class="fa ${eventData.icon}" ${baseIconStyle}></i> 
                            ${eventData.text}
                        </span>`;
            }},
            
            // 2. COLUMNA MENSAJE (Muestra el mensaje de error o el estado si no hay error)
            {"data": function (row, type, set){
                if (row.error_message && row.error_message.length > 0) {
                    // Si hay error, mostrarlo en rojo/advertencia
                    return row.error_message;
                }
                // Si es un evento de éxito, muestra el tipo de evento
                return row.event;
            }},
            
            // 4. COLUMNA FECHA/HORA
            {"data": 'fecha_creacion'}
        ]
    });

    if (email_eco_table) {        
        email_eco_table.on('click', '.detalle-email-eco', function() {
            var id = this.id.split('_')[1];
            var data = getDataById(id, email_eco_table);
            
            $("#id_email_eco").val(data.id);
            email_eco_detalle_table.ajax.reload();
        
            $("#emailEcoDetalleShowFormModal").modal('show');
        });
    };

    if (whatsapp_eco_table) {        
        whatsapp_eco_table.on('click', '.detalle-whatsapp-eco', function() {
            var id = this.id.split('_')[1];
            var data = getDataById(id, whatsapp_eco_table);
            
            $("#id_whatsapp_eco").val(data.id);
            whatsapp_eco_detalle_table.ajax.reload();
        
            $("#whatsappEcoDetalleShowFormModal").modal('show');
        });
    };

    email_eco_table.ajax.reload();
    whatsapp_eco_table.ajax.reload();
}

function initCombosEco() {
    $comboEmailEcoEmail = $('#id_nit_eco_email').select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: "Seleccione una persona",
        allowClear: true,
        language: {
            noResults: function() {
                return "No hay resultado";        
            },
            searching: function() {
                return "Buscando..";
            },
            inputTooShort: function () {
                return "Por favor introduce 1 o más caracteres";
            }
        },
        ajax: {
            url: base_url_erp + 'nit/combo-nit',
            headers: headersERP,
            dataType: 'json',
            data: function (params) {
                var query = {
                    search: params.term
                }
                return query;
            },
            processResults: function (data) {
                return {
                    results: data.data
                };
            }
        }
    });
    $comboEmailEcoWhatsapp = $('#id_nit_eco_whatsapp').select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: "Seleccione una persona",
        allowClear: true,
        language: {
            noResults: function() {
                return "No hay resultado";        
            },
            searching: function() {
                return "Buscando..";
            },
            inputTooShort: function () {
                return "Por favor introduce 1 o más caracteres";
            }
        },
        ajax: {
            url: base_url_erp + 'nit/combo-nit',
            headers: headersERP,
            dataType: 'json',
            data: function (params) {
                var query = {
                    search: params.term
                }
                return query;
            },
            processResults: function (data) {
                return {
                    results: data.data
                };
            }
        }
    });
    $comboEmailNit = $('#id_nit_email').select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: "Seleccione un nit",
        allowClear: true,
        language: {
            noResults: function() {
                return "No hay resultado";        
            },
            searching: function() {
                return "Buscando..";
            },
            inputTooShort: function () {
                return "Por favor introduce 1 o más caracteres";
            }
        },
        ajax: {
            url: 'api/inmueble-combo',
            headers: headers,
            dataType: 'json',
            data: function (params) {
                var query = {
                    search: params.term
                }
                return query;
            },
            processResults: function (data) {
                return {
                    results: data.data
                };
            },
        }
    });
    $comboEmailNitRedactar = $('#id_nit_redactar_email').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#notificacionesEmailRedactarModal'),
        delay: 250,
        placeholder: "Seleccione un nit",
        allowClear: true,

        language: {
            noResults: function() {
                return "No hay resultado";        
            },
            searching: function() {
                return "Buscando..";
            },
            inputTooShort: function () {
                return "Por favor introduce 1 o más caracteres";
            }
        },
        ajax: {
            url: 'api/inmueble-combo',
            headers: headers,
            dataType: 'json',
            data: function (params) {
                var query = {
                    search: params.term
                }
                return query;
            },
            processResults: function (data) {
                return {
                    results: data.data
                };
            },
        }
    });
    
    $comboEmailZona = $('#id_zona_email').select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: "Seleccione una zona",
        allowClear: true,
        language: {
            noResults: function() {
                return "No hay resultado";        
            },
            searching: function() {
                return "Buscando..";
            },
            inputTooShort: function () {
                return "Por favor introduce 1 o más caracteres";
            }
        },
        ajax: {
            url: 'api/zona-combo',
            headers: headers,
            dataType: 'json',
            data: function (params) {
                var query = {
                    search: params.term
                }
                return query;
            },
            processResults: function (data) {
                return {
                    results: data.data
                };
            },
        }
    });

    $comboEmailZonaRedactar = $('#id_zona_redactar_email').select2({
        theme: 'bootstrap-5',
        delay: 250,
        dropdownParent: $('#notificacionesEmailRedactarModal'),
        placeholder: "Seleccione una zona",
        allowClear: true,
        language: {
            noResults: function() {
                return "No hay resultado";        
            },
            searching: function() {
                return "Buscando..";
            },
            inputTooShort: function () {
                return "Por favor introduce 1 o más caracteres";
            }
        },
        ajax: {
            url: 'api/zona-combo',
            headers: headers,
            dataType: 'json',
            data: function (params) {
                var query = {
                    search: params.term
                }
                return query;
            },
            processResults: function (data) {
                return {
                    results: data.data
                };
            },
        }
    });
    
}

// Obtener el contenido HTML del editor
function obtenerContenidoCorreo() {
    if (quillEditorNotify) {
        return quillEditorNotify.root.innerHTML;
    }
    return '';
}

$(document).on('click', '#containner-notificaciones #email-tab', function(){
    email_eco_table.columns.adjust().draw();
});

$(document).on('click', '#containner-notificaciones #whatsapp-tab', function(){
    whatsapp_eco_table.columns.adjust().draw();
});

$(document).on('click', '#sendEmailRedactado', function () {
    var form = document.querySelector('#form-notificaciones-email');

    if(!form.checkValidity()){
        form.classList.add('was-validated');
        return;
    }

    let data = {
        mensaje: obtenerContenidoCorreo(),
        asunto: $('#asunto_email').val(),
        id_nit: $comboEmailNitRedactar.val(),
        id_zona: $comboEmailZonaRedactar.val(),
        correos: $('#correos_adicionales_email').val(),
        archivos: uploadedFilesNotify
    }

    $("#sendEmailRedactado").hide();
    $("#sendEmailRedactadoLoading").show();

    $.ajax({
        url: base_url + 'email-send',
        method: 'POST',
        data: JSON.stringify(data),
        headers: headers,
        dataType: 'json',
    }).done((res) => {
        if(res.success){

            $("#sendEmailRedactado").show();
            $("#sendEmailRedactadoLoading").hide();
            $("#notificacionesEmailRedactarModal").modal('hide');
            
            email_eco_table.ajax.reload();
            cargarSaldoEco();
            agregarToast('exito', 'Envio exitoso', 'Correo enviado con exito!', true);
        }
    }).fail((err) => {
        $('#sendEmailRedactado').show();
        $('#sendEmailRedactadoLoading').hide();

        var mensaje = err.responseJSON.message;
        var errorsMsg = arreglarMensajeError(mensaje);
        agregarToast('error', 'Envio errada', errorsMsg);
    });
});

$(document).on('click', '#sendWhatsappRedactado', function () {
    var form = document.querySelector('#form-notificaciones-email');

    if(!form.checkValidity()){
        form.classList.add('was-validated');
        return;
    }

    let data = {
        plantilla: $('#tipo_envio_whatsapp').val(),
        mensaje: $('#whatsapp_mensaje').val(),
        id_nit: $comboEmailNitRedactar.val(),
        id_zona: $comboEmailZonaRedactar.val(),
        numeros: $('#whatsapp_adicionales_email').val(),
        archivos: uploadedFilesNotify
    }

    $("#sendWhatsappRedactado").hide();
    $("#sendEmailRedactadoLoading").show();

    $.ajax({
        url: base_url + 'whatsapp-send',
        method: 'POST',
        data: JSON.stringify(data),
        headers: headers,
        dataType: 'json',
    }).done((res) => {
        if(res.success){

            $("#sendWhatsappRedactado").show();
            $("#sendEmailRedactadoLoading").hide();
            $("#notificacionesEmailRedactarModal").modal('hide');
            
            whatsapp_eco_table.ajax.reload();
            cargarSaldoEco();
            agregarToast('exito', 'Envio exitoso', 'Whatsapp enviado con exito!', true);
        }
    }).fail((err) => {
        $('#sendWhatsappRedactado').show();
        $('#sendEmailRedactadoLoading').hide();

        var mensaje = err.responseJSON.message;
        var errorsMsg = arreglarMensajeError(mensaje);
        agregarToast('error', 'Envio errada', errorsMsg);
    });
});

$(document).on('change', '#containner-notificaciones #estado_eco_email', function(){
    email_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #id_nit_eco_email', function(){
    const data = $(this).select2('data')[0];
    emailFilterCorreos = data ? data.email : null;
    email_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #fecha_desde_eco_email', function(){
    email_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #fecha_hasta_eco_email', function(){
    email_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #estado_eco_whatsapp', function(){
    whatsapp_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #id_nit_eco_whatsapp', function(){
    whatsapp_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #fecha_desde_eco_whatsapp', function(){
    whatsapp_eco_table.ajax.reload();
});

$(document).on('change', '#containner-notificaciones #fecha_hasta_eco_whatsapp', function(){
    whatsapp_eco_table.ajax.reload();
});

$(document).on('click', '#redactarEmail', function () {
    clearFormNotificaciones();
    $("#whatsapp_mensaje").hide();
    $("#input_mensaje_email").show();
    $("#input_asunto_email").show();
    $("#sendEmailRedactado").show();
    $("#sendWhatsappRedactado").hide();
    $("#div_tipo_envio_whatsapp").hide();
    $("#input_correos_adicionales_email").show();
    $("#input_whatsapp_adicionales_email").hide();
    $("#input_whatsapp_adicionales_email").hide();
    $("#textNotificacionesRedactar").html("Redactar correo");
    $("#id_nit_redactar_email").val('').trigger('change');
    $("#id_zona_redactar_email").val('').trigger('change');

    $("#notificacionesEmailRedactarModal").modal('show');
});

$(document).on('click', '#redactarWhatsapp', function () {
    clearFormNotificaciones();
    $("#whatsapp_mensaje").show();
    $("#input_mensaje_email").hide();
    $("#input_asunto_email").hide();
    $("#sendEmailRedactado").hide();
    $("#sendWhatsappRedactado").show();
    $("#div_tipo_envio_whatsapp").show();
    $("#input_correos_adicionales_email").hide();
    $("#input_whatsapp_adicionales_email").show();
    $("#input_whatsapp_adicionales_email").show();
    $("#textNotificacionesRedactar").html("Redactar whatsapp");
    $("#id_nit_redactar_email").val('').trigger('change');
    $("#id_zona_redactar_email").val('').trigger('change');

    $("#notificacionesEmailRedactarModal").modal('show');
});

$(document).on('change', '#containner-notificaciones #tipo_envio_whatsapp', function(){
    if($(this).val() === 'general_media'){
        $('#contenedor_archivos').show();
    }else{
        $('#contenedor_archivos').hide();
    }
});


// contador caracteres whatsapp
$(document).on('keyup', '#containner-notificaciones #whatsapp_mensaje', function(){
    let length = $(this).val().length;
    $('#contador_whatsapp').text(length + ' caracteres');
});

channelEmailGeneral.bind('notificaciones', function(data) {
    cargarSaldoEco();
    if (data.tipo == 'exito') {
        let mensaje = `Total de facturas enviadas: ${data.total_envios}`;
        agregarToast('exito', 'Email enviados', mensaje, true);
        if (data.message) agregarToast('error', 'Envíos sin salir', data.message);
    } else {
        const errorMessage = data.message || 'Fallo al enviar emails';
        agregarToast('error', 'Error emails', errorMessage, true);
    }
});
var totalCuentasPagar = 0;
var comprobanteFile = null;
var estado_cuenta_table = null;
var estado_cuenta_pagos_table = null;
var ec_cxc_peticion = null;
var adjuntar_pagar_estado_cuenta = false
var channelEstadoCuenta = pusher.subscribe('estado-cuenta-'+localStorage.getItem("notificacion_code"));

/* Pesos sin decimales de relleno: $ 120,000 o $ 120,000.5 */
function ecPesos(valor) {
    if (valor === '' || valor === null || valor === undefined) return '';
    var n = parseFloat(valor);
    if (isNaN(n)) return valor;
    return '$ ' + new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(n);
}

function ecEscapar(texto) {
    return $('<i>').text(texto ?? '').html();
}

/* Las filas que arma el servidor (totales, al día, saldo a favor) se muestran con palabras claras */
function ecConcepto(concepto) {
    if (concepto == 'SIN CUENTAS POR PAGAR') return '<i class="fas fa-circle-check" aria-hidden="true"></i>&nbsp; Estás al día: no tienes cuentas por pagar';
    if (concepto == 'TOTALES') return 'Total';
    if (concepto == 'SALDO A FAVOR') return '<i class="fas fa-piggy-bank" aria-hidden="true"></i>&nbsp; Saldo a favor';
    return ecEscapar(concepto);
}

function estadocuentaInit() {

    estado_cuenta_table = $('#estadoCuentaTable').DataTable({
        pageLength: 100,
        dom: 'Brt',
        paging: false,
        responsive: false,
        processing: true,
        serverSide: true,
        fixedHeader: true,
        deferLoading: 0,
        initialLoad: false,
        language: lenguajeDatatable,
        sScrollX: "100%",
        fixedColumns : {
            left: 0,
            right : 1,
        },
        ajax:  {
            type: "GET",
            headers: headers,
            url: base_url + 'estadocuenta',
            data: function (d) { ecConsulta(d); }
        },
        columns: [
            {"data":'concepto', render: function (valor) { return ecConcepto(valor); }},
            {"data":'fecha_manual'},
            {"data":'documento_referencia'},
            {"data":'total_facturas', render: ecPesos, className: 'dt-body-right'},
            {"data":'total_abono', render: ecPesos, className: 'dt-body-right'},
            {"data":'saldo', render: ecPesos, className: 'dt-body-right'}
        ],
        'rowCallback': function(row, data, index){
            $(row).removeClass('ec-fila-favor ec-fila-aldia ec-fila-total');
            if (data.tipo_cuenta == 'cxp') return $(row).addClass('ec-fila-favor');
            if (data.concepto == 'SIN CUENTAS POR PAGAR') return $(row).addClass('ec-fila-aldia');
            if (data.concepto == 'TOTALES') return $(row).addClass('ec-fila-total');
        },
    });

    estado_cuenta_pagos_table = $('#estadoCuentaPagosTable').DataTable({
        pageLength: 100,
        dom: 'Brt',
        paging: false,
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
            headers: headers,
            url: base_url + 'estadocuenta-pagos',
            data: function ( d ) {
                d.fecha_desde = $('#fecha_desde_estado_cuenta_pagos').val();
                d.fecha_hasta = $('#fecha_hasta_estado_cuenta_pagos').val();
                d.estado = $('#estado_estado_cuenta_pagos').val();
                ecConsulta(d);
            }
        },
        columns: [
            {"data":'fecha_manual'},
            {"data":'total_abono', render: ecPesos, className: 'dt-body-right'},
            {
                "data": function (row, type, set){
                    if (row.estado == 1) {
                        return '<span class="ec-insignia ok">Aprobado</span>';
                    }
                    if (row.estado == 2) {
                        return '<span class="ec-insignia aviso">En revisión</span>';
                    }
                    if (row.estado == 0) {
                        return '<span class="ec-insignia mal">Rechazado</span>';
                    }
                    return '';
                }
            },
            {
                "data": function (row, type, set){
                    if (row.pagos.length) {
                        var pagosTexto = '';
                        for (let index = 0; index < row.pagos.length; index++) {
                            var pago = row.pagos[index];
                            pagosTexto+= ' '+pago.forma_pago.nombre
                        }
                        return pagosTexto;
                    }
                    return '';
                }
            },
            {"data":'observacion'},
            {
                "data": function (row, type, set){
                    var html = '';
                    if (row.estado == 1) {
                        html+= '<button type="button" id="imprimirrecibo_'+row.id+'" class="ec-mini imprimir-recibo"><i class="fas fa-print" aria-hidden="true"></i> Recibo</button>';
                    }
                    if (row.estado == 2) {
                        html+= '<button type="button" id="editpagoestado_'+row.id+'" class="ec-mini edit-pago-estado"><i class="fas fa-pen" aria-hidden="true"></i> Editar</button>';
                        html+= '<button type="button" id="deletepagoestado_'+row.id+'" class="ec-mini peligro drop-pago-estado"><i class="fas fa-trash-can" aria-hidden="true"></i> Eliminar</button>';
                    }
                    return html;
                }
            },
        ],
        'rowCallback': function(row, data, index){
            $(row).removeClass('ec-fila-total ec-fila-pendiente');
            if (data.total) return $(row).addClass('ec-fila-total');
            if (data.estado == 2) return $(row).addClass('ec-fila-pendiente');
        },
    });

    if (estado_cuenta_pagos_table) {
        estado_cuenta_pagos_table.on('click', '.edit-pago-estado', function() {
            var id = this.id.split('_')[1];
            var data = getDataById(id, estado_cuenta_pagos_table);

            $('#saveEstadoCuentaPago').hide();
            $('#updateEstadoCuentaPago').show();

            // El ERP (updateComprobante) solo cambia el valor: la fecha y la foto no se tocan,
            // así que solo se muestra el valor. La fecha va oculta porque el ERP la exige.
            $('#input_valor_pago_estado_cuenta').hide();
            $('#input_fecha_pago_estado_cuenta').hide();
            $('#input_valor_comprobante_estado_cuenta').show();
            $('#input_imagen_comprobante_estado_cuenta').hide();
            $('#valor_pago_estado_cuenta').prop('required',false);
            $('#fecha_pago_estado_cuenta').prop('required',true);
            $('#valor_comprobante_estado_cuenta').prop('required',false);
            $('#imagen_comprobante_estado_cuenta').prop('required',false);

            clearFormEstadoCuenta();
            ecModoVentana('editar');
            $('#saveEstadoCuentaPasarela').hide();
            $('#id_recibo_estado_cuenta_up').val(data.id);
            $('#fecha_pago_estado_cuenta').val(data.fecha_manual);
            $('#valor_comprobante_estado_cuenta').val(new Intl.NumberFormat("ja-JP").format(data.total_abono));

            $("#estadoCuentaPagoFormModal").modal('show');
        });

        estado_cuenta_pagos_table.on('click', '.drop-pago-estado', function() {
            var trPagoEstadoCuenta = $(this).closest('tr');
            var id = this.id.split('_')[1];
            var data = getDataById(id, estado_cuenta_pagos_table);

            Swal.fire({
                title: 'Eliminar recibo de: '+new Intl.NumberFormat("ja-JP").format(data.total_abono)+'?',
                text: "No se podrá revertir!",
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Borrar!',
                reverseButtons: true,
            }).then((result) => {
                if (result.value){
                    $.ajax({
                        url: base_url_erp + 'recibos-comprobante',
                        method: 'DELETE',
                        data: JSON.stringify({id: id}),
                        headers: headersERP,
                        dataType: 'json',
                    }).done((res) => {
                        if(res.success){
                            estado_cuenta_pagos_table.row(trPagoEstadoCuenta).remove().draw();
                            agregarToast('exito', 'Eliminación exitosa', 'Recibo eliminado con exito!', true );
                        } else {
                            agregarToast('error', 'Eliminación errada', res.message);
                        }
                    }).fail((res) => {
                        agregarToast('error', 'Eliminación errada', res.message);
                    });
                }
            })
        });        
    }

    $('#fecha_desde_estado_cuenta_pagos').val(dateNow.getFullYear()+'-01-01');
    $('#fecha_hasta_estado_cuenta_pagos').val(dateNow.getFullYear()+'-'+("0" + (dateNow.getMonth() + 1)).slice(-2)+'-'+("0" + (dateNow.getDate())).slice(-2));
    $('#fecha_desde_estado_cuenta_facturas').val(dateNow.getFullYear()+'-01-01');
    $('#fecha_hasta_estado_cuenta_facturas').val(dateNow.getFullYear()+'-'+("0" + (dateNow.getMonth() + 1)).slice(-2)+'-'+("0" + (dateNow.getDate())).slice(-2));

    $('.water').hide();
    ecIniciarConsulta();

    // Un administrador sin tercero propio no tiene estado de cuenta: espera a que elija uno
    if ($puedeVerOtrosEstadoCuenta && !$idNitEstadoCuenta) {
        $('#ec_estado').text('Elige un propietario');
        $('#ec_nit_consulta').select2('open');
        return;
    }

    showViewEstadoCuenta(1);
    getTotalesEstadoCuenta();

    estado_cuenta_table.ajax.reload();

    if (!$idFormaPagoComprobante) {
        $('#generateComprobanteEstadoCuenta').hide();
        $('#generateComprobanteEstadoCuentaDisabled').show();
        agregarToast('warning', 'No se pueden adjuntar comprobantes', 'Sin Forma de pago Comprobante configurado correctamente', false);
    }
}

channelEstadoCuenta.bind('notificaciones', function(data) {
    if (data.success) {
        if (data.accion == 2) {
            showViewEstadoCuenta(2);
            getTotalesEstadoCuenta();
            estado_cuenta_table.ajax.reload();
        }
    }
});

$(document).on('click', '.imprimir-recibo', function () {
    var id = this.id.split('_')[1];
    var url = base_web_erp + 'recibos-print';
    url+= '?token_db='+localStorage.getItem("token_db_portafolio");
    url+= '&id='+id;

    window.open(url, '_blank');
});

$(document).on('click', '#generatePagoEstadoCuenta', function () {
    adjuntar_pagar_estado_cuenta = true;
    fecha = dateNow.getFullYear()+'-'+("0" + (dateNow.getMonth() + 1)).slice(-2)+'-'+("0" + (dateNow.getDate())).slice(-2);
    clearFormEstadoCuenta();
    ecModoVentana('pasarela');

    $('#valor_pago_estado_cuenta').val(new Intl.NumberFormat("ja-JP").format(totalCuentasPagar));
    $('#fecha_pago_estado_cuenta').val(fecha);
    $("#saveEstadoCuentaPago").show();
    $("#updateEstadoCuentaPago").hide();
    $("#saveEstadoCuentaPagoLoading").hide();
    $('#input_valor_pago_estado_cuenta').hide();
    $('#input_fecha_pago_estado_cuenta').show();
    $('#input_valor_comprobante_estado_cuenta').show();
    $('#input_imagen_comprobante_estado_cuenta').show();

    $('#input_valor_pago_estado_cuenta').show();
    $('#input_fecha_pago_estado_cuenta').hide();        
    $('#input_valor_comprobante_estado_cuenta').hide();
    $('#input_imagen_comprobante_estado_cuenta').hide();
    $('#valor_pago_estado_cuenta').prop('required',true);
    $('#fecha_pago_estado_cuenta').prop('required',false);
    $('#valor_comprobante_estado_cuenta').prop('required',false);
    $('#imagen_comprobante_estado_cuenta').prop('required',false);

    $('#imagenes_pasarela').show();
    $("#saveEstadoCuentaPago").hide();
    $("#saveEstadoCuentaPasarela").show();

    $("#estadoCuentaPagoFormModal").modal('show');
});

$(document).on('click', '#generateComprobanteEstadoCuenta', function () {
    adjuntar_pagar_estado_cuenta = false;
    clearFormEstadoCuenta();
    ecModoVentana('comprobante');
    $('#valor_comprobante_estado_cuenta').val(new Intl.NumberFormat("ja-JP").format(totalCuentasPagar));

    $('#fecha_pago_estado_cuenta').val("");
    $("#saveEstadoCuentaPago").show();
    $("#updateEstadoCuentaPago").hide();
    $("#saveEstadoCuentaPagoLoading").hide();
    $('#input_valor_pago_estado_cuenta').hide();
    $('#input_fecha_pago_estado_cuenta').show();
    $('#input_valor_comprobante_estado_cuenta').show();
    $('#input_imagen_comprobante_estado_cuenta').show();

    $('#input_valor_pago_estado_cuenta').hide();
    $('#input_fecha_pago_estado_cuenta').show();
    $('#input_valor_comprobante_estado_cuenta').show();
    $('#input_imagen_comprobante_estado_cuenta').show();    
    $('#valor_pago_estado_cuenta').prop('required',false);
    $('#fecha_pago_estado_cuenta').prop('required',true);
    $('#valor_comprobante_estado_cuenta').prop('required',false);
    $('#imagen_comprobante_estado_cuenta').prop('required',false);

    $("#saveEstadoCuentaPago").show();
    $("#saveEstadoCuentaPasarela").hide();

    $("#estadoCuentaPagoFormModal").modal('show');
});

$(document).on('click', '#saveEstadoCuentaPasarela', function () {
    var form = document.querySelector('#estadoCuentaPagoForm');

    if(!form.checkValidity()){
        form.classList.add('was-validated');
        return;
    }

    var data = {
        'id_nit': $idNitEstadoCuenta,
        'id_comprobante': $idComprobante,
        'id_cuenta_ingreso': $idCuentaIngreso,
        'numero_documento': $numeroDocumentoEstadoCuenta,
        'fecha_pago': '',
        'valor_comprobante': 0,
        'valor_pago': 0,
        'comprobante': null
    };

    if (!stringToNumberFloat($('#valor_pago_estado_cuenta').val())) {
        setTimeout(function(){
            $('#valor_pago_estado_cuenta').focus();
            $('#valor_pago_estado_cuenta').select();
        },10);
        return;
    }
    
    data.fecha_pago = dateNow.getFullYear()+'-'+("0" + (dateNow.getMonth() + 1)).slice(-2)+'-'+("0" + (dateNow.getDate())).slice(-2);
    data.valor_pago = stringToNumberFloat($('#valor_pago_estado_cuenta').val());

    $('#saveEstadoCuentaPasarela').hide();
    $('#updateEstadoCuentaPago').hide();
    $('#saveEstadoCuentaPagoLoading').show();

    $.ajax({
        url: base_url + 'estadocuenta-pasarela',
        method: 'POST',
        data: JSON.stringify(data),
        headers: headers,
        dataType: 'json',
    }).done((res) => {
        
        $('#imagenes_pasarela').hide();
        $('#saveEstadoCuentaPagoLoading').hide();
        $('#input_valor_pago_estado_cuenta').hide();
        if(res.success){
            $('#paymentIframe').show();

            window.open(res.link, '_blank');

            $('#imagenes_pasarela').show();
            $('#saveEstadoCuentaPasarela').show();
            $('#saveEstadoCuentaPagoLoading').hide();
            $('#input_valor_pago_estado_cuenta').hide();

            $("#estadoCuentaPagoFormModal").modal('hide');
        }
    }).fail((err) => {
        $('#saveEstadoCuentaPasarela').show();
        $('#saveEstadoCuentaPagoLoading').hide();
        var mensaje = err.responseJSON.message;
        var errorsMsg = "";
        if (typeof mensaje === 'object') {
            for (field in mensaje) {
                var errores = mensaje[field];
                for (campo in errores) {
                    errorsMsg += field+": "+errores[campo]+" <br>";
                }
                agregarToast('error', 'Creación errada', errorsMsg);
            };
        } else {
            agregarToast('error', 'Creación errada', mensaje);
        }
    });
    
});

$(document).on('click', '#saveEstadoCuentaPago', function () {
    var form = document.querySelector('#estadoCuentaPagoForm');

    if(!form.checkValidity()){
        form.classList.add('was-validated');
        return;
    }

    var data = {
        'id_nit': $idNitEstadoCuenta,
        'id_comprobante': $idComprobante,
        'id_cuenta_ingreso': $idCuentaIngreso,
        'id_forma_pago_comprobante': $idFormaPagoComprobante,
        'numero_documento': $numeroDocumentoEstadoCuenta,
        'fecha_pago': '',
        'valor_comprobante': 0,
        'valor_pago': 0,
        'comprobante': null
    };

    if (adjuntar_pagar_estado_cuenta) {
        if (!stringToNumberFloat($('#valor_pago_estado_cuenta').val())) {
            setTimeout(function(){
                $('#valor_pago_estado_cuenta').focus();
                $('#valor_pago_estado_cuenta').select();
            },10);
            return;
        }
        data.fecha_pago = dateNow.getFullYear()+'-'+("0" + (dateNow.getMonth() + 1)).slice(-2)+'-'+("0" + (dateNow.getDate())).slice(-2);
        data.valor_pago = stringToNumberFloat($('#valor_pago_estado_cuenta').val());
    } else {
        if (!stringToNumberFloat($('#valor_comprobante_estado_cuenta').val())) {
            setTimeout(function(){
                $('#valor_comprobante_estado_cuenta').focus();
                $('#valor_comprobante_estado_cuenta').select();
            },10);
            return;
        }
        data.fecha_pago = $('#fecha_pago_estado_cuenta').val();
        data.valor_comprobante = stringToNumberFloat($('#valor_comprobante_estado_cuenta').val());
        data.comprobante = comprobanteFile;
    }

    $('#saveEstadoCuentaPago').hide();
    $('#updateEstadoCuentaPago').hide();
    $('#saveEstadoCuentaPagoLoading').show();

    $.ajax({
        url: base_url_erp + 'recibos-comprobante',
        method: 'POST',
        data: JSON.stringify(data),
        headers: headersERP,
        dataType: 'json',
    }).done((res) => {
        $('#saveEstadoCuentaPago').show();
        $('#saveEstadoCuentaPagoLoading').hide();
        if(res.success){
            $("#estadoCuentaPagoFormModal").modal('hide');
            getTotalesEstadoCuenta(false);
            showViewEstadoCuenta(2);
            estado_cuenta_pagos_table.ajax.reload();
            if (data.valor_comprobante) {
                agregarToast('exito', 'Comprobante adjunto', 'Comprobante adjuntado con exito!', true);
                return;
            }
            agregarToast('exito', 'Pago realizado', 'Pago realizado con exito!', true);
            return;
        }
    }).fail((err) => {
        $('#saveEstadoCuentaPago').show();
        $('#saveEstadoCuentaPagoLoading').hide();
        var mensaje = err.responseJSON.message;
        var errorsMsg = "";
        if (typeof mensaje === 'object') {
            for (field in mensaje) {
                var errores = mensaje[field];
                for (campo in errores) {
                    errorsMsg += field+": "+errores[campo]+" <br>";
                }
                agregarToast('error', 'Creación errada', errorsMsg);
            };
        } else {
            agregarToast('error', 'Creación errada', mensaje);
        }
    });
});

$(document).on('click', '#updateEstadoCuentaPago', function () {
    var form = document.querySelector('#estadoCuentaPagoForm');

    if(!form.checkValidity()){
        form.classList.add('was-validated');
        return;
    }

    if (stringToNumberFloat($('#valor_comprobante_estado_cuenta').val()) > totalCuentasPagar) {
        setTimeout(function(){
            $('#valor_comprobante_estado_cuenta').focus();
            $('#valor_comprobante_estado_cuenta').select();
        },10);
        return;
    }
    if (!stringToNumberFloat($('#valor_comprobante_estado_cuenta').val())) {
        setTimeout(function(){
            $('#valor_comprobante_estado_cuenta').focus();
            $('#valor_comprobante_estado_cuenta').select();
        },10);
        return;
    }

    var data = {
        'id': $('#id_recibo_estado_cuenta_up').val(),
        'fecha_pago': $('#fecha_pago_estado_cuenta').val(),
        'valor_comprobante': stringToNumberFloat($('#valor_comprobante_estado_cuenta').val()),
        'comprobante': comprobanteFile,
    };

    $('#saveEstadoCuentaPago').hide();
    $('#updateEstadoCuentaPago').hide();
    $('#saveEstadoCuentaPagoLoading').show();

    $.ajax({
        url: base_url_erp + 'recibos-comprobante',
        method: 'PUT',
        data: JSON.stringify(data),
        headers: headersERP,
        dataType: 'json',
    }).done((res) => {
        $('#saveEstadoCuentaPago').show();
        $('#saveEstadoCuentaPagoLoading').hide();
        if(res.success){
            $("#estadoCuentaPagoFormModal").modal('hide');
            getTotalesEstadoCuenta(false);
            showViewEstadoCuenta(2);
            estado_cuenta_pagos_table.ajax.reload();
            agregarToast('exito', 'Comprobante adjunto', 'Comprobante adjuntado con exito!', true);
        }
    }).fail((err) => {
        $('#updateEstadoCuentaPago').show();
        $('#saveEstadoCuentaPagoLoading').hide();
        var mensaje = err.responseJSON.message;
        var errorsMsg = "";
        if (typeof mensaje === 'object') {
            for (field in mensaje) {
                var errores = mensaje[field];
                for (campo in errores) {
                    errorsMsg += field+": "+errores[campo]+" <br>";
                }
                agregarToast('error', 'Actuailización errada', errorsMsg);
            };
        } else {
            agregarToast('error', 'Actuailización errada', mensaje);
        }
    });

    
});

$(document).on('change', '#fecha_desde_estado_cuenta_pagos', function () {
    estado_cuenta_pagos_table.ajax.reload();
});

$(document).on('change', '#fecha_hasta_estado_cuenta_pagos', function () {
    estado_cuenta_pagos_table.ajax.reload();
});

$(document).on('change', '#estado_estado_cuenta_pagos', function () {
    estado_cuenta_pagos_table.ajax.reload();
});

$(document).on('change', '#fecha_desde_estado_cuenta_facturas', function () {
    cargarCuentasCobro();
});

$(document).on('change', '#fecha_hasta_estado_cuenta_facturas', function () {
    cargarCuentasCobro();
});

function showViewEstadoCuenta(tipo) {
    ecPestana = tipo;
    var pestanas = { 1: '#button_estado_cuenta', 2: '#button_historico_pagos', 3: '#button_historico_cxc' };
    $('.ec-tab').removeClass('activo').attr('aria-selected', 'false');
    $(pestanas[tipo]).addClass('activo').attr('aria-selected', 'true');

    $('#reloadEstadoCuenta').hide();
    $('#table_estado_cuenta').hide();
    $('#table_estado_cuenta').hide();
    if ($pasarela_pagos) {
        $('#generatePagoEstadoCuenta').hide();
        $('#generatePagoEstadoCuentaDisabled').hide();
    }

    $('#generateComprobanteEstadoCuenta').hide();
    $('#generateComprobanteEstadoCuentaDisabled').show();
    
    switch (tipo) {
        case 1:
            $('#reloadEstadoCuenta').show();
            $('#table_estado_cuenta').show();
            $('#table_pagos_estado_cuenta').hide();
            $('#table_facturas_estado_cuenta').hide();
            
            if (totalCuentasPagar && $idFormaPagoComprobante) {
                if ($pasarela_pagos) $('#generatePagoEstadoCuenta').show();
                $('#generateComprobanteEstadoCuenta').show();
            } else {
                if ($pasarela_pagos) $('#generatePagoEstadoCuentaDisabled').show();
                $('#generateComprobanteEstadoCuentaDisabled').show();
            }
            break;
        case 2:
            $('#table_estado_cuenta').hide();
            if ($pasarela_pagos) $('#generatePagoEstadoCuenta').hide();
            $('#table_pagos_estado_cuenta').show();
            $('#table_facturas_estado_cuenta').hide();
            estado_cuenta_pagos_table.ajax.reload();
            break;
        case 3:
            $('#table_estado_cuenta').hide();
            $('#table_pagos_estado_cuenta').hide();
            $('#table_facturas_estado_cuenta').show();
            cargarCuentasCobro();
            break;
        default:
            break;
    }
}

function getTotalesEstadoCuenta(showButtonPay = true)  {
    if ($pasarela_pagos) {
        $('#generatePagoEstadoCuenta').hide();
        $('#generatePagoEstadoCuentaDisabled').show();
    }
    
    $('#generateComprobanteEstadoCuenta').hide();
    $('#generateComprobanteEstadoCuentaDisabled').show();

    $.ajax({
        url: base_url + 'estadocuenta-total',
        method: 'GET',
        headers: headers,
        dataType: 'json',
        data: ecConsulta({}),
    }).done((res) => {
        if (res.success) {
            totalCuentasPagar = res.data.total_cuentas_pagar - (res.data.total_descuento || 0);
            
            if (showButtonPay) {
                if ($pasarela_pagos) {
                    $('#generatePagoEstadoCuenta').show();
                    $('#generatePagoEstadoCuentaDisabled').hide();
                }
                if ($idFormaPagoComprobante) {
                    $('#generateComprobanteEstadoCuenta').show();
                    $('#generateComprobanteEstadoCuentaDisabled').hide();
                }
            }
            
            $('#total_estado_cuentaxp').hide();
            $('#divider_total_estado_cuenta').hide();

            if (res.data.total_cuentas_cobrar) {
                $('#total_estado_cuentaxp').show();
                $('#divider_total_estado_cuenta').show();

                var countC = new CountUp('total_estado_cuentaxp', 0, res.data.total_cuentas_cobrar);
                    countC.start();
            }

            var totalPagar = res.data.total_cuentas_pagar;
            var descuento = res.data.total_descuento || 0;
            var totalFinal = totalPagar - descuento;

            $('#descuento_wrapper').hide();
            $('#total_final_wrapper').hide();

            // Al día o con saldo pendiente, en el encabezado
            var $estado = $('#ec_estado').removeClass('al-dia pendiente');
            if (totalPagar > 0) $estado.addClass('pendiente').text('Saldo pendiente');
            else $estado.addClass('al-dia').text('Estás al día');

            if(descuento > 0){

                $('#descuento_wrapper').show();
                $('#total_final_wrapper').show();

                var countD = new CountUp('descuento_estado_cuenta', 0, descuento);
                countD.start();

                var countF = new CountUp('total_final_estado_cuenta', 0, totalFinal);
                countF.start();
            }

            var countA = new CountUp('total_estado_cuenta', 0, res.data.total_cuentas_pagar);
                countA.start();

            var countB = new CountUp('cuenta_cobro_estado_cuenta', 0, res.data.total_cuentas_cobro);
                countB.start();

            var countC = new CountUp('pagos_estado_cuenta', 0, res.data.total_pagos);
                countC.start();

                
        }
    }).fail((err) => {
        var mensaje = err.responseJSON.message;
        var errorsMsg = "";
        if (typeof mensaje === 'object') {
            for (field in mensaje) {
                var errores = mensaje[field];
                for (campo in errores) {
                    errorsMsg += field+": "+errores[campo]+" <br>";
                }
                agregarToast('error', 'Creación errada', errorsMsg);
            };
        } else {
            agregarToast('error', 'Creación errada', mensaje);
        }
    });
}

function clearFormEstadoCuenta() {
    $('#fecha_pago_estado_cuenta').val('');
    $('#valor_comprobante_estado_cuenta').val('');
    $('#valor_pago_estado_cuenta').val('');
    $('#imagen_comprobante_estado_cuenta').val('');
    // Sin esto, el siguiente comprobante se enviaba con la foto del anterior
    comprobanteFile = null;
    $('#vistaPreviaComprobante').attr('src', '').hide();
    $('#ec_subir').removeClass('con-archivo');
    $('#ec_subir_texto').text('Toca para subir la foto del comprobante');
    $('#ec_subir_ayuda').text('o arrástrala aquí · JPG o PNG');
    $('#estadoCuentaPagoForm').removeClass('was-validated');
}

/* Ventana de pago: en línea, adjuntar comprobante o editar uno pendiente */
function ecModoVentana(modo) {
    var saldo = ecPesos(totalCuentasPagar || 0);
    var enLinea = modo === 'pasarela';

    $('#imagenes_pasarela').toggle(enLinea);
    $('#ec_ayuda_comprobante').toggle(modo === 'comprobante');
    $('#textEstadoCuentaPagoCreate').toggle(modo !== 'editar').text(enLinea ? 'Pagar en línea' : 'Adjuntar comprobante');
    $('#textEstadoCuentaPagoUpdate').toggle(modo === 'editar');
    $('#ec_modal_icono').attr('class', enLinea ? 'fas fa-credit-card' : 'fas fa-paperclip');
    $('#ec_modal_sub').text(
        modo === 'editar' ? 'Aquí puedes corregir el valor. Para cambiar la foto o la fecha, elimínalo y adjúntalo de nuevo.'
        : enLinea ? 'Tu saldo es ' + saldo + '. Puedes pagarlo todo o un abono.'
        : 'Tu saldo es ' + saldo + '.'
    );
}

/* Resalta la zona al arrastrar una foto encima */
$(document).on('dragenter dragover', '#ec_subir', function () { $(this).addClass('arrastrando'); });
$(document).on('dragleave drop', '#ec_subir', function () { $(this).removeClass('arrastrando'); });

function readFileEstadoCuenta(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Verificar formato (igual que en readURL)
        const fileName = file.name.toLowerCase();
        const isHeic = fileName.endsWith('.heic') || fileName.endsWith('.heif');
        
        if (isHeic) {
            agregarToast('warning', 'Formato no compatible', 'Formato HEIC no compatible. Por favor, tome la foto en formato JPEG o cambie la configuración:\n' +
                'Configuración > Cámara > Formatos > Seleccione "Más Compatible"', false);
            input.value = ''; // Limpiar input
            return;
        }

        if (file.type && file.type.indexOf('image/') !== 0) {
            agregarToast('warning', 'Archivo no compatible', 'Sube una foto o captura del comprobante (JPG o PNG).', false);
            input.value = '';
            return;
        }

        $('#ec_subir').addClass('con-archivo');
        $('#ec_subir_texto').text(file.name);
        $('#ec_subir_ayuda').text('Toca para cambiarla');

        const reader = new FileReader();
        
        reader.onload = function (e) {
            const img = new Image();
            
            img.onload = function() {
                // Limitar tamaño máximo si es necesario
                const maxWidth = 800;
                const maxHeight = 800;
                let width = img.width;
                let height = img.height;
                
                // Redimensionar si es muy grande
                if (width > maxWidth || height > maxHeight) {
                    if (width > height) {
                        height = (maxWidth / width) * height;
                        width = maxWidth;
                    } else {
                        width = (maxHeight / height) * width;
                        height = maxHeight;
                    }
                }
                
                // Crear canvas
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                
                canvas.width = width;
                canvas.height = height;
                
                // Rotar 90 grados si es necesario (para iPhone en modo retrato)
                if (img.width < img.height) {
                    canvas.width = height;
                    canvas.height = width;
                    ctx.translate(height / 2, width / 2);
                    ctx.rotate(90 * Math.PI / 180);
                    ctx.drawImage(img, -width / 2, -height / 2, width, height);
                } else {
                    ctx.drawImage(img, 0, 0, width, height);
                }
                
                // Convertir a base64
                const base64Image = canvas.toDataURL('image/jpeg', 0.7);
                
                // Asignar a tu variable (igual que antes)
                comprobanteFile = base64Image;
                
                // Opcional: si tienes vista previa para el comprobante
                if ($('#vistaPreviaComprobante').length) {
                    $('#vistaPreviaComprobante').attr('src', base64Image).show();
                }
            };
            
            img.src = e.target.result;
        };
        
        reader.readAsDataURL(file);
    }
}

$(document).on({
    keyup: function(event) {
        if (event.keyCode >= 96 && event.keyCode <= 105 || event.keyCode == 110 || event.keyCode == 8 || event.keyCode == 46) {
            formatCurrency($(this));
        }
    },
    blur: function() {
        formatCurrency($(this), "blur");
    }
}, "#containner-estadocuenta input[data-type='currency']");

$(document).on('click', '#reloadEstadoCuenta', function () {
    showViewEstadoCuenta(1);
    getTotalesEstadoCuenta();
    estado_cuenta_table.ajax.reload();
});
/* ============================================================
   CUENTAS DE COBRO: una tarjeta por mes con su detalle
   El servidor manda cada cuenta como una fila total seguida de sus conceptos.
   ============================================================ */
var EC_MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/* "2026-12-01" → { mes: 'diciembre', corto: 'DIC', anio: '2026' } sin pasar por Date (evita el desfase de zona horaria) */
function ecMes(fecha) {
    var p = String(fecha || '').split('-');
    var mes = EC_MESES[parseInt(p[1], 10) - 1];
    if (!mes) return { mes: fecha || '', corto: '', anio: '' };
    return { mes: mes, corto: mes.substring(0, 3).toUpperCase(), anio: p[0] };
}

function ecAgruparCuentas(filas) {
    var cuentas = [];
    filas.forEach(function (fila) {
        if (fila.total) {
            cuentas.push({ id: fila.id, id_nit: fila.id_nit, fecha: fila.fecha_manual, valor: parseFloat(fila.valor) || 0, conceptos: [] });
        } else if (cuentas.length) {
            cuentas[cuentas.length - 1].conceptos.push(fila);
        }
    });
    return cuentas;
}

function ecTarjetaCuenta(cuenta, indice) {
    var m = ecMes(cuenta.fecha);
    var abierta = indice === 0;
    var cobros = cuenta.conceptos.filter(function (c) { return !c.naturaleza_opuesta; }).length;
    var cruces = cuenta.conceptos.length - cobros;

    var detalle = cuenta.conceptos.map(function (c) {
        var cruce = !!c.naturaleza_opuesta;
        var nombre = cruce ? String(c.concepto || '').replace(/^CRUCE ANTICIPOS\s*/i, '') : c.concepto;
        return '<li class="' + (cruce ? 'cruce' : '') + '">'
            + '<div class="ec-cxc-concepto">'
            +   '<b>' + ecEscapar(nombre) + '</b>'
            +   '<small>' + (cruce ? '<i class="fas fa-piggy-bank" aria-hidden="true"></i> Pagado con tu saldo a favor' : ecEscapar(c.documento_referencia)) + '</small>'
            + '</div>'
            + '<span class="ec-cxc-valor cifra">' + (cruce ? '− ' : '') + ecPesos(c.valor) + '</span>'
            + '</li>';
    }).join('');

    var resumen = cobros + (cobros === 1 ? ' concepto' : ' conceptos') + (cruces ? ' · ' + cruces + (cruces === 1 ? ' cruce' : ' cruces') + ' con saldo a favor' : '');

    return '<article class="ec-cxc' + (abierta ? ' abierta' : '') + '">'
        + '<div class="ec-cxc-cabeza">'
        +   '<div class="ec-cxc-fecha" aria-hidden="true"><b>' + m.corto + '</b><span>' + m.anio + '</span></div>'
        +   '<div class="ec-cxc-titulo">'
        +     '<h4>Cuenta de cobro de ' + m.mes + ' ' + m.anio + (indice === 0 ? ' <span class="ec-cxc-nueva">Más reciente</span>' : '') + '</h4>'
        +     '<small>' + resumen + '</small>'
        +   '</div>'
        +   '<div class="ec-cxc-total"><small>Total</small><b class="cifra">' + ecPesos(cuenta.valor) + '</b></div>'
        +   '<div class="ec-cxc-acc">'
        +     '<button type="button" class="ec-mini principal ec-cxc-pdf" data-nit="' + ecEscapar(cuenta.id_nit) + '" data-periodo="' + ecEscapar(cuenta.fecha) + '"><i class="fas fa-file-pdf" aria-hidden="true"></i> PDF</button>'
        +     (cuenta.conceptos.length ? '<button type="button" class="ec-mini icono ec-cxc-ver" aria-expanded="' + abierta + '" aria-label="Ver detalle de ' + m.mes + ' ' + m.anio + '"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>' : '')
        +   '</div>'
        + '</div>'
        + (cuenta.conceptos.length ? '<ul class="ec-cxc-detalle">' + detalle + '</ul>' : '')
        + '</article>';
}

function cargarCuentasCobro() {
    var $lista = $('#ec_cxc_lista');
    var $resumen = $('#ec_cxc_resumen');
    if (!$lista.length) return;

    if (ec_cxc_peticion) ec_cxc_peticion.abort();
    $lista.attr('aria-busy', 'true').html('<div class="ec-cxc ec-cxc-esqueleto"></div><div class="ec-cxc ec-cxc-esqueleto"></div><div class="ec-cxc ec-cxc-esqueleto"></div>');
    $resumen.text('');

    ec_cxc_peticion = $.ajax({
        url: base_url + 'estadocuenta-facturas',
        method: 'GET',
        headers: headers,
        dataType: 'json',
        data: ecConsulta({
            fecha_desde: $('#fecha_desde_estado_cuenta_facturas').val(),
            fecha_hasta: $('#fecha_hasta_estado_cuenta_facturas').val(),
        }),
    }).done(function (res) {
        var cuentas = ecAgruparCuentas((res && res.data) || []);
        $lista.attr('aria-busy', 'false');

        if (!cuentas.length) {
            $lista.html('<div class="ec-vacio"><i class="fas fa-file-circle-check" aria-hidden="true"></i><b>No hay cuentas de cobro en estas fechas</b><span>Prueba con otro rango de fechas.</span></div>');
            return;
        }

        var total = cuentas.reduce(function (s, c) { return s + c.valor; }, 0);
        $resumen.html('<b>' + cuentas.length + '</b> ' + (cuentas.length === 1 ? 'cuenta de cobro' : 'cuentas de cobro') + ' · <b class="cifra">' + ecPesos(total) + '</b> facturado');
        $lista.html(cuentas.map(ecTarjetaCuenta).join(''));
    }).fail(function (err) {
        if (err.statusText === 'abort') return;
        $lista.attr('aria-busy', 'false').html('<div class="ec-vacio mal"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><b>No pudimos cargar tus cuentas de cobro</b><span>' + ecEscapar((err.responseJSON && err.responseJSON.message) || 'Intenta de nuevo en un momento.') + '</span></div>');
    }).always(function () {
        ec_cxc_peticion = null;
    });
}

/* Abrir o cerrar el detalle: con el botón o tocando la cabecera */
$(document).on('click', '.ec-cxc-cabeza', function (e) {
    if ($(e.target).closest('.ec-cxc-pdf').length) return;
    var $tarjeta = $(this).closest('.ec-cxc');
    if (!$tarjeta.find('.ec-cxc-detalle').length) return;
    var abierta = !$tarjeta.hasClass('abierta');
    $tarjeta.toggleClass('abierta', abierta).find('.ec-cxc-ver').attr('aria-expanded', abierta);
});

$(document).on('click', '.ec-cxc-pdf', function () {
    window.open('/facturacion-show-pdf?id_nit=' + encodeURIComponent($(this).data('nit')) + '&periodo=' + encodeURIComponent($(this).data('periodo')), '_blank');
});

/* ============================================================
   CONSULTAR A OTRO PROPIETARIO (dioses y administración)
   El servidor solo atiende id_nit_consulta si el usuario tiene permiso (EstadoCuentaController::nitConsultado).
   Mientras se ve a otro, la vista queda en solo lectura: nada de pagar, adjuntar, editar ni eliminar a su nombre.
   ============================================================ */
var ecNitConsulta = null;
var ecPestana = 1;

function ecConsulta(datos) {
    if (ecNitConsulta) datos.id_nit_consulta = ecNitConsulta;
    return datos;
}

function ecIniciarConsulta() {
    var $combo = $('#ec_nit_consulta');
    if (!$combo.length || typeof $puedeVerOtrosEstadoCuenta === 'undefined' || !$puedeVerOtrosEstadoCuenta) return;

    $combo.select2({
        theme: 'bootstrap-5',
        delay: 250,
        placeholder: 'Buscar por nombre, documento o inmueble…',
        allowClear: true,
        minimumInputLength: 1,
        language: {
            noResults: function () { return 'No hay resultados'; },
            searching: function () { return 'Buscando…'; },
            inputTooShort: function () { return 'Escribe para buscar'; }
        },
        ajax: {
            url: base_url_erp + 'nit/combo-nit',
            headers: headersERP,
            dataType: 'json',
            data: function (params) { return { search: params.term }; },
            processResults: function (data) { return { results: data.data }; }
        }
    });

    $combo.on('change', function () {
        var dato = $combo.select2('data')[0];
        ecVerPropietario($combo.val() || null, dato ? dato.text : '');
    });
}

function ecVerPropietario(idNit, nombre) {
    // Elegir el propio es lo mismo que volver a "el mío"
    ecNitConsulta = idNit && String(idNit) !== String($idNitEstadoCuenta) ? idNit : null;

    var ajeno = !!ecNitConsulta;
    $('.ec').toggleClass('ec-ajeno', ajeno);
    $('#ec_viendo').toggle(ajeno).find('b').text(nombre);
    $('#ec_ver_mio').toggle(ajeno && !!$idNitEstadoCuenta);

    // Sin propio y sin elegido: no hay nada que consultar
    if (!ajeno && !$idNitEstadoCuenta) {
        $('#ec_estado').removeClass('al-dia pendiente').text('Elige un propietario');
        return;
    }

    getTotalesEstadoCuenta();
    estado_cuenta_table.ajax.reload();
    showViewEstadoCuenta(ecPestana);
}

$(document).on('click', '#ec_ver_mio', function () {
    $('#ec_nit_consulta').val(null).trigger('change');
});

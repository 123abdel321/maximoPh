var dataNit = null;
var empresas_table = null;
var estadoFiltroEmpresas = '';
var buscarEmpresasTimer = null;

// Estado de la empresa: [color del sello, texto]
const ESTADOS_EMPRESA = {
    0: ['', 'Inactiva'],
    1: ['ok', 'Activa'],
    2: ['ojo', 'Periodo de gracia'],
    3: ['mal', 'Morosa'],
    4: ['', 'Retirada'],
    5: ['ojo', 'Pago pendiente'],
};

function emTexto(valor) {
    return $('<i>').text(valor == null ? '' : valor).html().replace(/"/g, '&quot;');
}

function emNumero(valor, decimales = 0) {
    return Number(valor || 0).toLocaleString('es-CO', { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
}

function logoEmpresa(row) {
    if (row.logo) {
        var url = row.logo.includes('http') ? row.logo : bucketUrl + row.logo;
        return `<img class="em-logo" src="${emTexto(url)}" alt="" loading="lazy">`;
    }
    var iniciales = String(row.razon_social || row.nombre || '?').trim().split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase();
    return `<span class="em-iniciales" aria-hidden="true">${emTexto(iniciales)}</span>`;
}

function instalacionempresaInit() {
    estadoFiltroEmpresas = '';
    var vacio = '<div class="pv-vacio"><i class="fas fa-building"></i><strong>No hay empresas para mostrar</strong>Prueba con otra búsqueda o quita el filtro.</div>';

    empresas_table = $('#empresasTable').DataTable({
        pageLength: 20,
        dom: 'r<"pv-tabla"t><"pv-pie"ip>',
        paging: true,
        ordering: false,
        autoWidth: false,
        responsive: false,
        processing: true,
        serverSide: true,
        deferLoading: 0,
        language: Object.assign({}, lenguajeDatatable, { sEmptyTable: vacio, sZeroRecords: vacio, emptyTable: vacio, zeroRecords: vacio }),
        ajax: {
            type: "GET",
            headers: headers,
            url: base_url + 'empresas',
            data: function (d) {
                d.estado = estadoFiltroEmpresas;
                d.search = { value: ($('#searchInputEmpresa').val() || '').trim() };
                delete d.columns;
            },
            dataSrc: function (res) {
                pintarResumenEmpresas(res.resumen);
                return res.data || [];
            },
            error: function (err) {
                $('#empresasTable_processing').hide();
                agregarToast('error', 'No se pudieron cargar las empresas', (err.responseJSON && err.responseJSON.message) || 'Inténtalo de nuevo.');
            },
        },
        createdRow: function (row, data) {
            $(row).toggleClass('actual', !!data.actual);
        },
        columns: [
            {
                data: function (row) {
                    var nit = row.nit ? `${row.nit}${row.dv !== null && row.dv !== undefined && row.dv !== '' ? '-' + row.dv : ''}` : '';
                    return `<div class="em-empresa">${logoEmpresa(row)}<div>
                        <span class="em-nombre">${emTexto(row.razon_social || row.nombre)}</span>
                        <span class="em-sub">${nit ? 'NIT ' + emTexto(nit) : ''}</span>
                    </div></div>`;
                },
            },
            {
                data: function (row) {
                    var [color, texto] = ESTADOS_EMPRESA[row.estado] || ['', 'Desconocido'];
                    var actual = row.actual ? ' <span class="pv-sello azul"><i class="fas fa-location-dot"></i> Estás aquí</span>' : '';
                    return `<span class="pv-sello ${color}">${texto}</span>${actual}`;
                },
            },
            {
                data: function (row) {
                    var html = '';
                    if (row.correo) html += `<span class="em-sub" style="color: var(--pv-tinta)"><i class="fas fa-envelope"></i>${emTexto(row.correo)}</span>`;
                    if (row.telefono) html += `<span class="em-sub"><i class="fas fa-phone"></i>${emTexto(row.telefono)}</span>`;
                    return html || '<span class="pv-cero">Sin datos</span>';
                },
            },
            {
                data: function (row) {
                    if (!row.usuario) return '<span class="pv-cero">Sin responsable</span>';
                    var nombre = [row.usuario.firstname, row.usuario.lastname].filter(Boolean).join(' ');
                    return `<span>${emTexto(nombre)}</span><span class="em-sub">${emTexto(row.usuario.email)}</span>`;
                },
            },
            { data: (row) => emNumero(row.numero_unidades), className: 'der' },
            { data: (row) => '$ ' + emNumero(row.valor_suscripcion_mensual), className: 'der' },
            {
                className: 'acc',
                data: function (row) {
                    var html = `<button type="button" class="pv-btn icono chico edit-empresa" data-id="${row.id}" title="Editar datos" aria-label="Editar datos"><i class="fas fa-pen"></i></button>`;
                    if (!row.actual) html += `<button type="button" class="pv-btn chico select-empresa" data-id="${row.id}"><i class="fas fa-right-to-bracket"></i> Entrar</button>`;
                    return html;
                },
            },
        ],
    });

    empresas_table.on('click', '.edit-empresa', function () {
        var data = getDataById($(this).data('id'), empresas_table);
        if (!data) return;
        clearFormularioEditEmpresa();

        if (data.logo) {
            var imagen = data.logo.includes(bucketUrl) ? data.logo : bucketUrl + data.logo;
            $('#new_avatar_empresa_edit').attr('src', imagen).show();
            $('#default_avatar_empresa_edit').hide();
        } else {
            $('#default_avatar_empresa_edit').show();
            $('#new_avatar_empresa_edit').hide();
        }

        var numero_unidades = parseFloat(data.numero_unidades) || 0;
        var total_mensualidad = parseFloat(data.valor_suscripcion_mensual) || 0;
        var valor_unidades = numero_unidades && total_mensualidad ? total_mensualidad / numero_unidades : 0;

        $("#id_empresa_up").val(data.id);
        $("#razon_social_empresa_edit").val(data.razon_social);
        $("#nombre_completo_empresa_edit").val(data.nombre);
        $("#nit_empresa_edit").val(data.nit);
        $("#telefono_empresa_edit").val(data.telefono);
        $("#direccion_empresa_edit").val(data.direccion);
        $("#correo_empresa_edit").val(data.correo);
        $("#numero_unidades_edit").val(new Intl.NumberFormat("ja-JP").format(numero_unidades));
        $("#valor_unidades_edit").val(new Intl.NumberFormat("ja-JP").format(valor_unidades));
        $("#total_mensualidad_edit").val(new Intl.NumberFormat("ja-JP").format(total_mensualidad));

        $("#empresaEditFormModal").modal('show');
    });

    empresas_table.on('click', '.select-empresa', function () {
        var data = getDataById($(this).data('id'), empresas_table);
        if (!data) return;
        var $boton = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Entrando…');

        $.ajax({
            url: base_url + 'select-empresa',
            method: 'POST',
            data: JSON.stringify({ id_empresa: data.id }),
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            if (!res.success) return;
            localStorage.setItem("token_db_portafolio", res.token_db_portafolio);
            localStorage.setItem("empresa_nombre", res.empresa.razon_social);
            localStorage.setItem("notificacion_code", res.notificacion_code);
            localStorage.setItem("notificacion_code_general", res.notificacion_code_general);
            localStorage.setItem("fondo_sistema", res.fondo_sistema);
            localStorage.setItem("empresa_logo", res.empresa.logo);

            var itemMenuActiveIn = localStorage.getItem("item_active_menu");
            if (!(itemMenuActiveIn == 0 || itemMenuActiveIn == 1 || itemMenuActiveIn == 2 || itemMenuActiveIn == 3)) {
                localStorage.setItem("item_active_menu", 'contabilidad');
            }

            agregarToast('exito', 'Empresa seleccionada', `Entrando a ${res.empresa.razon_social}…`, true);
            location.reload();
        }).fail((err) => {
            $boton.prop('disabled', false).html('<i class="fas fa-right-to-bracket"></i> Entrar');
            var mensaje = err.responseJSON && err.responseJSON.message;
            agregarToast('error', 'No se pudo entrar', typeof mensaje === 'string' ? mensaje : arreglarMensajeError(mensaje || 'Inténtalo de nuevo.'));
        });
    });

    empresas_table.ajax.reload();

    document.getElementById('razon_social_empresa_nueva').removeEventListener('input', soloLetras);
    document.getElementById('razon_social_empresa_nueva').addEventListener('input', soloLetras);
}

function pintarResumenEmpresas(resumen) {
    if (!resumen) return;
    var estados = resumen.estados || {};
    var $cifras = $('#empresasCifras');
    $cifras.find('[data-cifra=total]').text(emNumero(resumen.total));
    $cifras.find('[data-cifra=activas]').text(emNumero(estados[1] || 0));
    $cifras.find('[data-cifra=unidades]').text(emNumero(resumen.unidades));
    $cifras.find('[data-cifra=mensualidad]').text('$ ' + emNumero(resumen.mensualidad));

    // Solo se muestran los estados que tienen empresas (y el elegido, para poder quitarlo)
    $('#empresasFiltros [data-conteo=todas]').text(emNumero(resumen.total));
    $('#empresasFiltros button[data-estado!=""]').each(function () {
        var estado = String($(this).data('estado'));
        var n = estados[estado] || 0;
        $(this).find('b').text(emNumero(n));
        $(this).prop('hidden', n === 0 && estado !== estadoFiltroEmpresas);
    });
}

function recargarEmpresas() {
    if (empresas_table) empresas_table.ajax.reload();
}

// Filtros: estado y búsqueda (mientras se escribe, con una pausa)
$(document).on('click', '#empresasFiltros button', function () {
    estadoFiltroEmpresas = String($(this).data('estado') ?? '');
    $('#empresasFiltros button').each(function () {
        $(this).attr('aria-pressed', String(String($(this).data('estado') ?? '') === estadoFiltroEmpresas));
    });
    recargarEmpresas();
});

$(document).on('input', '#empresasMaximo #searchInputEmpresa', function () {
    clearTimeout(buscarEmpresasTimer);
    buscarEmpresasTimer = setTimeout(recargarEmpresas, 350);
});

// Lo llamaba el buscador anterior: se deja por si queda en caché una vista vieja
function searchEmpresas(event) {
    if (event && event.key === 'Enter') recargarEmpresas();
}

$(document).on('click', '#generateNuevaEmpresa', function () {
    $("#form-empresa-rut").show();
    $("#form-empresa-create").hide();
    $("#empresaFormModal").modal('show');

    clearFormularioEmpresa();
});

$(document).on('click', '#omitirEmpresa', function () {
    $("#form-empresa-rut").hide();
    $("#form-empresa-create").show();
});

$(document).on('change', '#file_rut_empresa', function () {
    
    $("#omitirEmpresa").hide();
    $("#omitirEmpresaLoading").show();

    var ajxForm = document.getElementById("form-empresa-rut");
    var data = new FormData(ajxForm);
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "loadrut");
    xhr.send(data);
    xhr.onload = function(res) {
        var responseData = JSON.parse(res.currentTarget.response);

        
        dataNit = responseData.data;

        if (dataNit.razon_social && dataNit.razon_social != " ") $("#razon_social_empresa_nueva").val(dataNit.razon_social);
        if (dataNit.nombre_completo && dataNit.nombre_completo != " ") $("#nombre_completo_empresa_nueva").val(dataNit.nombre_completo);
        if (dataNit.nit) $("#nit_empresa_nueva").val(dataNit.nit);
        if (dataNit.email) $("#email_empresa_nueva").val(dataNit.email);
        if (dataNit.telefono) $("#telefono_empresa_nueva").val(dataNit.telefono);
        if (dataNit.direccion) $("#direccion_empresa_nueva").val(dataNit.direccion);

        $("#form-empresa-rut").hide();
        $("#form-empresa-create").show();
        $('#omitirEmpresa').show();
        $('#omitirEmpresaLoading').hide();
    };
    xhr.onerror = function (res) {
        var res = JSON.parse(res.currentTarget.response);

        agregarToast('error', 'Carga errada', res.message);
    };
});

function mensajeRespuestaEmpresa(data) {
    var mensaje = data && (data.message || data.errors);
    if (!mensaje) return 'Inténtalo de nuevo.';
    return typeof mensaje === 'string' ? mensaje : arreglarMensajeError(mensaje);
}

$(document).on('submit', '#containner-instalacionempresa #form-empresa-create', function(e) {
    e.preventDefault();

    var form = document.querySelector('#form-empresa-create');

    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
    }

    $('#saveEmpresa').hide();
    $('#saveEmpresaLoading').show();

    var ajxForm = document.getElementById("form-empresa-create");
    var data = new FormData(ajxForm);
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "instalacionempresa");
    xhr.send(data);
    xhr.onload = function(res) {
        var responseData = JSON.parse(res.currentTarget.response);

        $('#saveEmpresa').show();
        $('#saveEmpresaLoading').hide();

        if (res.currentTarget.status >= 400 || responseData.success === false) {
            agregarToast('error', 'No se pudo crear la empresa', mensajeRespuestaEmpresa(responseData));
            return;
        }
        agregarToast('exito', 'Instalación completada', 'La empresa quedó creada.');
        
        $("#empresaFormModal").modal('hide');

        empresas_table.ajax.reload();
    };
    xhr.onerror = function (res) {
        var responseData = JSON.parse(res.currentTarget.response);
        agregarToast('error', 'Carga errada', responseData.message);
    };
});

$(document).on('submit', '#containner-instalacionempresa #form-empresa-update', function(e) {
    e.preventDefault();

    var form = document.querySelector('#form-empresa-update');

    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
    }

    $('#updateEmpresa').hide();
    $('#updateEmpresaLoading').show();

    var ajxForm = document.getElementById("form-empresa-update");
    var data = new FormData(ajxForm);
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "actualizarempresa");
    xhr.send(data);
    xhr.onload = function(res) {
        var responseData = JSON.parse(res.currentTarget.response);

        $('#updateEmpresa').show();
        $('#updateEmpresaLoading').hide();

        if (res.currentTarget.status >= 400 || responseData.success === false) {
            agregarToast('error', 'No se pudo actualizar', mensajeRespuestaEmpresa(responseData));
            return;
        }
        agregarToast('exito', 'Empresa actualizada', 'Los datos quedaron guardados.');
        
        $("#empresaEditFormModal").modal('hide');

        empresas_table.ajax.reload();
    };
    xhr.onerror = function (res) {
        var responseData = JSON.parse(res.currentTarget.response);
        agregarToast('error', 'Carga errada', responseData.message);
    };
});

$(document).on({
    keyup: function(event) {
        if (event.keyCode >= 96 && event.keyCode <= 105 || event.keyCode == 110 || event.keyCode == 8 || event.keyCode == 46) {
            formatCurrency($(this));
        }
    },
    blur: function() {
        formatCurrency($(this), "blur");
    }
}, "#containner-instalacionempresa input[data-type='currency']");

function clearFormularioEmpresa() {
    $("#razon_social_empresa_nueva").val("");
    $("#nit_empresa_nueva").val("");
    $("#email_empresa_nueva").val("");
    $("#telefono_empresa_nueva").val("");
    $("#direccion_empresa_nueva").val("");

    $('#new_avatar_empresa_nueva').hide();
    $('#default_avatar_empresa_nueva').show();
}

function clearFormularioEditEmpresa() {
    $("#id_empresa_up").val("");
    $("#razon_social_empresa_edit").val("");
    $("#nit_empresa_edit").val("");
    $("#email_empresa_edit").val("");
    $("#telefono_empresa_edit").val("");
    $("#direccion_empresa_edit").val("");

    $('#new_avatar_empresa_edit').hide();
    $('#default_avatar_empresa_edit').show();
}

function changePrecioSuscripcion() {
    var valorUnidad = stringToNumberFloat($('#valor_unidades').val());
    var numeroUnidad = stringToNumberFloat($('#numero_unidades').val());

    $("#total_mensualidad").val(new Intl.NumberFormat("ja-JP").format(parseFloat(valorUnidad) * parseFloat(numeroUnidad)));
}

function changePrecioSuscripcionEdit() {
    var valorUnidad = stringToNumberFloat($('#valor_unidades_edit').val());
    var numeroUnidad = stringToNumberFloat($('#numero_unidades_edit').val());

    $("#total_mensualidad_edit").val(new Intl.NumberFormat("ja-JP").format(parseFloat(valorUnidad) * parseFloat(numeroUnidad)));
}

function readURLEmpresaNueva(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();

        reader.onload = function (e) {
            newImgProfile = e.target.result;
            $('#imagen_empresa_nueva').attr('src', e.target.result);
            $('#new_avatar_empresa').attr('src', e.target.result);
        };

        reader.readAsDataURL(input.files[0]);

        $('#default_avatar_empresa').hide();
        $('#new_avatar_empresa').show();
    }
}

function readURLEmpresaEdit(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();

        reader.onload = function (e) {
            newImgProfile = e.target.result;
            $('#imagen_empresa_edit').attr('src', e.target.result);
            $('#new_avatar_empresa_edit').attr('src', e.target.result);
        };

        reader.readAsDataURL(input.files[0]);

        $('#default_avatar_empresa_edit').hide();
        $('#new_avatar_empresa_edit').show();
    }
}
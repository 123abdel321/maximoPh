/* Perfil de copropietario: datos del nit, inmuebles, notificaciones de factura, foto y fondo del sistema.
   La contraseña se cambia desde "Mi perfil" (pide la actual). */
var $comboTipoDocumentoPerfil = null;
var copOriginal = null;

function copEsc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function copMensaje(res, porDefecto) {
    const m = res && res.message;
    if (m && typeof m === 'object') return Object.values(m).flat()[0] || porDefecto;
    return typeof m === 'string' && m ? m : porDefecto;
}

/* Campos del formulario: id del input -> nombre que espera el backend */
const COP_CAMPOS = {
    id_tipo_documento_perfil: 'id_tipo_documento',
    numero_documento_perfil: 'numero_documento',
    primer_nombre_perfil: 'primer_nombre',
    otros_nombres_perfil: 'otros_nombres',
    primer_apellido_perfil: 'primer_apellido',
    segundo_apellido_perfil: 'segundo_apellido',
    razon_social_perfil: 'razon_social',
    email_perfil: 'email',
    telefono_1_perfil: 'telefono_1',
    email_1_perfil: 'email_1',
    email_2_perfil: 'email_2',
};

function copLeer() {
    const data = {};
    Object.keys(COP_CAMPOS).forEach((id) => {
        const v = $('#' + id).val();
        data[COP_CAMPOS[id]] = typeof v === 'string' ? v.trim() : (v || '');
    });
    data.notificaciones_mail = $('#enviar_notificaciones_mail').is(':checked') ? '1' : '0';
    data.notificaciones_fisica = $('#enviar_notificaciones_fisica').is(':checked') ? '1' : '0';
    return data;
}

function copMarcarCambios() {
    if (!copOriginal) return;
    const hay = JSON.stringify(copLeer()) !== JSON.stringify(copOriginal);
    $('#cop-guardar').toggleClass('con-cambios', hay);
    $('#cop-deshacer').prop('hidden', !hay);
    $('#cop-estado').html(hay
        ? '<i class="fas fa-circle-dot" aria-hidden="true"></i> Tienes cambios sin guardar'
        : '<i class="fas fa-circle-check" aria-hidden="true"></i> Todo está guardado');
}

function copPintarFondo(ruta) {
    const url = ruta ? (/^https?:\/\//i.test(ruta) ? ruta : bucketUrl + ruta) : null;
    // Sin fondo propio mostramos el que el sistema tiene puesto ahora
    const actual = url ? `url("${url}")` : $('.fondo-sistema').css('background-image');
    const valido = actual && actual !== 'none';
    $('#cop-fondo-prev').css('background-image', valido ? actual : '');
    $('#cop-portada').css('background-image', valido ? actual : '').toggleClass('con-fondo', !!valido);
}

function copPintarInmuebles(lista) {
    const $l = $('#cop-inmuebles').attr('aria-busy', 'false').empty();
    lista = lista || [];
    if (!lista.length) {
        $l.append('<li class="cop-nada">Aún no tienes inmuebles asociados en esta copropiedad.</li>');
        $('#cop-sello-inm').prop('hidden', true);
        return;
    }
    const pesos = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
    const num = (v, dec) => (v === null || v === undefined || v === '' ? '—' : Number(v).toLocaleString('es-CO', { maximumFractionDigits: dec }));

    lista.forEach((i) => {
        const inquilino = /inquilino/i.test(i.tipo || '');
        $l.append(`
            <li class="cop-inm">
                <div class="cop-inm-cab">
                    <b>${copEsc(i.nombre || 'Inmueble')}</b>
                    <span class="cop-inm-tipo${inquilino ? ' inquilino' : ''}">${copEsc(i.tipo)}</span>
                </div>
                <p class="cop-inm-zona">${copEsc(i.zona || 'Sin zona')}</p>
                <dl class="cop-inm-datos">
                    <div><dt>Área</dt><dd>${i.area ? num(i.area, 2) + ' m²' : '—'}</dd></div>
                    <div><dt>Tu parte</dt><dd>${i.porcentaje !== null && i.porcentaje !== undefined ? num(i.porcentaje, 2) + '%' : '—'}</dd></div>
                    <div><dt>Administración</dt><dd>${i.valor ? copEsc(pesos.format(i.valor)) : '—'}</dd></div>
                </dl>
            </li>`);
    });
    $('#cop-sello-inm').prop('hidden', false).find('span').text(lista.length === 1 ? '1 inmueble' : `${lista.length} inmuebles`);
}

function perfilInit() {
    if ($('#id_tipo_documento_perfil').length) {
        $comboTipoDocumentoPerfil = $('#id_tipo_documento_perfil').select2({
            theme: 'bootstrap-5',
            dropdownParent: $('#cop'),
            width: '100%',
            placeholder: 'Elige el tipo',
            delay: 250,
            ajax: {
                url: base_url_erp + 'nit/combo-tipo-documento',
                headers: headersERP,
                dataType: 'json',
                processResults: (data) => ({ results: data.data }),
            },
        });
    }

    copPintarFondo(null);

    $.ajax({
        url: base_url + 'perfil',
        method: 'GET',
        headers: headers,
        dataType: 'json',
    }).done((res) => {
        copPintarFondo(res.fondo_sistema);
        const data = res.data;
        if (!data) return;

        if (data.tipo_documento) {
            const opcion = new Option(data.tipo_documento.codigo + ' - ' + data.tipo_documento.nombre, data.tipo_documento.id, true, true);
            $comboTipoDocumentoPerfil.append(opcion).trigger('change');
        }

        $('#numero_documento_perfil').val(data.numero_documento);
        $('#primer_nombre_perfil').val(data.primer_nombre);
        $('#otros_nombres_perfil').val(data.otros_nombres);
        $('#primer_apellido_perfil').val(data.primer_apellido);
        $('#segundo_apellido_perfil').val(data.segundo_apellido);
        $('#razon_social_perfil').val(data.razon_social);
        $('#email_perfil').val(data.email);
        $('#telefono_1_perfil').val(data.telefono_1);
        $('#email_1_perfil').val(data.email_1);
        $('#email_2_perfil').val(data.email_2);
        $('#enviar_notificaciones_mail').prop('checked', !!Number(res.notificaciones_mail));
        $('#enviar_notificaciones_fisica').prop('checked', !!Number(res.notificaciones_fisica));

        copPintarInmuebles(res.inmuebles);
        copOriginal = copLeer();
        copMarcarCambios();
    }).fail(() => {
        $('#cop-inmuebles').attr('aria-busy', 'false').html('<li class="cop-nada">No pudimos cargar tus inmuebles. Recarga la pantalla.</li>');
        agregarToast('error', 'No se pudo cargar tu perfil', 'Revisa tu conexión e inténtalo de nuevo.', true);
    });
}

/* Cambios sin guardar */
$(document).on('input change', '#cop-form :input, #cop-correos-extra :input, #enviar_notificaciones_mail, #enviar_notificaciones_fisica', function () {
    $(this).removeClass('is-invalid').siblings('.cop-error').remove();
    copMarcarCambios();
});

$(document).on('click', '#cop-deshacer', function () {
    if (!copOriginal) return;
    Object.keys(COP_CAMPOS).forEach((id) => {
        if (id === 'id_tipo_documento_perfil') $comboTipoDocumentoPerfil.val(copOriginal.id_tipo_documento).trigger('change');
        else $('#' + id).val(copOriginal[COP_CAMPOS[id]]);
    });
    $('#enviar_notificaciones_mail').prop('checked', copOriginal.notificaciones_mail === '1');
    $('#enviar_notificaciones_fisica').prop('checked', copOriginal.notificaciones_fisica === '1');
    $('#cop .is-invalid').removeClass('is-invalid');
    $('#cop .cop-error').remove();
    copMarcarCambios();
});

/* Guardar */
$(document).on('click', '#updatePerfil', function () {
    const $b = $(this);
    const data = copLeer();

    $('#cop .is-invalid').removeClass('is-invalid');
    $('#cop .cop-error').remove();

    const error = (id, texto) => {
        const $c = $('#' + id).addClass('is-invalid');
        $c.closest('.cop-campo').append(`<span class="cop-error">${copEsc(texto)}</span>`);
        return $c;
    };
    const correo = (v) => !v || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
    const fallas = [];
    if (!data.id_tipo_documento) fallas.push(error('id_tipo_documento_perfil', 'Elige el tipo de documento.'));
    if (!data.numero_documento) fallas.push(error('numero_documento_perfil', 'Escribe tu número de documento.'));
    if (!data.razon_social && !data.primer_nombre) fallas.push(error('primer_nombre_perfil', 'Escribe tu nombre.'));
    if (!data.razon_social && !data.primer_apellido) fallas.push(error('primer_apellido_perfil', 'Escribe tu apellido.'));
    ['email_perfil', 'email_1_perfil', 'email_2_perfil'].forEach((id) => {
        if (!correo(data[COP_CAMPOS[id]])) fallas.push(error(id, 'Este correo no es válido.'));
    });
    if (data.notificaciones_mail === '1' && !data.email && !data.email_1 && !data.email_2) {
        fallas.push(error('email_perfil', 'Para recibir la factura por correo necesitamos al menos un correo.'));
    }
    if (fallas.length) {
        fallas[0].trigger('focus');
        return;
    }

    $b.prop('disabled', true).find('span').text('Guardando…');

    $.ajax({
        url: base_url + 'perfil',
        method: 'PUT',
        data: JSON.stringify(data),
        headers: headers,
        dataType: 'json',
    }).done((res) => {
        copOriginal = copLeer();
        copMarcarCambios();
        if (res.data && res.data.nombre_completo) $('#cop-nombre').text(res.data.nombre_completo);
        $('#cop-sello-doc span').text(data.numero_documento);
        agregarToast('exito', 'Perfil guardado', 'Tus datos quedaron actualizados.', true);
    }).fail((err) => {
        const res = err.responseJSON || {};
        if (res.message && typeof res.message === 'object') {
            const inverso = {};
            Object.keys(COP_CAMPOS).forEach((id) => { inverso[COP_CAMPOS[id]] = id; });
            Object.keys(res.message).forEach((campo) => {
                if (inverso[campo]) error(inverso[campo], [].concat(res.message[campo])[0]);
            });
        }
        agregarToast('error', 'No se pudo guardar', copMensaje(res, 'Inténtalo de nuevo.'), true);
    }).always(() => {
        $b.prop('disabled', false).find('span').text('Guardar cambios');
    });
});

/* Foto: usa el mismo servicio que "Mi perfil" (también actualiza la foto del copropietario) */
$(document).on('change', '#imagen_perfil', function () {
    const archivo = this.files && this.files[0];
    this.value = '';
    if (!archivo) return;
    if (!/^image\/(jpeg|png|webp)$/.test(archivo.type)) return agregarToast('error', 'Formato no válido', 'La foto debe ser JPG, PNG o WEBP.', true);
    if (archivo.size > 2 * 1024 * 1024) return agregarToast('error', 'La foto es muy pesada', 'Elige una de máximo 2 MB.', true);

    const previa = URL.createObjectURL(archivo);
    const $a = $('#cop-avatar');
    const antes = $a.css('background-image');
    const teniaFoto = $a.hasClass('con-foto');
    $a.css('background-image', `url("${previa}")`).addClass('con-foto subiendo');

    const cuerpo = new FormData();
    cuerpo.append('avatar', archivo);
    fetch(base_url + 'mi-perfil/avatar', {
        method: 'POST',
        body: cuerpo,
        headers: { Authorization: headers.Authorization, 'X-CSRF-TOKEN': headers['X-CSRF-TOKEN'], Accept: 'application/json' },
    })
        .then(async (r) => ({ ok: r.ok, res: await r.json().catch(() => ({})) }))
        .then(({ ok, res }) => {
            if (!ok) throw res;
            const url = res.data && res.data.avatar;
            if (url) {
                $a.css('background-image', `url("${url}")`);
                $('.cab-avatar, .cab-quien-avatar').css('background-image', `url("${url}")`).text('');
            }
            agregarToast('exito', 'Foto actualizada', 'Ya se ve en tu perfil y en el encabezado.', true);
        })
        .catch((res) => {
            $a.css('background-image', teniaFoto ? antes : '').toggleClass('con-foto', teniaFoto);
            agregarToast('error', 'No se pudo subir la foto', copMensaje(res, 'Inténtalo de nuevo.'), true);
        })
        .finally(() => { $a.removeClass('subiendo'); URL.revokeObjectURL(previa); });
});

/* Fondo del sistema */
$(document).on('change', '#newFondoSistema', function () {
    const archivo = this.files && this.files[0];
    if (!archivo) return;
    if (!/^image\/(jpeg|png|webp)$/.test(archivo.type)) { this.value = ''; return agregarToast('error', 'Formato no válido', 'El fondo debe ser JPG, PNG o WEBP.', true); }
    if (archivo.size > 4 * 1024 * 1024) { this.value = ''; return agregarToast('error', 'La imagen es muy pesada', 'Elige una de máximo 4 MB.', true); }

    const previa = URL.createObjectURL(archivo);
    $('#cop-fondo-prev').css('background-image', `url("${previa}")`).addClass('subiendo');

    const cuerpo = new FormData();
    cuerpo.append('newFondoSistema', archivo);
    this.value = '';
    fetch(base_url + 'perfil', {
        method: 'POST',
        body: cuerpo,
        headers: { Authorization: headers.Authorization, 'X-CSRF-TOKEN': headers['X-CSRF-TOKEN'], Accept: 'application/json' },
    })
        .then(async (r) => ({ ok: r.ok, res: await r.json().catch(() => ({})) }))
        .then(({ ok, res }) => {
            if (!ok || !res.url) throw res;
            localStorage.setItem('fondo_sistema', res.url);
            $('.fondo-sistema').css('background-image', `url("${bucketUrl + res.url}")`);
            copPintarFondo(res.url);
            agregarToast('exito', 'Fondo actualizado', 'Así se verá el sistema de ahora en adelante.', true);
        })
        .catch((res) => {
            const propio = localStorage.getItem('fondo_sistema');
            copPintarFondo(propio && propio !== 'null' ? propio : null);
            agregarToast('error', 'No se pudo cambiar el fondo', copMensaje(res, 'Inténtalo de nuevo.'), true);
        })
        .finally(() => { $('#cop-fondo-prev').removeClass('subiendo'); URL.revokeObjectURL(previa); });
});

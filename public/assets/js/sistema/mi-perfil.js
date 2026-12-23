/* ============================================================
   MI PERFIL: panel lateral del menú del avatar.
   Ver y editar los datos propios, la foto y la contraseña.
   API: GET/PUT mi-perfil, PUT mi-perfil/clave, POST/DELETE mi-perfil/avatar (MiPerfilController)
   ============================================================ */
(function () {
    const panel = document.getElementById('mi-perfil');
    if (!panel) return;

    const fondo = document.getElementById('mp-fondo');
    const $p = $(panel);
    let datos = null;
    let antesDeAbrir = null;

    const vacio = (v) => (v === null || v === undefined || String(v).trim() === '');
    const fecha = (f, conHora) => {
        if (!f) return '—';
        const d = new Date(String(f).replace(' ', 'T'));
        if (isNaN(d)) return f;
        return d.toLocaleDateString('es-CO', { day: 'numeric', month: 'long', year: 'numeric', ...(conHora ? { hour: 'numeric', minute: '2-digit' } : {}) });
    };
    const hace = (f) => {
        if (!f) return '';
        const seg = (Date.now() - new Date(String(f).replace(' ', 'T')).getTime()) / 1000;
        if (isNaN(seg)) return '';
        if (seg < 90) return 'hace un momento';
        if (seg < 3600) return `hace ${Math.round(seg / 60)} min`;
        if (seg < 86400) { const h = Math.round(seg / 3600); return `hace ${h} ${h === 1 ? 'hora' : 'horas'}`; }
        const d = Math.round(seg / 86400);
        return d < 30 ? `hace ${d} ${d === 1 ? 'día' : 'días'}` : `el ${fecha(f)}`;
    };

    /* ---------- Abrir / cerrar ---------- */
    window.abrirMiPerfil = function (pestana) {
        antesDeAbrir = document.querySelector('.cab-avatar') || document.activeElement;
        const menu = document.querySelector('.cab-avatar[aria-expanded=true]');
        if (menu && window.bootstrap) bootstrap.Dropdown.getOrCreateInstance(menu).hide();
        mostrarPestana(pestana || 'datos');
        fondo.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        document.body.classList.add('mp-abierto');
        requestAnimationFrame(() => { fondo.classList.add('visible'); panel.classList.add('abierto'); });
        setTimeout(() => panel.focus(), 50);
        cargar();
    };

    function cerrar() {
        if (!panel.classList.contains('abierto')) return;
        panel.classList.remove('abierto');
        fondo.classList.remove('visible');
        panel.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('mp-abierto');
        setTimeout(() => { fondo.hidden = true; }, 250);
        verDatos();
        if (antesDeAbrir && antesDeAbrir.focus) antesDeAbrir.focus();
    }

    $('#mp-cerrar').on('click', cerrar);
    fondo.addEventListener('click', cerrar);
    panel.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { e.stopPropagation(); cerrar(); return; }
        if (e.key !== 'Tab') return;
        // El foco no sale del panel
        const focos = $p.find('button, input, textarea, [tabindex="0"], label.mp-foto-cambiar').filter(':visible:not(:disabled)').toArray();
        if (!focos.length) return;
        const primero = focos[0], ultimo = focos[focos.length - 1];
        if (e.shiftKey && document.activeElement === primero) { e.preventDefault(); ultimo.focus(); }
        else if (!e.shiftKey && document.activeElement === ultimo) { e.preventDefault(); primero.focus(); }
    });

    /* ---------- Cargar y pintar ---------- */
    function cargar() {
        $.ajax({ url: base_url + 'mi-perfil', headers: headers, dataType: 'json' })
            .done((res) => pintar(res.data))
            .fail(() => agregarToast('error', 'No se pudo cargar tu perfil', 'Inténtalo de nuevo en un momento.', true));
    }

    function pintar(d) {
        datos = d;
        $('#mp-nombre').text(d.nombre);
        $('#mp-correo').text(d.email || '');
        $('#mp-verificado').prop('hidden', !d.email_verificado);
        $('#mp-rol').text(d.rol).toggleClass('dios', !!d.es_dios);
        $('#mp-empresa').prop('hidden', !d.empresa).find('span').text(d.empresa ? d.empresa.razon_social : '');

        pintarAvatar(d);

        const c = d.cifras || {};
        $('#mp-c-empresas').text(c.empresas ?? 0);
        $('#mp-c-menus').text(c.menus ?? 0);
        $('#mp-c-sesiones').text(c.sesiones ?? 0);
        $('#mp-acceso').html(c.ultimo_acceso ? `<i class="fas fa-clock" aria-hidden="true"></i> Último movimiento ${hace(c.ultimo_acceso)}` : '');

        $p.find('[data-mp]').each(function () {
            const v = d[this.dataset.mp];
            $(this).text(vacio(v) ? 'Sin registrar' : v).toggleClass('vacio', vacio(v));
        });

        $('#mp-creado').text(fecha(d.creado));
        $('#mp-actualizado').text(fecha(d.actualizado, true));

        const $lista = $('#mp-empresas').empty();
        (d.empresas || []).forEach((e) => {
            $lista.append(
                $('<li>').toggleClass('actual', !!e.actual).append(
                    $('<span class="mp-e-ico"><i class="fas fa-building" aria-hidden="true"></i></span>'),
                    $('<span class="mp-e-texto">').append($('<b>').text(e.nombre), $('<small>').text(e.nit ? 'NIT ' + e.nit : '')),
                    $('<span class="mp-e-rol">').text(e.actual ? `${e.rol} · Actual` : e.rol)
                )
            );
        });
        if (!(d.empresas || []).length) $lista.append('<li class="mp-e-nada">No estás asociado a ninguna empresa.</li>');
        const faltan = (c.empresas || 0) - (d.empresas || []).length;
        $('#mp-empresas-mas').text(faltan > 0 ? `Y ${faltan} más. Usa el selector de empresa del encabezado para verlas todas.` : '').prop('hidden', faltan <= 0);
    }

    function pintarAvatar(d) {
        const $a = $('#mp-avatar');
        $('#mp-iniciales').text(d.iniciales || '?');
        $a.css('background-image', d.avatar ? `url("${d.avatar}")` : '').toggleClass('con-foto', !!d.avatar);
        $('#mp-quitar-foto').prop('hidden', !d.avatar);

        // También el avatar del encabezado
        const $cab = $('.cab-avatar, .cab-quien-avatar');
        if (d.avatar) $cab.css('background-image', `url("${d.avatar}")`).text('');
        else $cab.css('background-image', '').text(d.iniciales || '');
        $('#nombre_usuario_loggin').text(d.nombre);
    }

    /* ---------- Pestañas ---------- */
    function mostrarPestana(nombre, enfocar) {
        $p.find('[data-mp-tab]').each(function () {
            const activa = this.dataset.mpTab === nombre;
            this.classList.toggle('activa', activa);
            this.setAttribute('aria-selected', activa ? 'true' : 'false');
            this.tabIndex = activa ? 0 : -1;
            if (activa && enfocar) this.focus();
        });
        $p.find('.mp-panel').each(function () { this.hidden = this.id !== 'mp-p-' + nombre; });
    }

    $p.on('click', '[data-mp-tab]', function () { mostrarPestana(this.dataset.mpTab); });
    $p.on('keydown', '[role=tab]', function (e) {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        const tabs = $p.find('[role=tab]').toArray();
        const i = tabs.indexOf(this) + (e.key === 'ArrowRight' ? 1 : -1);
        mostrarPestana(tabs[(i + tabs.length) % tabs.length].dataset.mpTab, true);
    });

    /* ---------- Editar datos ---------- */
    function verDatos() {
        $('#mp-form').prop('hidden', true);
        $('#mp-ver').prop('hidden', false);
        limpiarErrores($('#mp-form'));
    }

    $('#mp-editar').on('click', () => {
        if (!datos) return;
        const $f = $('#mp-form');
        ['firstname', 'lastname', 'telefono', 'city', 'address'].forEach((k) => $f.find(`[name=${k}]`).val(datos[k] || ''));
        $('#mp-ver').prop('hidden', true);
        $f.prop('hidden', false);
        $f.find('[name=firstname]').trigger('focus');
    });

    $('#mp-cancelar').on('click', verDatos);

    $('#mp-form').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this);
        const cuerpo = {};
        $f.serializeArray().forEach(({ name, value }) => { cuerpo[name] = value; });
        if (vacio(cuerpo.firstname)) return mostrarErrores($f, { firstname: ['Escribe tu nombre.'] });

        enviando($('#mp-guardar'), true, 'Guardando…');
        $.ajax({ url: base_url + 'mi-perfil', method: 'PUT', data: JSON.stringify(cuerpo), headers: headers, dataType: 'json' })
            .done((res) => {
                pintar(res.data);
                verDatos();
                agregarToast('exito', 'Perfil actualizado', res.message, true);
            })
            .fail((xhr) => fallo($f, xhr, 'No se pudieron guardar tus datos'))
            .always(() => enviando($('#mp-guardar'), false));
    });

    /* ---------- Foto ---------- */
    $('#mp-foto-archivo').on('change', function () {
        const archivo = this.files[0];
        this.value = '';
        if (!archivo) return;
        if (!/^image\/(png|jpe?g|webp)$/.test(archivo.type)) return agregarToast('error', 'Formato no válido', 'La foto debe ser JPG, PNG o WEBP.', true);
        if (archivo.size > 2 * 1024 * 1024) return agregarToast('error', 'Foto muy pesada', 'La foto no puede pasar de 2 MB.', true);

        const previa = URL.createObjectURL(archivo);
        $('#mp-avatar').css('background-image', `url("${previa}")`).addClass('con-foto subiendo');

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
                pintar(res.data);
                agregarToast('exito', 'Foto actualizada', 'Ya se ve en tu perfil y en el encabezado.', true);
            })
            .catch((res) => {
                if (datos) pintarAvatar(datos);
                const m = res && res.message;
                agregarToast('error', 'No se pudo subir la foto', typeof m === 'object' && m ? Object.values(m).flat()[0] : (m || 'Inténtalo de nuevo.'), true);
            })
            .finally(() => { $('#mp-avatar').removeClass('subiendo'); URL.revokeObjectURL(previa); });
    });

    $('#mp-quitar-foto').on('click', function () {
        const $b = $(this).prop('disabled', true);
        $.ajax({ url: base_url + 'mi-perfil/avatar', method: 'DELETE', headers: headers, dataType: 'json' })
            .done((res) => { pintar(res.data); agregarToast('exito', 'Foto quitada', 'Volvimos a tus iniciales.', true); })
            .fail(() => agregarToast('error', 'No se pudo quitar la foto', 'Inténtalo de nuevo.', true))
            .always(() => $b.prop('disabled', false));
    });

    /* ---------- Contraseña ---------- */
    $p.on('click', '.mp-ojo button', function () {
        const input = this.previousElementSibling;
        const ver = input.type === 'password';
        input.type = ver ? 'text' : 'password';
        this.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
        $(this).find('i').toggleClass('fa-eye', !ver).toggleClass('fa-eye-slash', ver);
    });

    $('#mp-clave [name=nueva]').on('input', function () {
        const v = this.value;
        let puntos = 0;
        if (v.length >= 8) puntos++;
        if (v.length >= 12) puntos++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) puntos++;
        if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) puntos++;
        if (v.length < 8) puntos = Math.min(puntos, 1);
        const textos = ['', 'Débil', 'Aceptable', 'Buena', 'Muy buena'];
        $('#mp-fuerza').attr('data-nivel', v ? puntos : '').find('small').text(v ? (v.length < 8 ? 'Mínimo 8 caracteres' : textos[puntos]) : '');
    });

    $('#mp-clave').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this);
        const cuerpo = {};
        $f.serializeArray().forEach(({ name, value }) => { cuerpo[name] = value; });
        limpiarErrores($f);

        const errores = {};
        if (!cuerpo.actual) errores.actual = ['Escribe tu contraseña actual.'];
        if ((cuerpo.nueva || '').length < 8) errores.nueva = ['La nueva contraseña debe tener al menos 8 caracteres.'];
        else if (cuerpo.nueva !== cuerpo.nueva_confirmation) errores.nueva_confirmation = ['La confirmación no coincide.'];
        if (Object.keys(errores).length) return mostrarErrores($f, errores);

        enviando($('#mp-clave-guardar'), true, 'Cambiando…');
        $.ajax({ url: base_url + 'mi-perfil/clave', method: 'PUT', data: JSON.stringify(cuerpo), headers: headers, dataType: 'json' })
            .done((res) => {
                this.reset();
                $('#mp-fuerza').attr('data-nivel', '').find('small').text('');
                agregarToast('exito', 'Contraseña cambiada', res.message, true, 5000);
                cargar();
            })
            .fail((xhr) => fallo($f, xhr, 'No se pudo cambiar la contraseña'))
            .always(() => enviando($('#mp-clave-guardar'), false));
    });

    /* ---------- Ayudas de formulario ---------- */
    function enviando($b, si, texto) {
        if (si) $b.data('texto', $b.html()).prop('disabled', true).html(`<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> ${texto}`);
        else $b.prop('disabled', false).html($b.data('texto'));
    }

    function limpiarErrores($f) {
        $f.find('.mp-campo').removeClass('error').find('.mp-error').remove();
        $f.find('[aria-invalid]').removeAttr('aria-invalid');
    }

    function mostrarErrores($f, errores) {
        limpiarErrores($f);
        let primero = null;
        Object.entries(errores).forEach(([campo, lista]) => {
            const $input = $f.find(`[name=${campo}]`);
            if (!$input.length) return;
            $input.attr('aria-invalid', 'true');
            $input.closest('.mp-campo').addClass('error').append($('<small class="mp-error">').text([].concat(lista)[0]));
            primero = primero || $input[0];
        });
        if (primero) primero.focus();
    }

    function fallo($f, xhr, titulo) {
        const m = xhr.responseJSON && xhr.responseJSON.message;
        if (xhr.status === 422 && m && typeof m === 'object') return mostrarErrores($f, m);
        if (xhr.status === 429) return agregarToast('error', titulo, 'Demasiados intentos. Espera un minuto.', true);
        agregarToast('error', titulo, typeof m === 'string' ? m : 'Inténtalo de nuevo.', true);
    }
})();

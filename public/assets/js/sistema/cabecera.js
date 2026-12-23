/* ============================================================
   ENCABEZADO: selector de empresa
   Clic en el nombre de la empresa: lista las empresas del usuario (los dioses, todas),
   permite buscar, entrar a otra o ir a crear una nueva.
   Lista: GET mis-empresas (LoginController::misEmpresas). Cambio: POST select-empresa.
   ============================================================ */
(function () {
    const $caja = $('#cab-emp');
    if (!$caja.length) return;

    const $btn = $('#cab-emp-btn');
    const $panel = $('#cab-emp-panel');
    const $q = $('#cab-emp-q');
    const $lista = $('#cab-emp-lista');
    const $mas = $('#cab-emp-mas');
    const $total = $('#cab-emp-total');
    const $agregar = $('#cab-emp-agregar');

    const actual = Number($caja.data('actual'));
    const esDios = Number($caja.data('dios')) === 1;
    const POR_PAGINA = 20;
    // estado: [texto, clase]; las inactivas no dejan entrar (salvo a los dioses)
    const ESTADOS = { 0: ['Inactiva', 'gris'], 1: ['Activa', 'ok'], 2: ['Periodo de gracia', 'ojo'], 3: ['Morosa', 'mal'], 5: ['Pago pendiente', 'ojo'] };
    const BLOQUEADAS = [0];

    let cargada = false;
    let peticion = null;
    let espera = null;
    let entrando = false;

    // Agregar empresa: solo si tiene el menú Empresas (instalador), que es donde está el formulario
    const VISTA = 'instalacionempresa';
    $agregar.prop('hidden', !$('#sidenav_' + VISTA).length);

    function abrir() {
        $panel.prop('hidden', false);
        $btn.attr('aria-expanded', 'true');
        if (!cargada) buscar('');
        setTimeout(() => $q.trigger('focus'), 0);
    }

    function cerrar(devolverFoco) {
        if ($panel.prop('hidden')) return;
        $panel.prop('hidden', true);
        $btn.attr('aria-expanded', 'false');
        if (devolverFoco) $btn.trigger('focus');
    }

    $btn.on('click', () => ($panel.prop('hidden') ? abrir() : cerrar()));

    $(document).on('mousedown', (e) => {
        if (!$caja[0].contains(e.target)) cerrar();
    });
    $caja.on('keydown', (e) => {
        if (e.key === 'Escape') { e.stopPropagation(); cerrar(true); }
    });

    $q.on('input', function () {
        clearTimeout(espera);
        const texto = this.value.trim();
        espera = setTimeout(() => buscar(texto), 250);
    });

    // Flechas: del buscador a la lista y dentro de ella
    $panel.on('keydown', (e) => {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        const items = $lista.find('.cab-emp-item:not(:disabled)').toArray();
        if (!items.length) return;
        e.preventDefault();
        const i = items.indexOf(document.activeElement);
        const sig = e.key === 'ArrowDown' ? (i + 1) % items.length : (i <= 0 ? items.length - 1 : i - 1);
        items[sig].focus();
    });

    function buscar(texto) {
        if (peticion) peticion.abort();
        $lista.html('<li class="cab-emp-nota"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Buscando…</li>');
        $mas.prop('hidden', true);

        peticion = $.ajax({
            url: base_url + 'mis-empresas',
            data: { start: 0, length: POR_PAGINA, search: texto },
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            cargada = true;
            pintar(res.data || [], Number(res.coinciden) || 0, texto);
        }).fail((xhr, estado) => {
            if (estado === 'abort') return;
            $lista.html('<li class="cab-emp-nota">No se pudieron cargar las empresas. <button type="button" class="cab-emp-reintentar">Reintentar</button></li>');
        }).always(() => { peticion = null; });
    }

    $lista.on('click', '.cab-emp-reintentar', () => buscar($q.val().trim()));

    function iniciales(nombre) {
        const partes = String(nombre || '?').replace(/[^\p{L}\p{N} ]/gu, ' ').trim().split(/\s+/);
        return ((partes[0] || '?')[0] + (partes[1] ? partes[1][0] : '')).toUpperCase();
    }

    /* Logo de la empresa actual como avatar del selector; sin logo, sus iniciales */
    (function pintarAvatarEmpresa() {
        const $av = $('#cab-emp-avatar');
        $('#cab-emp-iniciales').text(iniciales(localStorage.getItem('empresa_nombre')));
        const logo = localStorage.getItem('empresa_logo');
        if (!logo || logo === 'null') return;
        const url = /^https?:\/\//i.test(logo) ? logo : bucketUrl + logo;
        $('<img alt="">')
            .on('load', () => $av.addClass('con-logo'))
            .on('error', function () { $(this).remove(); })
            .attr('src', url)
            .appendTo($av);
    })();

    function pintar(empresas, total, texto) {
        $lista.empty();
        if (!texto) $total.text(total === 1 ? '1 empresa' : `${total} empresas`);

        if (!empresas.length) {
            $lista.append($('<li class="cab-emp-nota">').text(texto ? `Ninguna empresa coincide con "${texto}".` : 'No tienes empresas.'));
            return;
        }


        empresas.forEach((e) => {
            const nombre = e.razon_social || e.nombre || `Empresa ${e.id}`;
            const [estado, tono] = ESTADOS[e.estado] || ['', 'gris'];
            const esActual = Number(e.id) === actual;
            const bloqueada = !esDios && BLOQUEADAS.includes(Number(e.estado));

            const $item = $('<button type="button" class="cab-emp-item">')
                .attr('data-id', e.id)
                .toggleClass('actual', esActual)
                .prop('disabled', esActual || bloqueada)
                .attr('title', bloqueada ? `${nombre}: ${estado.toLowerCase()}, no se puede entrar` : nombre);

            const $logo = $('<span class="cab-emp-logo">').text(iniciales(nombre));
            if (e.logo && e.logo !== 'null') {
                $('<img alt="">').attr('src', bucketUrl + e.logo).on('error', function () { $(this).remove(); }).appendTo($logo);
            }

            const nit = e.nit ? `NIT ${e.nit}${e.dv !== null && e.dv !== undefined && e.dv !== '' ? '-' + e.dv : ''}` : '';
            const $texto = $('<span class="cab-emp-texto">')
                .append($('<b>').text(nombre))
                .append($('<small>').text(nit));

            const $fin = esActual
                ? $('<span class="cab-emp-actual"><i class="fas fa-check" aria-hidden="true"></i> Actual</span>')
                : (Number(e.estado) !== 1 && estado ? $('<span class="cab-emp-estado">').addClass(tono).text(estado) : $());

            $item.append($logo, $texto, $fin);
            $lista.append($('<li>').append($item));
        });

        if (total > empresas.length) {
            $mas.text(`Se muestran ${empresas.length} de ${total}. Busca para encontrar las demás.`).prop('hidden', false);
        }
    }

    $lista.on('click', '.cab-emp-item', function () {
        if (entrando) return;
        entrando = true;
        const $item = $(this);
        $lista.find('.cab-emp-item').prop('disabled', true);
        $item.addClass('entrando').find('.cab-emp-estado, .cab-emp-actual').remove();
        $item.append('<span class="cab-emp-cargando"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Entrando…</span>');

        $.ajax({
            url: base_url + 'select-empresa',
            method: 'POST',
            data: JSON.stringify({ id_empresa: $item.data('id') }),
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            if (!res.success) return falla(res.message);
            // Lo mismo que Entrar en la pantalla Empresas (instalacionempresa-controller.js)
            localStorage.setItem('token_db_portafolio', res.token_db_portafolio);
            localStorage.setItem('empresa_nombre', res.empresa.razon_social);
            localStorage.setItem('notificacion_code', res.notificacion_code);
            localStorage.setItem('notificacion_code_general', res.notificacion_code_general);
            localStorage.setItem('fondo_sistema', res.fondo_sistema);
            localStorage.setItem('empresa_logo', res.empresa.logo);
            location.reload();
        }).fail((xhr) => falla(xhr.responseJSON ? xhr.responseJSON.message : ''));

        function falla(mensaje) {
            entrando = false;
            agregarToast('error', 'No se pudo entrar a la empresa', typeof mensaje === 'string' && mensaje ? mensaje : arreglarMensajeError(mensaje || 'Inténtalo de nuevo.'));
            buscar($q.val().trim());
        }
    });

    // Agregar: abre Empresas y su formulario de creación cuando la vista termina de cargar
    $agregar.on('click', () => {
        cerrar();
        // Sin openNewItem: ese alterna el menú lateral y lo dejaría abierto
        const $menu = $('#sidenav_' + VISTA);
        if (!$('#containner-' + VISTA).length) generateView(VISTA, $menu.data('nombre'), $menu.data('icon'));
        seleccionarView(VISTA, $menu.data('nombre'));
        let intentos = 0;
        const reloj = setInterval(() => {
            const $crear = $('#generateNuevaEmpresa:visible');
            if ($crear.length) { clearInterval(reloj); $crear.trigger('click'); }
            else if (++intentos > 40) clearInterval(reloj);
        }, 200);
    });
})();

/* ============================================================
   PORTAFOLIO ERP desde el menú del avatar (misma cuenta: login-portafolioerp)
   La pestaña se abre ya, con el clic: abierta después de la respuesta, el navegador la bloquea.
   ============================================================ */
$(document).on('click', '[data-entrar-erp]', function (e) {
    e.preventDefault();
    const $enlace = $(this);
    if ($enlace.hasClass('cargando')) return;

    const ventana = window.open('', '_blank');
    if (ventana) ventana.document.write('<title>Entrando a Portafolio ERP…</title><p style="font-family:system-ui,sans-serif;padding:32px;color:#5d6b82">Entrando a Portafolio ERP…</p>');
    $enlace.addClass('cargando').find('.cab-opcion-fin').attr('class', 'fas fa-spinner fa-spin cab-opcion-fin');

    $.ajax({ url: base_url + 'login-portafolioerp', method: 'POST', headers: headers, dataType: 'json' })
        .done((res) => {
            const url = base_web_erp + res.data;
            if (ventana) ventana.location.replace(url); else window.open(url, '_blank', 'noopener');
        })
        .fail((xhr) => {
            if (ventana) ventana.close();
            const m = xhr.responseJSON && xhr.responseJSON.message;
            agregarToast('error', 'No se pudo entrar a Portafolio ERP', typeof m === 'string' ? m : 'Inténtalo de nuevo.', true, 6000);
        })
        .always(() => $enlace.removeClass('cargando').find('.cab-opcion-fin').attr('class', 'fas fa-arrow-up-right-from-square cab-opcion-fin'));
});

/* Pestañas abiertas: se abren también con Enter o espacio (son botones para el teclado) */
$(document).on('keydown', '#footer-navigation .seleccionar-view', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && e.target === this) { e.preventDefault(); this.click(); }
});


/* ============================================================
   MENÚ LATERAL: buscador
   Filtra los menús del módulo activo mientras se escribe y abre las secciones con resultados.
   Lo que coincide en otros módulos sale abajo como sugerido: al elegirlo se cambia de módulo y se abre.
   Enter abre el primero, Esc limpia, flecha abajo baja a los resultados. (Ctrl+K es del buscador del Inicio.)
   ============================================================ */
(function () {
    const $q = $('#sn-buscar');
    const $lista = $('#sidenav-collapse-main');
    if (!$q.length || !$lista.length) return;

    const $nada = $('#sn-sin-resultados');
    const $sug = $('<div class="sn-sugeridos" id="sn-sugeridos" hidden><p class="sn-titulo">Sugeridos en otros módulos</p><div class="sn-sug-lista"></div></div>').insertAfter($lista);
    const MODULOS = { 1: ['contabilidad', 'Contabilidad'], 2: ['facturacion', 'Facturación'], 3: ['nomina', 'Nómina'] };
    // ¿El menú es de otro módulo? (esos los oculta el CSS por data-tipo)
    const tipoDe = (li) => (li.className.match(/tipo_menu_(\d+)/) || [])[1];
    const deOtroModulo = (li) => {
        const actual = $lista.attr('data-tipo');
        const tipo = tipoDe(li);
        return !!(actual && MODULOS[actual] && MODULOS[tipo] && tipo !== actual);
    };
    const escapar = (t) => $('<i>').text(t ?? '').html();
    const normalizar = (t) => String(t || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    let abiertasAntes = null; // secciones abiertas antes de buscar, para dejarlas como estaban

    function abrir($padre, abierta) {
        const $boton = $padre.children('.nav-padre');
        $padre.children('.collapse').toggleClass('show', abierta);
        $boton.toggleClass('collapsed', !abierta).attr('aria-expanded', abierta ? 'true' : 'false');
    }

    function filtrar() {
        const texto = normalizar($q.val());
        const $padres = $lista.children('li.nav-item');

        if (!texto) {
            $lista.removeClass('buscando').find('.sn-oculto').removeClass('sn-oculto');
            $lista.find('.sn-coincide').removeClass('sn-coincide');
            $nada.prop('hidden', true);
            $sug.prop('hidden', true).find('.sn-sug-lista').empty();
            if (abiertasAntes) {
                $padres.each(function () { abrir($(this), abiertasAntes.includes(this)); });
                abiertasAntes = null;
            }
            return;
        }

        if (!abiertasAntes) abiertasAntes = $padres.filter(function () { return $(this).children('.collapse').hasClass('show'); }).toArray();
        $lista.addClass('buscando').find('.sn-oculto, .sn-coincide').removeClass('sn-oculto sn-coincide');

        let total = 0;
        $padres.each(function () {
            const $padre = $(this);
            const grupo = normalizar($padre.find('.nav-padre .nav-link-text').text());
            let hay = 0;
            $padre.find('.sn-hijos > li').each(function () {
                // Los de otro módulo los oculta el CSS (data-tipo): van a sugeridos
                if (deOtroModulo(this)) return;
                const nombre = normalizar($(this).text());
                const coincide = nombre.includes(texto) || grupo.includes(texto);
                this.classList.toggle('sn-oculto', !coincide);
                this.classList.toggle('sn-coincide', coincide);
                if (coincide) hay++;
            });
            $padre.toggleClass('sn-oculto', hay === 0);
            abrir($padre, hay > 0);
            total += hay;
        });

        // Sugeridos: lo que coincide en los otros módulos (sin repetir lo que ya se ve)
        const vistos = new Set($lista.find('.sn-hijos > li.sn-coincide .button-side-nav').map((i, a) => a.dataset.view).get());
        const sugeridos = [];
        $padres.each(function () {
            const grupoTxt = $(this).find('.nav-padre .nav-link-text').text().trim();
            const grupo = normalizar(grupoTxt);
            $(this).find('.sn-hijos > li').each(function () {
                if (!deOtroModulo(this)) return;
                const a = this.querySelector('.button-side-nav');
                if (!a || vistos.has(a.dataset.view)) return;
                if (!normalizar(a.textContent).includes(texto) && !grupo.includes(texto)) return;
                vistos.add(a.dataset.view);
                sugeridos.push({ a, tipo: tipoDe(this), grupo: grupoTxt });
            });
        });
        $sug.prop('hidden', !sugeridos.length).find('.sn-sug-lista').html(sugeridos.slice(0, 8).map((x) => `
            <button type="button" class="sn-sugerido" data-view="${escapar(x.a.dataset.view)}" data-tipo="${x.tipo}">
                <i class="${escapar(x.a.dataset.icon || 'fas fa-circle')}" aria-hidden="true"></i>
                <span class="sn-sug-texto"><b>${escapar(x.a.dataset.nombre || x.a.textContent.trim())}</b><small>${escapar(MODULOS[x.tipo][1])} · ${escapar(x.grupo)}</small></span>
                <span class="sn-sug-ir" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
            </button>`).join(''));

        $nada.prop('hidden', total > 0).find('span').text($q.val().trim());
        $nada.toggleClass('con-sugeridos', !total && sugeridos.length > 0);
    }

    // Elegir un sugerido: se pasa a su módulo y se abre (openNewItem cierra el menú)
    $sug.on('click', '.sn-sugerido', function () {
        const mod = MODULOS[this.dataset.tipo];
        const a = $lista.find(`.button-side-nav[data-view="${CSS.escape(this.dataset.view)}"]`).filter((i, el) => tipoDe(el.closest('li')) === this.dataset.tipo).get(0);
        if (mod && typeof selectMenu === 'function') selectMenu(mod[0]);
        $q.val('');
        filtrar();
        if (a) a.click();
    });

    $q.on('input', filtrar);
    $q.on('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); $q.val(''); filtrar(); $q.trigger('blur'); }
        if (e.key === 'Enter') {
            e.preventDefault();
            const primero = $lista.find('.sn-hijos > li.sn-coincide .button-side-nav').get(0);
            if (primero) { primero.click(); $q.val(''); filtrar(); }
            else $sug.find('.sn-sugerido').first().trigger('click');
        }
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            $('#sidenav-collapse-main .sn-hijos > li:not(.sn-oculto) .button-side-nav, #sn-sugeridos .sn-sugerido').filter(':visible').first().trigger('focus');
        }
    });

    // Al cambiar de módulo, la búsqueda se vuelve a aplicar sobre los menús del nuevo
    $('#sn-modulos').on('click', '.sn-modulo', () => setTimeout(() => { if ($q.val()) filtrar(); }, 0));

    // Los menús se pueden recorrer con las flechas
    $('#sidenav-main').on('keydown', '.button-side-nav, .sn-sugerido', function (e) {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        e.preventDefault();
        const visibles = $('#sidenav-collapse-main .button-side-nav, #sn-sugeridos .sn-sugerido').filter(':visible').toArray();
        const i = visibles.indexOf(this);
        if (e.key === 'ArrowUp' && i <= 0) return $q.trigger('focus');
        const sig = visibles[i + (e.key === 'ArrowDown' ? 1 : -1)];
        if (sig) sig.focus();
    });
    $lista.find('.button-side-nav').attr('tabindex', '0').attr('role', 'link');
    $lista.on('keydown', '.button-side-nav', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); this.click(); }
    });
})();

/* ============================================================
   MENÚ: barrita en el borde izquierdo
   Al acercar el mouse al borde aparece una pestaña a la altura del mouse; un clic abre el menú.
   No ocupa espacio y no existe en pantallas táctiles (ahí se usa el botón del encabezado).
   ============================================================ */
(function () {
    if (!document.getElementById('sidenav-main') || window.matchMedia('(hover: none)').matches) return;
    const borde = document.createElement('button');
    borde.type = 'button';
    borde.className = 'sn-borde';
    borde.tabIndex = -1; // con teclado se abre desde el encabezado
    borde.setAttribute('aria-label', 'Abrir el menú');
    borde.innerHTML = '<span class="sn-borde-pestana"><i class="fas fa-chevron-right" aria-hidden="true"></i><b>Menú</b></span>';
    document.body.appendChild(borde);

    borde.addEventListener('mousemove', (e) => {
        const y = Math.min(window.innerHeight - 60, Math.max(60, e.clientY));
        borde.style.setProperty('--y', y + 'px');
    });
    borde.addEventListener('click', () => {
        if (!document.body.classList.contains('g-sidenav-pinned') && typeof toggleSidenavMaximo === 'function') toggleSidenavMaximo();
    });
})();

/* Menú lateral: la tarjeta de la empresa abre el selector de empresa del encabezado */
function snCambiarEmpresa() {
    if (typeof closeMenu === 'function') closeMenu();
    setTimeout(() => {
        const btn = document.getElementById('cab-emp-btn');
        if (btn && btn.getAttribute('aria-expanded') !== 'true') btn.click();
    }, 220);
}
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

// ============================================================
// TAB MANAGER — Sistema de pestañas. Copiado de Portafolio ERP
// Requiere que el archivo principal defina:
//   modulos, modulosCargados, modulosCargando, includeJs,
//   base_web, version_app, $ (jQuery)
// ============================================================

var TAB_CONFIG = {
    LIBERAR_HTML_AL_CERRAR: false,
    PRECARGAR_VISTAS: [],
    PRECARGA_DELAY_MS: 3000,
    ADELANTO_MS: 120,          // cuánto hay que detenerse en un menú para empezar a traerlo
    ADELANTO_VIGENCIA_MS: 20000,
};

window.__viewCacheHTML = {};   // { id: htmlString }
window.__viewInited    = {};   // { id: true }  → init ya ejecutado

// ============================================================
// PEDIR VISTA (y adelantarla al pasar el mouse por el menú)
// ============================================================
var vistasPedidas = {};        // { id: { promesa, hora } }

/** El HTML de una vista. Lo adelantado se usa una sola vez y solo si es reciente: trae datos del momento. */
function pedirVista(id, adelanto) {
    var p = vistasPedidas[id];
    if (p && Date.now() - p.hora < TAB_CONFIG.ADELANTO_VIGENCIA_MS) {
        if (!adelanto) delete vistasPedidas[id];
        return p.promesa;
    }
    var promesa = new Promise(function (resolve, reject) {
        $.ajax({ url: '/' + id, method: 'GET', dataType: 'html' }).done(resolve).fail(function (xhr) {
            delete vistasPedidas[id];
            var error = new Error('HTML ' + id + ' falló: ' + xhr.status);
            error.sesion = xhr.status === 401;
            reject(error);
        });
    });
    if (adelanto) {
        promesa.catch(function () {}); // si falla, se vuelve a pedir al abrirla
        vistasPedidas[id] = { promesa: promesa, hora: Date.now() };
    }
    return promesa;
}

function adelantarVista(id) {
    if (!modulos[id] || $('#containner-' + id).length) return;
    pedirVista(id, true);
    precargarJs(id);
}

/** Descarga el controller sin ejecutarlo: se ejecuta cuando el HTML de la vista ya está en la página. */
function precargarJs(id) {
    if (modulosCargados.has(id) || modulosCargando.has(id) || document.getElementById('precarga_' + id)) return;
    var link = document.createElement('link');
    link.id = 'precarga_' + id;
    link.rel = 'preload';
    link.as = 'script';
    link.href = urlController(id);
    document.head.appendChild(link);
}

// ============================================================
// ABRIR VISTA
// ============================================================
function generateView(id, nombre, icon) {

    // ¿Ya existe el contenedor y tab? Entonces solo montamos el HTML
    const yaExiste = $('#containner-' + id).length > 0;

    if (!yaExiste) {
        $('#contenerdores-views').append(
            '<main class="tab-pane main-content border-radius-lg change-view" ' +
            'style="margin-left:5px;" id="containner-' + id + '"></main>'
        );
        $('#footer-navigation').append(generateNewTabButton(id, nombre, icon));
    }

    $('.water').show();

    // Si hay cache de HTML y el contenedor sigue en el DOM, lo re-montamos
    if (yaExiste && window.__viewCacheHTML[id]) {
        $('#containner-' + id).html(window.__viewCacheHTML[id]);
        afterViewMounted(id);
        return;
    }

    // El HTML y el controller se descargan a la vez, pero el controller se ejecuta con la vista ya montada
    const contenedor = document.getElementById('containner-' + id);
    const abierta = function () { return document.getElementById('containner-' + id) === contenedor; };

    precargarJs(id);
    pedirVista(id).then(function (html) {
        window.__viewCacheHTML[id] = html;
        if (!abierta()) return; // la cerraron mientras cargaba
        $(contenedor).html(html);
        return includeJs(id).then(function () {
            if (abierta()) afterViewMounted(id);
        });
    }).catch(function (err) {
        console.error('[tab-manager] generateView:', err);
        if (!abierta()) return;
        closeView(document.getElementById('closetab_' + id)); // sin esto quedaba una pestaña en blanco que no se podía reabrir
        if (err.sesion) avisarSesionVencida();
        else agregarToast('error', 'No se pudo abrir ' + nombre, 'Revisa tu conexión e intenta de nuevo.', true);
    }).finally(function () {
        $('.water').hide();
    });
}

/** No se va solo al login: puede haber algo escrito en otra pestaña. */
function avisarSesionVencida() {
    Swal.fire({
        title: 'Tu sesión venció',
        text: 'Vuelve a ingresar para continuar.',
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Ingresar',
        cancelButtonText: 'Ahora no',
        reverseButtons: true,
    }).then(function (r) {
        if (r.isConfirmed) window.location.href = '/login';
    });
}

/**
 * Se ejecuta cada vez que el HTML de una vista se monta en el DOM.
 * Solo inicializa la PRIMERA vez; si se re-monta, avisa con xxOnReopen().
 */
function afterViewMounted(id) {
    try {
        callInitFuntion(id);
    } catch (e) {
        console.error('[tab-manager] afterViewMounted:', e);
    }
    $('.water').hide();
}

/**
 * Init con guard: primera vez → xxInit(); siguientes → xxOnReopen() si existe.
 */
function callInitFuntion(id) {
    var fnName = id + 'Init';

    if (typeof window[fnName] !== 'function') {
        console.warn('[tab-manager] No existe la función ' + fnName);
        return;
    }

    if (window.__viewInited[id]) {
        var onReopen = window[id + 'OnReopen'];
        if (typeof onReopen === 'function') {
            try { onReopen(); } catch (e) { console.error(e); }
        }
        return;
    }

    try {
        window[fnName]();
        window.__viewInited[id] = true;
    } catch (e) {
        console.error('[tab-manager] Error en ' + fnName, e);
    }
}

// ============================================================
// DESTROY
// ============================================================
function callDestroyFunction(id) {
    var $cont = $('#containner-' + id);

    $cont.find('table.dataTable').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            try {
                // Lo que venga en camino ya no tiene dónde mostrarse
                var peticion = $(this).DataTable().settings()[0].jqXHR;
                if (peticion) peticion.abort();
                $(this).DataTable().destroy(true);
            } catch (e) {}
        }
    });

    $cont.find('.select2-hidden-accessible').each(function () {
        // Primero cerrarlo: si se destruye desplegado, sus eventos de scroll y tamaño quedan vivos
        try { $(this).select2('close').select2('destroy'); } catch (e) {}
    });

    $cont.find('[data-toggle="popover"], [data-bs-toggle="popover"]').each(function () {
        try { $(this).popover('dispose'); } catch (e) {}
    });
    $cont.find('[data-toggle="tooltip"], [data-bs-toggle="tooltip"]').each(function () {
        try { $(this).tooltip('dispose'); } catch (e) {}
    });

    // El calendario se dibuja fuera de la vista: si no se quita, se acumula uno por cada apertura
    $cont.find('input').each(function () {
        var drp = $(this).data('daterangepicker');
        if (drp) try { drp.remove(); } catch (e) {}
    });

    var destroyFn = window[id + 'Destroy'];
    if (typeof destroyFn === 'function') {
        try { destroyFn(); } catch (e) { console.error(e); }
    }

    $cont.off();
    $cont.find('*').off();

    window.__viewInited[id] = false;
}

// ============================================================
// SELECCIONAR VISTA
// ============================================================
function seleccionarView(id, nombre) {
    nombre = nombre || 'Inicio';

    $(".dtfh-floatingparent").remove();
    $('.change-view').removeClass("active");
    $('.seleccionar-view').removeClass("active");
    $('.button-side-nav').removeClass("active");

    $('#containner-' + id).addClass("active");
    $('#tab-' + id).addClass("active");

    // Submenú activo
    const $submenu = $('#sidenav_' + id);
    $submenu.addClass("active");

    $("#titulo-view").text(nombre);

    // Auto-scroll al tab activo
    var $tab = $('#lista_view_' + id);
    if ($tab.length) {
        var $nav = $('#footer-navigation');
        var tabLeft = $tab.position().left;
        var tabWidth = $tab.outerWidth();
        var navScroll = $nav.scrollLeft();
        var navWidth = $nav.width();

        if (tabLeft < navScroll || (tabLeft + tabWidth) > (navScroll + navWidth)) {
            $nav.animate({
                scrollLeft: tabLeft - (navWidth / 2) + (tabWidth / 2)
            }, 200);
        }
    }
}

// ============================================================
// CERRAR VISTA
// ============================================================
function closeView(el) {
    var id = el.id.split('_')[1];
    var $tab = $('#lista_view_' + id);
    var eraActivo = $tab.find('.seleccionar-view').hasClass('active');
    var $vecina = $tab.prev();
    if ($vecina.is('#lista_view_dashboard')) $vecina = $tab.next();

    callDestroyFunction(id);

    $tab.remove();
    $('#containner-' + id).empty().remove();

    if (TAB_CONFIG.LIBERAR_HTML_AL_CERRAR) {
        delete window.__viewCacheHTML[id];
        delete window.__viewInited[id];
    }

    // Si era la activa, ir a la de al lado (o al inicio si no queda ninguna)
    if (eraActivo) {
        var nextId = $vecina.length ? $vecina.attr('id').replace('lista_view_', '') : 'dashboard';
        seleccionarView(nextId, $vecina.find('.tab-nombre').text().trim() || 'Inicio');
    }
}

// ============================================================
// MAYÚSCULAS
// ============================================================
/** Pasa a mayúsculas lo que se escribe en una vista, sin tocar las demás pestañas ni los correos. */
function mayusculasEnVista(id) {
    var campos = '.form-control:not(select, [type="email"], [type="password"], [type="number"], [type="date"], [id*="email"], [id*="correo"])';
    $(document).on('keyup', '#containner-' + id + ' ' + campos, function () {
        var mayus = this.value.toUpperCase();
        if (mayus === this.value) return;
        var cursor = this.selectionStart;
        this.value = mayus;
        if (cursor !== null) this.setSelectionRange(cursor, cursor);
    });
}

// ============================================================
// TAB BUTTON
// ============================================================
function generateNewTabButton(id, nombre, icon) {
    var safeNombre = String(nombre).replace(/'/g, "\\'");
    return `
        <li class="nav-item" id="lista_view_${id}">
            <div class="nav-link seleccionar-view" role="button" tabindex="0" title="${String(nombre).replace(/"/g, '&quot;')}"
                 onclick="seleccionarView('${id}', '${safeNombre}')"
                 id="tab-${id}">
                <i class="${icon} tab-ico" aria-hidden="true"></i>
                <span class="tab-nombre">${nombre}</span>
                <button type="button" class="close_item_navigation" id="closetab_${id}" aria-label="Cerrar ${String(nombre).replace(/"/g, '&quot;')}"
                   onclick="event.stopPropagation(); closeView(this)"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
        </li>
    `;
}

// ============================================================
// PRECARGA EN IDLE
// ============================================================
function precargarVistasFrecuentes() {
    var vistas = TAB_CONFIG.PRECARGAR_VISTAS || [];
    var i = 0;

    function siguiente() {
        if (i >= vistas.length) return;
        var id = vistas[i++];

        if (window.__viewCacheHTML[id]) {
            setTimeout(siguiente, 100);
            return;
        }

        $.get('/' + id, function (html) {
            window.__viewCacheHTML[id] = html;
        }).always(function () {
            setTimeout(siguiente, 500);
        });
    }

    setTimeout(siguiente, TAB_CONFIG.PRECARGA_DELAY_MS);
}

// ============================================================
// APERTURA DESDE MENÚ
// ============================================================
function openNewItem(id, nombre, icon, open = true) {
    if ($('#containner-' + id).length === 0) {
        generateView(id, nombre, icon);
    }
    seleccionarView(id, nombre);
    if (open) document.getElementById('sidenav-main-2').click();
}

// ============================================================
// INICIALIZACIÓN (eventos globales)
// ============================================================
$(document).ready(function () {

    // Wheel horizontal sobre la barra de tabs
    $('#footer-navigation').on('wheel', function (e) {
        var delta = e.originalEvent.deltaY;
        if (delta !== 0) {
            e.preventDefault();
            this.scrollLeft += delta;
        }
    });

    // Cerrar tab con click medio (rueda)
    $(document).on('auxclick', '.nav-link.seleccionar-view', function (e) {
        if (e.which === 2) {
            e.preventDefault();
            var id = this.id.replace('tab-', '');
            if (id === 'dashboard') return;
            var $btn = document.getElementById('closetab_' + id);
            if ($btn) closeView($btn);
        }
    });

    // Detenerse en un menú ya va trayendo su vista: al hacer clic abre casi de una
    var espera;
    $(document).on('mouseenter', '[data-view]', function () {
        var id = this.dataset.view;
        clearTimeout(espera);
        espera = setTimeout(function () { adelantarVista(id); }, TAB_CONFIG.ADELANTO_MS);
    }).on('mouseleave', '[data-view]', function () {
        clearTimeout(espera);
    });

    // Precarga de vistas frecuentes
    precargarVistasFrecuentes();
});
/* ============================================================
   AVISO DE CONEXIÓN
   Muestra una etiqueta pequeña cuando no hay internet o está lento,
   y completa el mensaje de las peticiones que se cortan.
   ============================================================ */
(function () {
    const ESPERA = 8000;          // petición que tarda más que esto: se revisa la conexión
    const LENTO = 2000;           // respuesta de un archivo mínimo que ya se considera lenta
    const REINTENTO = 4000;
    const TEXTOS = { caida: 'Sin conexión a internet', lento: 'Tu internet está lento', lista: 'Conexión recuperada' };
    const ICONOS = { caida: 'fa-link-slash', lento: 'fa-hourglass-half', lista: 'fa-check' };

    let estado = 'bien';
    let revisando = false;
    let saliendo = false;         // al cambiar de página el navegador corta las peticiones: no es un fallo
    let reloj = null;
    const tablasPendientes = new Set();

    const $aviso = $('<div id="aviso-conexion" role="status" aria-live="polite"><i aria-hidden="true"></i><span></span></div>').appendTo('body');

    function pintar(cual) {
        $aviso.toggleClass('visible', !!cual);
        if (!cual) return;
        $aviso.removeClass('caida lento lista').addClass(cual);
        $aviso.find('i').attr('class', 'fas ' + ICONOS[cual]);
        $aviso.find('span').text(TEXTOS[cual]);
    }

    function cambiar(nuevo) {
        clearTimeout(reloj);
        if (nuevo !== 'bien') reloj = setTimeout(revisar, REINTENTO);
        if (nuevo === estado) return;

        const anterior = estado;
        estado = nuevo;
        if (nuevo !== 'bien') pintar(nuevo);
        if (nuevo === 'caida') return;

        if (anterior === 'caida') recuperar();
        if (nuevo === 'bien') {
            pintar(anterior === 'caida' ? 'lista' : null);
            reloj = setTimeout(() => pintar(null), 2500);
        }
    }

    /** Pide un archivo mínimo del servidor, sin pasar por la aplicación. */
    async function revisar() {
        if (revisando || saliendo) return;
        if (!navigator.onLine) return cambiar('caida');

        revisando = true;
        const inicio = performance.now();
        const corte = new AbortController();
        const limite = setTimeout(() => corte.abort(), ESPERA);
        try {
            await fetch('/robots.txt?c=' + Date.now(), { method: 'HEAD', cache: 'no-store', signal: corte.signal });
            cambiar(performance.now() - inicio > LENTO ? 'lento' : 'bien');
        } catch (e) {
            if (!saliendo) cambiar('caida');
        } finally {
            clearTimeout(limite);
            revisando = false;
        }
    }

    /** Al volver la conexión se recargan las tablas y listas que quedaron a medias. Nunca se repite un guardado. */
    function recuperar() {
        tablasPendientes.forEach(tabla => {
            if (document.contains(tabla) && $.fn.DataTable.isDataTable(tabla)) $(tabla).DataTable().ajax.reload(null, false);
        });
        tablasPendientes.clear();
        $('.select2-container--open .select2-search__field').trigger('input');
    }

    window.addEventListener('offline', () => cambiar('caida'));
    window.addEventListener('online', revisar);
    window.addEventListener('beforeunload', () => {
        saliendo = true;
        setTimeout(() => { saliendo = false; }, 3000); // una descarga también dispara beforeunload
    });

    $.ajaxPrefilter(function (opciones, originales, xhr) {
        if (opciones.crossDomain) return;

        const soloConsulta = /^(GET|HEAD)$/i.test(opciones.type);
        const sinRed = !navigator.onLine;
        // Con varias peticiones en cola, la revisión esperaría turno y parecería lenta. En local el servidor atiende de a una
        const demora = setTimeout(() => { if ($.active < 6 && !/^(localhost|127\.)/.test(location.hostname)) revisar(); }, ESPERA);

        // Se registra antes que los .fail() de cada pantalla, así todas encuentran un mensaje que mostrar
        xhr.always(() => clearTimeout(demora)).fail(function (x, tipo) {
            if (tipo === 'abort' || x.responseJSON) return;

            let mensaje = null;
            if (x.status === 0) {
                if (soloConsulta) mensaje = 'Se perdió la conexión. Inténtalo de nuevo cuando vuelva el internet.';
                else if (sinRed) mensaje = 'No se guardó: no hay conexión a internet.';
                else mensaje = 'Se perdió la conexión y no sabemos si alcanzó a guardarse. Revisa antes de intentarlo de nuevo.';
                $('.select2-results__option.loading-results').text('Sin conexión a internet');
                revisar();
            } else if (x.status >= 500) {
                mensaje = 'El sistema no respondió. Espera un momento e inténtalo de nuevo.';
            }
            if (!mensaje) return;
            x.responseJSON = { success: false, message: mensaje };
            x.message = mensaje; // algunas pantallas lo leen directo de la respuesta
        });
    });

    $(document).on('xhr.dt', function (e, ajustes, json, xhr) {
        if (json) return tablasPendientes.delete(ajustes.nTable);
        if (xhr && xhr.status === 0 && xhr.statusText !== 'abort') tablasPendientes.add(ajustes.nTable);
    });

    if (!navigator.onLine) cambiar('caida');
})();

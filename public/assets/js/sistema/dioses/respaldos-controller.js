/* ============================================================
   Dioses > Respaldos: cómo van los respaldos de cada base.
   Los datos vienen de api/respaldos (RespaldosController).
   Fuera de este archivo solo se usan respaldosInit, respaldosOnReopen y respaldosDestroy.
   ============================================================ */
(function () {
    // Ayudas del diseño .pv (en PortafolioERP vienen de panel.js)
    window.pvTexto = window.pvTexto || function (valor) {
        return $('<i>').text(valor == null ? '' : valor).html().replace(/"/g, '&quot;');
    };
    window.pvVacio = window.pvVacio || function (icono, titulo, texto) {
        return `<div class="pv-vacio"><i class="fas ${icono}"></i><strong>${titulo}</strong>${texto}</div>`;
    };

    const ESTADOS = {
        ok: ['ok', 'fa-check', 'Al día'],
        falla: ['mal', 'fa-circle-xmark', 'Falló'],
        vacio: ['mal', 'fa-file-circle-exclamation', 'Vacío'],
        nunca: ['mal', 'fa-ban', 'Sin respaldo'],
        viejo: ['ojo', 'fa-clock', 'Atrasado'],
        bajo: ['ojo', 'fa-arrow-trend-down', 'Bajó de tamaño'],
        sin_verificar: ['ojo', 'fa-circle-question', 'Sin verificar'],
        sin_base: ['ojo', 'fa-database', 'Sin base'],
        inactiva: ['gris', 'fa-moon', 'Inactiva'],
    };
    const CORRIDAS = {
        ok: ['ok', 'fa-check', 'Completa'],
        con_fallas: ['mal', 'fa-triangle-exclamation', 'Con fallas'],
        en_curso: ['azul', 'fa-spinner fa-spin', 'En curso'],
        colgada: ['mal', 'fa-circle-xmark', 'Se detuvo'],
    };

    let datos = null;
    let filtro = 'activas';
    let abierta = null;
    let temporizador = null;
    let pidiendo = null;

    const $rs = (s) => $('#respaldosDioses').find(s);
    const t = (v) => window.pvTexto(v);

    function tamano(bytes) {
        if (bytes == null) return '—';
        if (bytes < 1024) return bytes + ' B';
        const u = ['KB', 'MB', 'GB', 'TB'];
        let v = bytes / 1024, i = 0;
        while (v >= 1024 && i < u.length - 1) { v /= 1024; i++; }
        return v.toLocaleString('es-CO', { maximumFractionDigits: v < 10 ? 1 : 0 }) + ' ' + u[i];
    }

    function fecha(iso, conHora = true) {
        if (!iso) return '—';
        const f = new Date(iso);
        const opciones = conHora
            ? { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }
            : { day: 'numeric', month: 'short' };
        return f.toLocaleString('es-CO', opciones);
    }

    function hace(iso) {
        if (!iso) return '';
        const min = Math.round((Date.now() - new Date(iso).getTime()) / 60000);
        if (min < 1) return 'hace un momento';
        if (min < 60) return `hace ${min} min`;
        const h = Math.round(min / 60);
        if (h < 48) return `hace ${h} h`;
        return `hace ${Math.round(h / 24)} días`;
    }

    function duracion(min) {
        if (min < 1) return 'menos de 1 min';
        if (min < 60) return min + ' min';
        return Math.floor(min / 60) + ' h ' + (min % 60) + ' min';
    }

    function sello([clase, icono, texto]) {
        return `<span class="pv-sello ${clase}"><i class="fas ${icono}"></i>${t(texto)}</span>`;
    }

    function esProblema(b) {
        return b.activa && b.estado !== 'ok';
    }

    function cargar() {
        if (pidiendo) pidiendo.abort();
        pidiendo = $.ajax({
            url: base_url + 'respaldos',
            method: 'GET',
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            datos = res.data;
            pintar();
            programarRecarga();
        }).fail((xhr) => {
            if (xhr.statusText === 'abort') return;
            $rs('#rsBases').html(`<tr><td colspan="6">${window.pvVacio('fa-circle-exclamation', 'No se pudieron cargar los respaldos', (xhr.responseJSON && xhr.responseJSON.message) || 'Intenta de nuevo en un momento.')}</td></tr>`);
        }).always(() => { pidiendo = null; });
    }

    // Mientras corre un respaldo, la página se pone al día sola
    function programarRecarga() {
        clearTimeout(temporizador);
        if (datos && datos.resumen.en_curso) temporizador = setTimeout(cargar, 10000);
    }

    function pintar() {
        pintarCifras();
        pintarAvisos();
        pintarFiltros();
        pintarBases();
        pintarEjecuciones();
    }

    function pintarCifras() {
        const r = datos.resumen;
        const u = r.ultima;

        if (r.en_curso) {
            const p = r.en_curso.total ? Math.round(r.en_curso.hechos / r.en_curso.total * 100) : 0;
            $rs('#rsUltima').html(`${r.en_curso.hechos} de ${r.en_curso.total} ${sello(CORRIDAS.en_curso)}`);
            $rs('#rsUltimaNota').html(`Empezó ${t(hace(r.en_curso.inicio))}<div class="rs-progreso"><span style="width:${p}%"></span></div>`);
        } else if (u) {
            $rs('#rsUltima').html(`${t(fecha(u.inicio))} ${sello(CORRIDAS[u.estado] || CORRIDAS.ok)}`);
            $rs('#rsUltimaNota').text(`${hace(u.inicio)} · ${duracion(u.minutos)}`);
        } else {
            $rs('#rsUltima').html(sello(['mal', 'fa-circle-exclamation', 'No ha corrido']));
            $rs('#rsUltimaNota').text('');
        }

        $rs('#rsAlDia').text(`${r.al_dia} de ${r.bases}`);
        $rs('#rsAlDiaNota').text(r.bases ? Math.round(r.al_dia / r.bases * 100) + '% de las bases activas' : '');
        $rs('#rsProblemas').text(r.problemas).css('color', r.problemas ? 'var(--pv-mal)' : 'var(--pv-ok)');
        $rs('#rsEspacio').text(tamano(r.bytes_guardados));
        $rs('#rsEspacioNota').text(`${r.archivos} copias · la última de todas: ${tamano(r.bytes_ultimos)}`);
    }

    function pintarAvisos() {
        const html = datos.avisos.map((a) => {
            const contenido = `<i class="fas ${a.icono}"></i><span>${t(a.texto)}</span>`;
            return a.filtro
                ? `<button type="button" class="${a.tipo}" data-filtro-aviso="${t(a.filtro)}">${contenido}<i class="fas fa-chevron-right"></i></button>`
                : `<div class="${a.tipo}">${contenido}</div>`;
        });
        if (!datos.avisos.some((a) => a.tipo === 'mal' || a.tipo === 'ojo') && datos.resumen.ultima) {
            html.push('<div class="ok"><i class="fas fa-circle-check"></i><span>Todas las bases activas tienen un respaldo bueno de la última noche.</span></div>');
        }
        $rs('#rsAvisos').html(html.join(''));
    }

    function filtradas() {
        const q = ($rs('#rsBuscar').val() || '').trim().toLowerCase();
        return datos.bases.filter((b) => {
            if (filtro === 'activas' && !b.activa) return false;
            if (filtro === 'problemas' && !esProblema(b)) return false;
            if (filtro === 'inactiva' && b.activa) return false;
            // Un estado puntual (ok, o el de un aviso: falla, vacio...): solo las activas con ese estado
            if (ESTADOS[filtro] && filtro !== 'inactiva' && (b.estado !== filtro || !b.activa)) return false;
            return !q || (b.nombre + ' ' + b.detalle).toLowerCase().includes(q);
        });
    }

    function pintarFiltros() {
        const cuentas = {
            activas: datos.bases.filter((b) => b.activa).length,
            problemas: datos.bases.filter(esProblema).length,
            ok: datos.bases.filter((b) => b.estado === 'ok').length,
            inactiva: datos.bases.filter((b) => !b.activa).length,
        };
        $rs('#rsFiltros button').each(function () {
            const f = $(this).data('filtro');
            $(this).find('b').text(cuentas[f] ?? '');
            $(this).attr('aria-pressed', String(f === filtro || (f === 'problemas' && ESTADOS[filtro] && !['ok', 'inactiva'].includes(filtro))));
        });
    }

    function pintarBases() {
        const lista = filtradas();
        if (!lista.length) {
            $rs('#rsBases').html(`<tr><td colspan="6">${window.pvVacio('fa-circle-check', 'Nada por aquí', filtro === 'problemas' ? 'Ninguna base activa tiene problemas con sus respaldos.' : 'Ninguna base coincide con la búsqueda.')}</td></tr>`);
            return;
        }

        $rs('#rsBases').html(lista.map((b) => {
            const u = b.ultimo;
            const puedeRespaldar = b.activa && !b.sin_base;
            const filas = [`
                <tr data-id="${t(b.id)}" class="${b.activa ? '' : 'rs-inactiva'} ${abierta === String(b.id) ? 'rs-abierta' : ''}">
                    <td><span class="rs-nombre">${t(b.nombre)}</span><span class="rs-sub">${t(b.detalle)}</span></td>
                    <td>${u ? `${t(fecha(u.fecha))}<span class="rs-sub">${t(hace(u.fecha))}</span>` : '<span class="pv-gris">—</span>'}</td>
                    <td class="der">${u ? t(tamano(u.tamano)) : '—'}</td>
                    <td class="der">${b.cantidad}</td>
                    <td>${sello(ESTADOS[b.estado] || ESTADOS.ok)}${b.estado !== 'ok' && b.estado !== 'inactiva' ? `<span class="rs-sub">${t(b.motivo)}</span>` : ''}${b.error ? `<span class="rs-error">${t(b.error)}</span>` : ''}</td>
                    <td class="acc">
                        ${b.cantidad ? `<button type="button" class="pv-btn icono chico" data-accion="historial" title="Ver las copias" aria-label="Ver las copias de ${t(b.nombre)}"><i class="fas fa-${abierta === String(b.id) ? 'chevron-up' : 'clock-rotate-left'}"></i></button>` : ''}
                        ${u && u.tamano !== null ? `<button type="button" class="pv-btn icono chico" data-accion="descargar" data-respaldo="${u.id}" title="Descargar el último" aria-label="Descargar el último respaldo de ${t(b.nombre)}"><i class="fas fa-download"></i></button>` : ''}
                        ${puedeRespaldar ? `<button type="button" class="pv-btn chico" data-accion="respaldar"${datos.resumen.en_curso ? ' disabled title="Hay un respaldo corriendo"' : ''}><i class="fas fa-cloud-arrow-up"></i> Respaldar</button>` : ''}
                    </td>
                </tr>`];

            if (abierta === String(b.id)) filas.push(`<tr class="rs-abierta"><td colspan="6">${historial(b)}</td></tr>`);
            return filas.join('');
        }).join(''));
    }

    function historial(b) {
        const max = Math.max(...b.historial.map((h) => h.tamano || 0), 1);
        const copias = b.historial.slice().reverse().map((h, i, todas) => {
            const vacia = h.tamano === null || h.tamano < 2048;
            const alto = h.tamano ? Math.max(4, Math.round(h.tamano / max * 100)) : 4;
            return `
                <div class="rs-copia ${vacia ? 'mal' : ''} ${i === todas.length - 1 ? 'ultima' : ''}">
                    <div class="rs-barra"><span style="height:${alto}%"></span></div>
                    <b>${t(h.tamano === null ? '¿vacío?' : tamano(h.tamano))}</b>
                    <small>${t(fecha(h.fecha))}</small>
                    ${!vacia ? `<button type="button" data-accion="descargar" data-respaldo="${h.id}">Descargar</button>` : ''}
                </div>`;
        }).join('');
        return `<div class="rs-historial" aria-label="Copias guardadas de ${t(b.nombre)}">${copias}</div>`;
    }

    function pintarEjecuciones() {
        if (!datos.ejecuciones.length) {
            $rs('#rsEjecuciones').html(`<tr><td colspan="6">${window.pvVacio('fa-calendar-xmark', 'Todavía no hay corridas', 'La primera queda aquí esta noche, o al usar «Respaldar todo ahora».')}</td></tr>`);
            return;
        }
        $rs('#rsEjecuciones').html(datos.ejecuciones.map((e) => {
            const errores = e.fallas_detalle.map((f) => {
                const base = datos.bases.find((b) => String(b.id) === String(f.id_empresa ?? 'central'));
                return `<span class="rs-error"><b>${t(base ? base.nombre : f.db)}:</b> ${t(f.error)}</span>`;
            }).join('');
            return `
                <tr>
                    <td>${t(fecha(e.inicio))}<span class="rs-sub">${t(hace(e.inicio))}</span></td>
                    <td>${e.origen === 'manual' ? `<i class="fas fa-hand-pointer pv-gris"></i> ${t(e.pedido_por || 'Desde el panel')}` : '<i class="fas fa-moon pv-gris"></i> Programado'}</td>
                    <td class="der">${t(duracion(e.minutos))}</td>
                    <td class="der">${e.hechos} de ${e.total}</td>
                    <td class="der">${t(tamano(e.bytes))}</td>
                    <td>${sello(CORRIDAS[e.estado] || CORRIDAS.ok)}${e.fallas ? `<span class="rs-sub">${e.fallas} con fallas</span>` : ''}${errores}</td>
                </tr>`;
        }).join(''));
    }

    function respaldar(id, nombre) {
        Swal.fire({
            title: id === 'todas' ? '¿Respaldar todas las bases ahora?' : `¿Respaldar ${nombre} ahora?`,
            text: id === 'todas'
                ? 'Se hacen una por una, igual que en la noche. Puede tardar varios minutos y cargar el servidor mientras tanto.'
                : 'Se hace una copia nueva. Si ya hay 10, se borra la más vieja.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Respaldar',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
        }).then((r) => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: base_url + 'respaldos',
                method: 'POST',
                headers: headers,
                data: JSON.stringify({ id: String(id) }),
                dataType: 'json',
            }).done((res) => {
                agregarToast('exito', 'Respaldo en marcha', res.message, true);
                setTimeout(cargar, 3000);
            }).fail((xhr) => {
                agregarToast('error', 'No se pudo empezar el respaldo', (xhr.responseJSON && xhr.responseJSON.message) || 'Intenta de nuevo.', true);
            });
        });
    }

    function descargar(idRespaldo, $boton) {
        $boton.prop('disabled', true);
        $.ajax({
            url: base_url + `respaldos/${idRespaldo}/descargar`,
            method: 'GET',
            headers: headers,
            dataType: 'json',
        }).done((res) => {
            window.location.href = res.data; // enlace firmado, sirve 15 minutos
        }).fail((xhr) => {
            agregarToast('error', 'No se pudo descargar', (xhr.responseJSON && xhr.responseJSON.message) || 'Intenta de nuevo.', true);
        }).always(() => $boton.prop('disabled', false));
    }

    window.respaldosInit = function () {
        const $c = $('#respaldosDioses');

        $c.on('click', '#rsActualizar', cargar);
        $c.on('click', '#rsRespaldarTodo', () => respaldar('todas'));
        $c.on('input', '#rsBuscar', () => datos && pintarBases());

        $c.on('click', '#rsFiltros button', function () {
            filtro = $(this).data('filtro');
            pintarFiltros();
            pintarBases();
        });
        $c.on('click', '[data-filtro-aviso]', function () {
            filtro = $(this).data('filtro-aviso');
            pintarFiltros();
            pintarBases();
            $c.find('#rsBases').closest('.pv-caja')[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        $c.on('click', '[data-accion]', function (e) {
            e.stopPropagation();
            const $b = $(this);
            const id = String($b.closest('tr').data('id') ?? '');
            const base = datos.bases.find((x) => String(x.id) === id);
            switch ($b.data('accion')) {
                case 'historial':
                    abierta = abierta === id ? null : id;
                    pintarBases();
                    break;
                case 'descargar':
                    descargar($b.data('respaldo'), $b);
                    break;
                case 'respaldar':
                    respaldar(id, base ? base.nombre : '');
                    break;
            }
        });

        cargar();
    };

    window.respaldosOnReopen = cargar;

    window.respaldosDestroy = function () {
        clearTimeout(temporizador);
        if (pidiendo) pidiendo.abort();
        datos = null;
        abierta = null;
        filtro = 'activas';
    };
})();

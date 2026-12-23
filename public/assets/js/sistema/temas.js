/* ============================================================
   TEMA DE TEMPORADA
   body[data-tema]: auto | navidad | ninguno (lo escogen los dioses en la tuerca del encabezado).
   auto = Navidad del 7 de diciembre (Día de las Velitas) al 6 de enero (Reyes),
   la misma regla de AjusteSistema::temaActivo. Guardar: POST /home/tema (HomeController::tema).
   ============================================================ */
(function () {
    const body = document.body;
    const guirnalda = document.getElementById('tn-guirnalda');
    const saludo = document.getElementById('tn-saludo');

    // Alumbrado: amarillo, azul y rojo, siempre en ese orden
    const COLORES = ['var(--tn-amarillo)', 'var(--tn-azul)', 'var(--tn-rojo)'];
    const TRAMO = 54;     // distancia entre bombillos
    const CAIDA = 7;      // cuánto cuelga el cable en cada tramo

    function enTemporada(hoy) {
        const mes = hoy.getMonth() + 1, dia = hoy.getDate();
        return (mes === 12 && dia >= 7) || (mes === 1 && dia <= 6);
    }

    function activo(tema, hoy) {
        if (tema === 'navidad') return true;
        if (tema === 'ninguno') return false;
        return enTemporada(hoy);
    }

    // Saludo corto según el día
    function textoSaludo(hoy) {
        const mes = hoy.getMonth() + 1, dia = hoy.getDate(), anio = hoy.getFullYear();
        if (mes === 1) return dia === 6 ? 'Feliz Día de Reyes' : 'Feliz ' + anio;
        if (mes === 12) {
            if (dia === 7 || dia === 8) return 'Feliz Día de las Velitas';
            if (dia === 24) return 'Feliz Nochebuena';
            if (dia === 31) return 'Feliz Año Nuevo';
        }
        return 'Feliz Navidad';
    }

    // Un solo SVG: el cable cuelga parejo entre ganchos y en lo más bajo de cada tramo va un bombillo
    function armarGuirnalda() {
        if (!guirnalda) return;
        const ancho = guirnalda.clientWidth || document.documentElement.clientWidth || window.innerWidth;
        // Sin ancho todavía (la página no ha terminado de pintar): reintenta en el siguiente cuadro
        if (!ancho) return requestAnimationFrame(armarGuirnalda);
        const tramos = Math.ceil(ancho / TRAMO) + 1;
        const inicio = -((tramos * TRAMO - ancho) / 2); // centrado: los bordes quedan iguales
        const y0 = 3, yBajo = y0 + CAIDA;
        let cable = 'M' + inicio + ' ' + y0;
        let luces = '';
        for (let i = 0; i < tramos; i++) {
            const x = inicio + i * TRAMO, medio = x + TRAMO / 2;
            // Curva cuadrática: su punto más bajo (y0 + CAIDA) queda en la mitad del tramo
            cable += ' Q' + medio + ' ' + (y0 + CAIDA * 2) + ' ' + (x + TRAMO) + ' ' + y0;
            const c = i % COLORES.length;
            luces += '<g class="tn-luz c' + c + '" style="fill:' + COLORES[c] + '">'
                + '<circle class="tn-halo" cx="' + medio + '" cy="' + (yBajo + 5) + '" r="7"/>'
                + '<rect x="' + (medio - 1.5) + '" y="' + (yBajo - 1) + '" width="3" height="3" rx=".8" fill="rgba(255,255,255,.35)"/>'
                + '<circle cx="' + medio + '" cy="' + (yBajo + 5) + '" r="3"/>'
                + '</g>';
        }
        guirnalda.innerHTML = '<svg width="' + ancho + '" height="26" viewBox="0 0 ' + ancho + ' 26">'
            + '<path class="tn-cable" d="' + cable + '"/>' + luces + '</svg>';
    }

    function aplicar(tema) {
        const hoy = new Date();
        const encendido = activo(tema, hoy);
        body.dataset.tema = tema;
        body.classList.toggle('tema-navidad', encendido);

        if (encendido) armarGuirnalda();
        else if (guirnalda) guirnalda.innerHTML = '';

        if (saludo) {
            saludo.hidden = !encendido;
            if (encendido) saludo.querySelector('.tn-saludo-texto').textContent = textoSaludo(hoy);
        }
        pintarHoy(tema, encendido, hoy);
    }

    let espera = null;
    window.addEventListener('resize', () => {
        if (!body.classList.contains('tema-navidad')) return;
        clearTimeout(espera);
        espera = setTimeout(armarGuirnalda, 200);
    });

    /* ---------- Tuerca de los dioses ---------- */
    const caja = document.getElementById('cab-tema');
    const btn = document.getElementById('cab-tema-btn');
    const panel = document.getElementById('cab-tema-panel');
    const hoyTexto = document.getElementById('cab-tema-hoy');

    function pintarHoy(tema, encendido, hoy) {
        if (!hoyTexto) return;
        if (tema === 'auto') {
            hoyTexto.textContent = encendido
                ? 'Hoy está encendido. Se apaga solo después del 6 de enero.'
                : 'Hoy está apagado. Se enciende solo el 7 de diciembre.';
        } else {
            hoyTexto.textContent = encendido ? 'Encendido hasta que escojas otro.' : 'Apagado hasta que escojas otro.';
        }
    }

    aplicar(body.dataset.tema || 'auto');

    if (!caja) return;

    function abrir() {
        panel.hidden = false;
        btn.setAttribute('aria-expanded', 'true');
        const marcado = panel.querySelector('input:checked') || panel.querySelector('input');
        setTimeout(() => marcado && marcado.focus(), 0);
    }

    function cerrar(devolverFoco) {
        if (panel.hidden) return;
        panel.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
        if (devolverFoco) btn.focus();
    }

    btn.addEventListener('click', () => (panel.hidden ? abrir() : cerrar()));
    document.addEventListener('mousedown', (e) => { if (!caja.contains(e.target)) cerrar(); });
    caja.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { e.stopPropagation(); cerrar(true); }
    });

    let guardado = body.dataset.tema || 'auto';
    panel.addEventListener('change', (e) => {
        if (e.target.name !== 'cab-tema') return;
        const tema = e.target.value;
        aplicar(tema); // se ve de una; si falla, vuelve al anterior
        panel.classList.add('guardando');

        $.ajax({ url: '/home/tema', method: 'POST', headers: headers, dataType: 'json', data: JSON.stringify({ tema: tema }) })
            .done((res) => {
                if (!res.success) return falla(res.message);
                guardado = tema;
                agregarToast('exito', 'Tema guardado', 'Todos los usuarios lo verán al entrar o recargar.', true);
            })
            .fail((xhr) => falla(xhr.responseJSON && xhr.responseJSON.message))
            .always(() => panel.classList.remove('guardando'));

        function falla(mensaje) {
            const anterior = panel.querySelector('input[value="' + guardado + '"]');
            if (anterior) anterior.checked = true;
            aplicar(guardado);
            agregarToast('error', 'No se pudo guardar el tema', mensaje || 'Inténtalo de nuevo.');
        }
    });
})();

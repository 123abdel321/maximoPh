/* Ayudas de las capturas copiadas de Portafolio ERP (panel.js). */
if (typeof window.pvTexto !== "function") {
    window.pvTexto = function (valor) {
        return $("<i>").text(valor == null ? "" : valor).html().replace(/"/g, "&quot;");
    };
}


/* ==========================================================================
   CAPTURAS: fichas de formas de pago, ventanas de info y avisos en vivo
   Lo usan ventas, compras, recibos, pagos y gastos (clase .vc-pro en la captura).
   ========================================================================== */

/** Destello azul corto para que el usuario vea qué cambió. */
function pvDestello(el) {
    if (!el) return;
    const ahora = Date.now();
    // Mientras un número se anima (CountUp) no se reinicia en cada cuadro
    if (el.classList.contains('vc-destello') && ahora - (el._pvDestello || 0) < 150) return;
    el._pvDestello = ahora;
    el.classList.remove('vc-destello');
    void el.offsetWidth; // reinicia la animación si ya estaba corriendo
    el.classList.add('vc-destello');
    el.addEventListener('animationend', () => el.classList.remove('vc-destello'), { once: true });
}

/**
 * Vigila los valores del lado derecho de una captura: cada número que cambia destella en azul,
 * y si es el total grande destella toda la franja. Se llama una vez al iniciar la captura.
 */
function pvVigilarCambios(contenedor) {
    const raiz = typeof contenedor === 'string' ? document.querySelector(contenedor) : (contenedor && contenedor.jquery ? contenedor[0] : contenedor);
    if (!raiz || raiz._pvVigilado || typeof MutationObserver === 'undefined') return;
    raiz._pvVigilado = true;
    // Se guarda el texto de cada valor: reescribir el mismo número no destella
    raiz.querySelectorAll('b, strong, h6').forEach((el) => { el._pvTexto = el.textContent; });
    new MutationObserver((cambios) => {
        const vistos = new Set();
        cambios.forEach((c) => {
            const el = c.target.nodeType === 3 ? c.target.parentElement : c.target;
            const valor = el && el.closest('b, strong, h6');
            if (!valor || !raiz.contains(valor) || valor.closest('.vc-pagos-aviso, .vc-pago-nombre')) return;
            if (valor._pvTexto === valor.textContent) return;
            valor._pvTexto = valor.textContent;
            vistos.add(valor.closest('.vc-destacado') || valor);
        });
        vistos.forEach(pvDestello);
    }).observe(raiz, { subtree: true, childList: true, characterData: true });
}

/**
 * Ventana de info del sistema: título, filas [dato, valor] ya escapadas y una nota opcional { tipo: ok|ojo|mal, icono, texto }.
 * Un error deja el ícono en rojo y latiendo; un cambio deja un punto azul hasta que se abre.
 */
function pvInfo(el, titulo, filas, nota) {
    if (!el) return;
    const contenido = `<dl class="pv-pop-datos">${(filas || []).map(([dato, v]) => `<dt>${dato}</dt><dd>${v}</dd>`).join('')}</dl>`
        + (nota ? `<p class="pv-pop-nota ${nota.tipo || ''}"><i class="fas ${nota.icono || 'fa-circle-info'}"></i><span>${pvTexto(nota.texto)}</span></p>` : '');

    const firma = titulo + contenido;
    if (el.dataset.firma && el.dataset.firma !== firma) {
        if (el.classList.contains('vc-info')) el.classList.add('vc-info-nuevo');
        pvDestello(el.closest('.vc-fila'));
    }
    const existe = window.bootstrap && bootstrap.Popover && bootstrap.Popover.getInstance ? bootstrap.Popover.getInstance(el) : $(el).data('bs.popover');
    if (el.dataset.firma === firma && existe) return; // sin cambios: no se recrea
    el.dataset.firma = firma;
    el.classList.toggle('vc-info-error', !!nota && nota.tipo === 'mal');
    if (!el.dataset.vigilado) {
        el.dataset.vigilado = '1';
        $(el).on('shown.bs.popover', () => el.classList.remove('vc-info-nuevo'));
    }
    $(el).popover('dispose');
    el.removeAttribute('title');
    el.removeAttribute('data-bs-original-title');
    $(el).popover({
        trigger: 'hover focus',
        html: true,
        sanitize: false, // los valores ya van escapados; la lista de Bootstrap quitaría dl, dt y dd
        placement: 'top',
        container: 'body',
        customClass: 'pv-pop',
        title: pvTexto(titulo),
        content: contenido,
    });
}

/** Anima un número solo si cambió, desde el valor que tenía (no desde cero). */
function pvContar(id, valor) {
    const el = document.getElementById(id);
    if (!el) return;
    valor = Math.round((parseFloat(valor) || 0) * 100) / 100;
    if (el.dataset.valor !== undefined && Number(el.dataset.valor) === valor) return;
    const desde = Number(el.dataset.valor) || 0;
    el.dataset.valor = valor;
    if (typeof CountUp === 'undefined') {
        el.textContent = valor.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return;
    }
    new CountUp(id, desde, valor, 2, 0.5).start();
}

/** "CUENTAS POR COBRAR" → "Cuentas por cobrar" (las siglas cortas, como BOLD o PSE, se dejan). */
function pvNombrePago(nombre) {
    const limpio = String(nombre || '').trim();
    if (limpio.length <= 4 || limpio !== limpio.toUpperCase()) return limpio;
    return limpio.charAt(0) + limpio.slice(1).toLowerCase();
}

/** Un ícono según lo que es la forma de pago, por su nombre; si no se reconoce, una billetera. */
function pvIconoPago(nombre, anticipo) {
    if (anticipo) return 'fa-hand-holding-usd';
    const n = String(nombre || '').toLowerCase();
    if (/efectivo|caja/.test(n)) return 'fa-money-bill-wave';
    if (/datafono|dat[aá]fono|tarjeta|bold|cr[eé]dito|d[eé]bito|wompi|pse/.test(n)) return 'fa-credit-card';
    if (/transfer|banco|bancolombia|davivienda|nequi|daviplata|consigna/.test(n)) return 'fa-building-columns';
    if (/cobrar|cxc|cartera|pagar|cxp|proveedor/.test(n)) return 'fa-file-invoice-dollar';
    return 'fa-wallet';
}

/** Ícono y nombre de una ficha de forma de pago; el valor va aparte (celda o input siguiente). */
function pvFichaPago(id, nombre, anticipo = false, error = false) {
    const a = anticipo ? ' anticipo' : '';
    return `<p class="vc-pago-nombre">
        <span class="vc-pago-icono${a}" aria-hidden="true"><i class="fas ${pvIconoPago(nombre, anticipo)}"></i></span>
        <span class="vc-pago-texto${a}" data-pago-info="${pvTexto(id)}" title="${pvTexto(nombre)}"><span>${pvTexto(pvNombrePago(nombre))}</span>${error ? '<i class="fas fa-triangle-exclamation vc-pago-error" aria-label="Revisa la cuenta de esta forma de pago"></i>' : ''}</span>
    </p>`;
}

/** 0 → Débito, 1 → Crédito; sin valor, sin configurar. */
function pvNaturaleza(valor) {
    if (valor === null || valor === undefined || valor === '') return 'Sin configurar';
    return Number(valor) ? 'Crédito' : 'Débito';
}

/**
 * Después de pintar las fichas: marca las que tienen error, les pone la info y muestra el aviso de arriba.
 * o = { fichas, aviso, clave, filas, uso: 'ventas'|'compras'|'egresos'|'ingresos', debe: 'débito'|'crédito',
 *       error(row), anticipo(row), usoTexto(row, anticipo), naturalezaTexto(row) opcional }
 * El aviso se puede cerrar y no vuelve, salvo que cambien las formas de pago con error.
 */
function pvFichasPago(o) {
    const filas = o.filas || [];
    const naturaleza = (row) => row.cuenta ? row.cuenta['naturaleza_' + o.uso] : null;
    const conError = filas.filter((r) => r.cuenta && o.error(r));

    const firma = conError.map((r) => r.id + ':' + r.cuenta.id + ':' + naturaleza(r)).sort().join(',');
    let cerrado = false;
    try { cerrado = !!firma && localStorage.getItem(o.clave) === firma; } catch (e) { /* sin almacenamiento */ }
    const malTexto = (r) => {
        const n = pvNaturaleza(naturaleza(r));
        return n === 'Sin configurar' ? `sin naturaleza en ${o.uso}` : `con naturaleza ${n.toLowerCase()} en ${o.uso}`;
    };
    $(o.aviso).attr({ 'data-firma': firma, 'data-clave': o.clave }).prop('hidden', !conError.length || cerrado).html(!conError.length ? '' :
        `<i class="fas fa-triangle-exclamation"></i><span>${conError.length === 1
            ? `<b>${pvTexto(pvNombrePago(conError[0].nombre))}</b> tiene la cuenta ${pvTexto(conError[0].cuenta.cuenta)} ${malTexto(conError[0])}: debería ir al ${o.debe}.`
            : `<b>${conError.length} formas de pago</b> tienen la cuenta mal configurada en ${o.uso}: deberían ir al ${o.debe}.`} Revísalo en el plan de cuentas.</span>
        <button type="button" class="vc-cerrar" data-cerrar-aviso title="No volver a mostrar este aviso" aria-label="Cerrar aviso"><i class="fas fa-times"></i></button>`);

    $(o.fichas).find('[data-pago-info]').each(function () {
        const row = filas.find((r) => String(r.id) === this.dataset.pagoInfo);
        if (!row || !row.cuenta) return;
        const anticipo = o.anticipo ? !!o.anticipo(row) : false;
        const error = !!o.error(row);
        $(this).closest('tr, .vc-ficha').toggleClass('con-error', error);
        const n = pvNaturaleza(naturaleza(row));
        const naturalezaTexto = (o.naturalezaTexto && o.naturalezaTexto(row)) || (n === 'Sin configurar' ? `Sin configurar en ${o.uso}` : `${n} en ${o.uso}`);
        pvInfo(this, row.nombre, [
            ['Cuenta', `${pvTexto(row.cuenta.cuenta)} - ${pvTexto(row.cuenta.nombre)}`],
            ['Naturaleza', pvTexto(naturalezaTexto)],
            ['Uso', pvTexto(o.usoTexto ? o.usoTexto(row, anticipo) : (anticipo ? 'Cruza anticipos' : 'Registra el pago'))],
        ], error ? { tipo: 'mal', icono: 'fa-triangle-exclamation', texto: `En ${o.uso} esta cuenta debería ir al ${o.debe}. Revísala en el plan de cuentas.` } : null);
    });
}

/** Marca en verde las fichas que tienen valor. */
function pvMarcarFichas(fichas) {
    $(fichas).find('tr, .vc-ficha').each(function () {
        const input = this.querySelector('input');
        if (!input) return;
        const valor = parseFloat(String(input.value || '').replace(/[^\d.-]/g, '')) || 0;
        this.classList.toggle('con-valor', valor > 0);
    });
}

$(document).on('click', '.vc-pagos-aviso [data-cerrar-aviso]', function () {
    const aviso = this.closest('.vc-pagos-aviso');
    try { localStorage.setItem(aviso.dataset.clave, aviso.dataset.firma || ''); } catch (e) { /* sin almacenamiento */ }
    aviso.hidden = true;
});

// Un clic en cualquier parte de la ficha lleva al valor
$(document).on('mousedown', '.vc-pro .vc-fichas > tbody > tr, .vc-pro .vc-fichas > .vc-ficha', function (e) {
    if (e.target.tagName === 'INPUT') return;
    const input = this.querySelector('input:not(:disabled)');
    if (!input) return;
    e.preventDefault();
    input.focus();
});

$(document).on('input change', '.vc-pro .vc-fichas input', function () {
    pvMarcarFichas($(this).closest('.vc-fichas'));
});

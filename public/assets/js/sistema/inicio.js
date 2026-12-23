/* Inicio: buscador de menús, favoritos (se guardan en la cuenta) y los más usados en este navegador.
   Los menús salen del lateral, que ya viene filtrado por permisos. Copiado de Portafolio ERP. */
(function () {
    const CLAVE = 'menus_usados_' + usuarioInicio.id;
    const SUGERIDOS = ['inmueble', 'nit', 'facturacion', 'facturaciones', 'recibo', 'porteria', 'pqrsf', 'cartera'];
    const CUANTOS = 8;

    let favoritos = usuarioInicio.favoritos;

    const menus = new Map();
    document.querySelectorAll('#sidenav-collapse-main [data-view]').forEach((a) => {
        const { view, nombre, icon, grupo } = a.dataset;
        if (!menus.has(view) && modulos[view]) menus.set(view, { view, nombre, icon, grupo, texto: limpiar(nombre + ' ' + grupo) });
    });

    function limpiar(t) {
        return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function usados() {
        try { return JSON.parse(localStorage.getItem(CLAVE)) || {}; } catch (e) { return {}; }
    }

    const existentes = (ids) => ids.filter((id) => menus.has(id)).map((id) => menus.get(id));

    /** Los que más abre y, hasta completar, unos sugeridos: siempre hay menús a la vista. Sin repetir los favoritos. */
    function accesos() {
        const uso = usados();
        const libres = (ids) => existentes(ids.filter((id) => !favoritos.includes(id)));
        const propios = libres(Object.keys(uso).sort((a, b) => uso[b] - uso[a])).slice(0, CUANTOS);
        const sugeridos = libres([...new Set([...SUGERIDOS, ...menus.keys()])]).filter((m) => !propios.includes(m));
        return [['Más usados', propios], ['Sugeridos', sugeridos.slice(0, CUANTOS - propios.length)]];
    }

    // Menús de paquetes que la empresa no tiene: salen en la búsqueda, bloqueados
    const bloqueados = (window.menusBloqueados || []).filter((m) => !menus.has(m.view))
        .map((m) => ({ ...m, bloqueado: true, texto: limpiar(m.nombre + ' ' + m.grupo + ' ' + (m.paquete || '')) }));

    function buscar(q) {
        const palabras = limpiar(q).split(/\s+/).filter(Boolean);
        const filtrar = (lista) => lista.filter((m) => palabras.every((p) => m.texto.includes(p)))
            .sort((a, b) => limpiar(b.nombre).startsWith(palabras[0]) - limpiar(a.nombre).startsWith(palabras[0]));
        return { propios: filtrar([...menus.values()]).slice(0, 12), bloqueados: filtrar(bloqueados).slice(0, 6), palabras };
    }

    function pintar() {
        const lista = document.getElementById('inicio-lista');
        const campo = document.getElementById('inicio-buscar');
        if (!lista || !campo) return;
        const q = campo.value.trim();
        lista.textContent = '';
        if (q) {
            const { propios, bloqueados: otros, palabras } = buscar(q);
            if (propios.length) grupo(lista, 'Resultados', propios, palabras);
            if (otros.length) grupo(lista, 'Con otros paquetes', otros, palabras, 'premium');
            if (!propios.length && !otros.length) vacio(lista, 'fa-magnifying-glass', `No hay menús con «${q}»`, 'Prueba con otra palabra: por ejemplo «factura», «nómina» o «balance».');
            lista.querySelector('.ini-menu')?.classList.add('ini-elegido');
            return;
        }
        const fijos = existentes(favoritos);
        if (fijos.length) grupo(lista, 'Favoritos', fijos);
        else {
            grupo(lista, 'Favoritos', []);
            vacio(lista, 'fa-star', 'Fija aquí lo que más usas', 'Toca la estrella de cualquier menú y quedará siempre en este lugar.');
        }
        accesos().forEach(([titulo, elementos]) => { if (elementos.length) grupo(lista, titulo, elementos); });
    }

    function vacio(lista, icono, titulo, texto) {
        const p = document.createElement('div');
        p.className = 'ini-vacio';
        p.innerHTML = `<i class="fas ${icono}" aria-hidden="true"></i><span><b></b><small></small></span>`;
        p.querySelector('b').textContent = titulo;
        p.querySelector('small').textContent = texto;
        lista.append(p);
    }

    function grupo(lista, titulo, elementos, palabras = [], tipo = '') {
        const h = document.createElement('h3');
        h.className = tipo ? 'ini-grupo-' + tipo : '';
        h.innerHTML = (tipo === 'premium' ? '<i class="fas fa-crown" aria-hidden="true"></i> ' : '') + '<span></span>' + (elementos.length ? `<b>${elementos.length}</b>` : '');
        h.querySelector('span').textContent = titulo;
        lista.append(h, ...elementos.map((m) => tarjeta(m, palabras)));
    }

    const icono = (clase) => Object.assign(document.createElement('i'), { className: clase, ariaHidden: 'true' });

    /** Resalta lo que se buscó dentro del nombre (sin tildes ni mayúsculas) */
    function resaltar(nodo, texto, palabras) {
        const base = limpiar(texto);
        const marcas = [];
        palabras.forEach((p) => { let i = base.indexOf(p); if (i >= 0) marcas.push([i, i + p.length]); });
        marcas.sort((x, y) => x[0] - y[0]);
        let desde = 0;
        marcas.forEach(([i, f]) => {
            if (i < desde) return;
            nodo.append(texto.slice(desde, i));
            const m = document.createElement('mark');
            m.textContent = texto.slice(i, f);
            nodo.append(m);
            desde = f;
        });
        nodo.append(texto.slice(desde));
    }

    function tarjeta(m, palabras = []) {
        const caja = document.createElement('div');
        caja.className = 'ini-menu' + (m.bloqueado ? ' ini-bloqueado' : '');

        const abre = document.createElement('button');
        abre.type = 'button';
        abre.className = 'ini-abrir';
        if (!m.bloqueado) abre.dataset.view = m.view; // tab-manager adelanta la vista al detenerse aquí
        const ico = document.createElement('span');
        ico.className = 'ini-menu-icono';
        ico.append(icono(m.icon || 'fas fa-circle'));
        const texto = document.createElement('span');
        texto.className = 'ini-menu-texto';
        const nombre = document.createElement('b');
        resaltar(nombre, m.nombre, palabras);
        const sub = document.createElement('small');
        sub.textContent = m.bloqueado ? (m.paquete ? 'Paquete ' + m.paquete : m.grupo) : m.grupo;
        texto.append(nombre, sub);
        abre.append(ico, texto);

        if (m.bloqueado) {
            abre.setAttribute('aria-label', `${m.nombre}: requiere el paquete ${m.paquete || ''}. Ver cómo activarlo`);
            const sello = document.createElement('span');
            sello.className = 'ini-premium';
            sello.append(icono('fas fa-lock'), 'Premium');
            abre.append(sello);
            abre.onclick = () => mostrarPremium(m);
            caja.append(abre);
            return caja;
        }
        abre.onclick = () => abrir(m);

        const es = favoritos.includes(m.view);
        const estrella = document.createElement('button');
        estrella.type = 'button';
        estrella.className = 'ini-estrella';
        estrella.dataset.favorito = m.view;
        estrella.title = es ? 'Quitar de favoritos' : 'Agregar a favoritos';
        estrella.setAttribute('aria-label', estrella.title + ': ' + m.nombre);
        estrella.setAttribute('aria-pressed', es);
        estrella.append(icono(es ? 'fas fa-star' : 'far fa-star'));
        estrella.onclick = () => marcar(m, !es);

        caja.append(abre, estrella);
        return caja;
    }

    /* Ventana para activar un menú bloqueado: qué paquete lo trae, cuánto cuesta y qué más incluye */
    function mostrarPremium(m) {
        document.querySelector('.ini-pm-fondo')?.remove();
        const pesos = (n) => '$ ' + new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(n);
        const otros = bloqueados.filter((x) => x.paquete === m.paquete && x.view !== m.view).map((x) => x.nombre);
        const esc = (t) => $('<i>').text(t ?? '').html();
        const fondo = document.createElement('div');
        fondo.className = 'ini-pm-fondo';
        fondo.innerHTML = `
            <div class="ini-pm" role="dialog" aria-modal="true" aria-labelledby="ini-pm-titulo">
                <button type="button" class="ini-pm-cerrar" aria-label="Cerrar"><i class="fas fa-times" aria-hidden="true"></i></button>
                <div class="ini-pm-brillo" aria-hidden="true"></div>
                <span class="ini-pm-icono"><i class="${esc(m.icon || 'fas fa-crown')}" aria-hidden="true"></i><i class="fas fa-lock ini-pm-candado" aria-hidden="true"></i></span>
                <span class="ini-pm-sello"><i class="fas fa-crown" aria-hidden="true"></i> ${m.paquete ? 'Paquete ' + esc(m.paquete) : 'Premium'}</span>
                <h3 id="ini-pm-titulo">Desbloquea ${esc(m.nombre)}</h3>
                <p>${esc(m.nombre)} es parte de ${m.paquete ? 'el paquete <b>' + esc(m.paquete) + '</b>' : 'un paquete que tu empresa aún no tiene'}. Actívalo y queda listo en tu menú de una vez.</p>
                ${otros.length ? `<div class="ini-pm-incluye"><small>También incluye</small><ul>${otros.slice(0, 5).map((o) => `<li><i class="fas fa-check" aria-hidden="true"></i>${esc(o)}</li>`).join('')}${otros.length > 5 ? `<li class="mas">y ${otros.length - 5} más</li>` : ''}</ul></div>` : ''}
                ${m.precio > 0 ? `<div class="ini-pm-precio"><b>${pesos(m.precio)}</b><span>al mes</span></div>` : ''}
                <div class="ini-pm-acciones">
                    ${window.puedeActivarModulos
                        ? `<button type="button" class="ini-pm-btn principal" data-pm-activar><i class="fas fa-bolt" aria-hidden="true"></i> Activar ${esc(m.paquete || 'paquete')}</button>`
                        : '<p class="ini-pm-nota"><i class="fas fa-user-shield" aria-hidden="true"></i> Pídele a quien administra tu empresa que lo active.</p>'}
                    <a class="ini-pm-btn" target="_blank" rel="noopener" href="https://wa.me/573332475846?text=${encodeURIComponent(`Hola, quiero activar ${m.paquete ? 'el paquete ' + m.paquete : m.nombre} en Portafolio ERP`)}"><i class="fab fa-whatsapp" aria-hidden="true"></i> Hablar con un asesor</a>
                </div>
            </div>`;
        document.body.append(fondo);
        requestAnimationFrame(() => fondo.classList.add('visible'));
        const volver = document.activeElement;
        const cerrar = () => { fondo.classList.remove('visible'); setTimeout(() => fondo.remove(), 180); document.removeEventListener('keydown', teclas, true); volver?.focus?.(); };
        const teclas = (e) => { if (e.key === 'Escape') { e.stopPropagation(); cerrar(); } };
        document.addEventListener('keydown', teclas, true);
        fondo.addEventListener('click', (e) => { if (e.target === fondo || e.target.closest('.ini-pm-cerrar')) cerrar(); });
        fondo.querySelector('[data-pm-activar]')?.addEventListener('click', () => {
            cerrar();
            abrirVistaDesdeBanner('suscripcion', 'Suscripción', 'fas fa-crown');
        });
        (fondo.querySelector('[data-pm-activar]') || fondo.querySelector('.ini-pm-btn'))?.focus();
    }

    /** Se ve de inmediato y se guarda en la cuenta; si no se pudo guardar, se devuelve. */
    function marcar(m, si) {
        const poner = (valor) => {
            favoritos = favoritos.filter((id) => id !== m.view);
            if (valor) favoritos.push(m.view);
            pintar();
        };
        poner(si);
        document.querySelector(`[data-favorito="${m.view}"]`)?.focus({ preventScroll: true });
        $.ajax({ url: '/home/favorito', method: 'POST', headers: headers, dataType: 'json', data: JSON.stringify({ menu: m.view, favorito: si }) })
            .fail(() => {
                poner(!si);
                agregarToast('error', 'No se guardó el favorito', 'Revisa tu conexión e intenta de nuevo.', true);
            });
    }

    function abrir(m) {
        document.getElementById('inicio-buscar').value = '';
        openNewItem(m.view, m.nombre, m.icon, false);
        pintar();
    }

    // Cada vista que se abre, desde donde sea, cuenta para los accesos rápidos
    const generar = window.generateView;
    window.generateView = function (id, ...resto) {
        const uso = usados();
        uso[id] = (uso[id] || 0) + 1;
        localStorage.setItem(CLAVE, JSON.stringify(uso));
        pintar();
        return generar.call(this, id, ...resto);
    };

    $(document).on('input', '#inicio-buscar', pintar);
    $(document).on('keydown', '#inicio-buscar', function (e) {
        if (e.key === 'Enter' && this.value.trim()) {
            const primero = document.querySelector('#inicio-lista .ini-abrir');
            if (primero) primero.click();
        }
        if (e.key === 'Escape') { this.value = ''; pintar(); }
    });
    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'k') return;
        e.preventDefault();
        closeMenu();
        seleccionarView('dashboard');
        document.getElementById('inicio-buscar')?.focus();
    });

    // sistema.js carga la vista aparte y llama aquí cuando llega
    window.pintarInicio = pintar;

    pintar();
})();

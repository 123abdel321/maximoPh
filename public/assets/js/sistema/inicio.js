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
        if (!menus.has(view) && moduloRoute[view]) menus.set(view, { view, nombre, icon, grupo, texto: limpiar(nombre + ' ' + grupo) });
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

    function buscar(q) {
        const palabras = limpiar(q).split(/\s+/).filter(Boolean);
        return [...menus.values()].filter((m) => palabras.every((p) => m.texto.includes(p)))
            .sort((a, b) => limpiar(b.nombre).startsWith(palabras[0]) - limpiar(a.nombre).startsWith(palabras[0])).slice(0, 12);
    }

    function pintar() {
        const lista = document.getElementById('inicio-lista');
        const campo = document.getElementById('inicio-buscar');
        if (!lista || !campo) return;
        const q = campo.value.trim();
        lista.textContent = '';
        if (q) {
            const encontrados = buscar(q);
            if (encontrados.length) grupo(lista, 'Resultados', encontrados);
            else nota(lista, 'No hay menús con ese nombre.');
            lista.querySelector('.ini-menu')?.classList.add('ini-elegido');
            return;
        }
        const fijos = existentes(favoritos);
        grupo(lista, 'Favoritos', fijos);
        if (!fijos.length) nota(lista, 'Toca la estrella de un menú para dejarlo siempre aquí.');
        accesos().forEach(([titulo, elementos]) => { if (elementos.length) grupo(lista, titulo, elementos); });
    }

    function nota(lista, texto) {
        const p = document.createElement('p');
        p.textContent = texto;
        lista.append(p);
    }

    function grupo(lista, titulo, elementos) {
        const h = document.createElement('h3');
        h.textContent = titulo;
        lista.append(h, ...elementos.map(tarjeta));
    }

    const icono = (clase) => Object.assign(document.createElement('i'), { className: clase, ariaHidden: 'true' });

    function tarjeta(m) {
        const caja = document.createElement('div');
        caja.className = 'ini-menu';

        const abre = document.createElement('button');
        abre.type = 'button';
        abre.className = 'ini-abrir';
        abre.dataset.view = m.view;
        const texto = document.createElement('span');
        const grupoMenu = document.createElement('small');
        grupoMenu.textContent = m.grupo;
        texto.append(m.nombre, grupoMenu);
        abre.append(icono(m.icon), texto);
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

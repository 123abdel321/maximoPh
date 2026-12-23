{{-- Inicio, con el mismo diseño de Portafolio ERP --}}
<div class="ini">
    @if ($ver_suscripcion_erp)
        @include('components.suscripcion-erp')
    @endif

    @if ($menus_propietario)
        {{-- Propietarios, inquilinos y residentes: solo estos, sin buscador ni favoritos --}}
        <section class="ini-menus" aria-label="Menús">
            <div class="ini-lista">
                <h3>¿Qué necesitas hacer?</h3>
                @foreach ($menus_propietario as $menu)
                    <div class="ini-menu ini-fijo">
                        <button type="button" class="ini-abrir" onclick="{{ $menu['abrir'] }}">
                            <span class="ini-menu-icono"><i class="{{ $menu['icon'] }}" aria-hidden="true"></i></span>
                            <span class="ini-menu-texto"><b>{{ $menu['nombre'] }}</b><small>{{ $menu['texto'] }}</small></span>
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @else
        {{-- Lo llena inicio.js con los menús que este usuario puede ver --}}
        <section class="ini-menus" aria-label="Menús">
            <label class="ini-buscar">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="inicio-buscar" placeholder="¿Qué necesitas hacer?" aria-label="Buscar un menú" autocomplete="off">
                <kbd>Ctrl K</kbd>
            </label>
            <div class="ini-lista" id="inicio-lista"></div>
        </section>
    @endif
</div>

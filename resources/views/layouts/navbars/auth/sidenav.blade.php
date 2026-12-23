<style>
    .side-nav-maximo-open{ width: 100% !important; }
    .side-nav-maximo-close{ width: 0px !important; }
    .ocultar { display: none; }
</style>

<aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 my-3 side-nav-maximo-close sn" id="sidenav-main">
    <div class="sn-cabeza">
        <img src="" id="side_main_logo" class="sn-logo" alt="Logo de la empresa">
        <button type="button" class="sn-cerrar d-none" id="iconSidenav" aria-label="Cerrar menú">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>

    <ul class="collapse navbar-collapse navbar-nav sn-lista" id="sidenav-collapse-main">

    @foreach ($menus as $menu)

        <li class="nav-item">
            <div id="nav_{{ $menu[0]->padre->id }}" data-bs-toggle="collapse" href="#collapse{{ $menu[0]->padre->id }}" class="nav-link collapsed nav-padre" aria-controls="collapse{{ $menu[0]->padre->id }}" role="button" aria-expanded="false"
                onclick="closeAnotherItems('{{ $menu[0]->padre->id }}' )">
                <span class="sn-icono"><i class="{{ $menu[0]->padre->icon }}" aria-hidden="true"></i></span>
                <span class="nav-link-text">{{ $menu[0]->padre->nombre }}</span>
                <i class="fas fa-chevron-down sn-flecha" aria-hidden="true"></i>
            </div>

            <div class="collapse collapse-slow" id="collapse{{ $menu[0]->padre->id }}">
                <ul class="navbar-nav sn-hijos">

                    @foreach ($menu as $item)
                        @if ($item->url == 'estadocuenta' && Auth::user()->has_empresa == 'maximo_pruebas_123456')
                        @else
                            <li class="nav-item tipo_menu_{{ $item->tipo_menu }}">
                                <a class="nav-link button-side-nav" id="sidenav_{{ $item->url }}" data-view="{{ $item->url }}" data-nombre="{{ $item->nombre }}" data-icon="{{ $item->icon }}" data-grupo="{{ $menu[0]->padre->nombre }}" onclick="openNewItem('{{ $item->url }}', '{{ $item->nombre }}', '{{ $item->icon }}')">
                                    @if ($item->icon)<i class="{{ $item->icon }}" aria-hidden="true"></i>@endif
                                    <span class="nav-link-text">{{ $item->nombre }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach

                </ul>
            </div>
        </li>

    @endforeach

    </ul>
</aside>

<aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 sn-tira" id="sidenav-main-2" title="Menú">
    <span id="button-mostrar-lateral" class="sn-tira-flecha"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
    <span id="button-ocultar-lateral" class="sn-tira-flecha ocultar"><i class="fas fa-chevron-left" aria-hidden="true"></i></span>
</aside>

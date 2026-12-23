<style>
    .side-nav-maximo-open{ width: 100% !important; }
    .side-nav-maximo-close{ width: 0px !important; }
    .ocultar { display: none; }
</style>

<aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 my-3 side-nav-maximo-close sn" id="sidenav-main">
    @php
        $empresa = $empresa ?? null;
        $snNombre = $empresa ? ($empresa->razon_social ?: $empresa->nombre) : 'Mi empresa';
        $snLogo = null;
        if ($empresa && !empty($empresa->logo) && $empresa->logo !== 'null') {
            $snLogo = preg_match('#^https?://#i', $empresa->logo) ? $empresa->logo : 'https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/' . ltrim($empresa->logo, '/');
        }
        $snIniciales = collect(preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N} ]/u', ' ', $snNombre))))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
        $snNit = $empresa && $empresa->nit ? 'NIT ' . number_format((float) $empresa->nit, 0, ',', '.') . ($empresa->dv !== null && $empresa->dv !== '' ? '-' . $empresa->dv : '') : null;
    @endphp

    {{-- Empresa actual: un clic abre el cambio de empresa del encabezado --}}
    <div class="sn-empresa">
        <button type="button" class="sn-empresa-btn" onclick="snCambiarEmpresa()" title="Cambiar de empresa">
            <span class="sn-empresa-logo{{ $snLogo ? ' con-logo' : '' }}" aria-hidden="true">
                <span>{{ $snIniciales }}</span>
                @if ($snLogo)<img src="{{ $snLogo }}" alt="" onerror="this.parentNode.classList.remove('con-logo'); this.remove();">@endif
            </span>
            <span class="sn-empresa-texto">
                <b>{{ $snNombre }}</b>
                <small>@if ($empresa && (int) $empresa->estado === 1)<i class="sn-empresa-punto" aria-hidden="true"></i>@endif{{ $snNit ?: 'Cambiar de empresa' }}</small>
            </span>
            <i class="fas fa-arrow-right-arrow-left sn-empresa-cambiar" aria-hidden="true"></i>
        </button>
        <button type="button" class="sn-cerrar d-none" id="iconSidenav" aria-label="Cerrar menú">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>

    {{-- Buscador de menús --}}
    <div class="sn-cabeza">
        <label class="sn-buscar">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="sn-buscar" placeholder="Buscar en el menú" autocomplete="off" spellcheck="false" aria-label="Buscar en el menú">
        </label>
    </div>

    <p class="sn-titulo" id="sn-titulo">Menú</p>
    <p class="sn-sin-resultados" id="sn-sin-resultados" hidden>No hay menús con «<span></span>»</p>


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

{{-- Fondo detrás del menú abierto: un clic fuera lo cierra (sistema.js le pone toggleSidenavMaximo).
     Solo se ve con el menú abierto; el menú se abre con el botón del encabezado o la barrita del borde. --}}
<div class="sn-fondo" id="sidenav-main-2" aria-hidden="true">
    <span id="button-mostrar-lateral" hidden></span>
    <span id="button-ocultar-lateral" hidden></span>
</div>

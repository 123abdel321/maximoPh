@php
    $usuarioCab = Auth::user();
    $nombreCab = trim(($usuarioCab->firstname ?? '') . ' ' . ($usuarioCab->lastname ?? '')) ?: $usuarioCab->username;
    $inicialesCab = $usuarioCab->firstname && $usuarioCab->lastname
        ? mb_substr($usuarioCab->firstname, 0, 1) . mb_substr($usuarioCab->lastname, 0, 1)
        : mb_substr($usuarioCab->firstname ?: $usuarioCab->username, 0, $usuarioCab->firstname ? 2 : 1);
@endphp
<!-- Navbar -->
<nav class="navbar navbar-main px-0 mx-4 shadow-none cab" id="navbarBlur" data-scroll="false">
    <div class="cab-in">
        <button type="button" class="cab-menu" id="iconNavbarSidenavMaximo" aria-label="Abrir menú">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>

        <h4 class="cab-titulo" id="titulo-view"></h4>

        <div class="cab-der">
            {{-- Selector de empresa: cambiar a otra o agregar una (cabecera.js) --}}
            <div class="cab-emp" id="cab-emp" data-actual="{{ $usuarioCab->id_empresa }}" data-dios="{{ (int) $usuarioCab->rol_maximo === 1 ? 1 : 0 }}">
                <button type="button" class="cab-empresa" id="cab-emp-btn" aria-haspopup="true" aria-expanded="false" aria-controls="cab-emp-panel" title="Cambiar de empresa">
                    <i class="fas fa-building" aria-hidden="true"></i>
                    <span id="nombre-empresa"></span>
                    <i class="fas fa-chevron-down cab-empresa-flecha" aria-hidden="true"></i>
                </button>

                <div class="cab-emp-panel" id="cab-emp-panel" role="dialog" aria-label="Cambiar de empresa" hidden>
                    <div class="cab-emp-cabeza">
                        <b>Tus empresas</b>
                        <small id="cab-emp-total"></small>
                    </div>
                    <label class="cab-emp-buscar">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input type="search" id="cab-emp-q" placeholder="Buscar por nombre o NIT" autocomplete="off" aria-label="Buscar empresa">
                    </label>
                    <ul class="cab-emp-lista" id="cab-emp-lista"></ul>
                    <p class="cab-emp-mas" id="cab-emp-mas" hidden></p>
                    <button type="button" class="cab-emp-agregar" id="cab-emp-agregar" hidden>
                        <i class="fas fa-plus" aria-hidden="true"></i> Agregar empresa
                    </button>
                </div>
            </div>

            <a href="" class="cab-menu cab-chat" id="iconNavbarChat" data-bs-toggle="offcanvas" data-bs-target="#chatMaximo" aria-label="Mensajes" title="Mensajes">
                <i class="fas fa-comment" aria-hidden="true"></i>
                <span id="number_mensajes" class="cab-globo" style="display: none;"></span>
            </a>

            <div class="dropdown cab-perfil">
                <button type="button" class="cab-avatar" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mi cuenta"
                    @if ($usuarioCab->avatar) style="background-image:url('https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/{{ $usuarioCab->avatar }}')" @endif>
                    @unless ($usuarioCab->avatar){{ mb_strtoupper($inicialesCab) }}@endunless
                </button>

                <div id="dropdown-perfil" class="dropdown-menu dropdown-menu-end cab-menu-perfil">
                    <div class="cab-quien">
                        <b id="nombre_usuario_loggin">{{ $nombreCab }}</b>
                        @if ($usuarioCab->email)<small>{{ $usuarioCab->email }}</small>@endif
                    </div>
                    <a href="javascript:void(0)" class="cab-opcion" onclick="showProfile()">
                        <i class="fas fa-user-circle" aria-hidden="true"></i> Perfil
                    </a>
                    @if ($rol_usuario == 2 || $rol_usuario == 1)
                        <a href="javascript:void(0)" class="cab-opcion login-portafolioerp" onclick="openPortafolioERP()">
                            <img src="/img/logo_contabilidad.png" alt="" aria-hidden="true"> Portafolio ERP
                            <i class="fas fa-arrow-up-right-from-square cab-opcion-fin" aria-hidden="true"></i>
                        </a>
                    @endif
                    <a href="javascript:void(0)" class="cab-opcion cab-salir" onclick="closeSessionProfile()">
                        <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Cerrar sesión
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>
<!-- End Navbar -->

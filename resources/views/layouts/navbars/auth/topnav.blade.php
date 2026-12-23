@php
    $usuarioCab = Auth::user();
    $nombreCab = trim(($usuarioCab->firstname ?? '') . ' ' . ($usuarioCab->lastname ?? '')) ?: $usuarioCab->username;
    $inicialesCab = $usuarioCab->firstname && $usuarioCab->lastname
        ? mb_substr($usuarioCab->firstname, 0, 1) . mb_substr($usuarioCab->lastname, 0, 1)
        : mb_substr($usuarioCab->firstname ?: $usuarioCab->username, 0, $usuarioCab->firstname ? 2 : 1);
    $avatarCab = $usuarioCab->avatar
        ? (preg_match('#^https?://#', $usuarioCab->avatar) ? $usuarioCab->avatar : 'https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/' . $usuarioCab->avatar)
        : null;
    // Rol: [texto, clase]
    if ((int) $usuarioCab->rol_maximo === 1) {
        $rolCab = ['Dios de Máximo', 'dios'];
    } else {
        $nombreRolCab = optional(optional(\App\Models\Empresa\UsuarioPermisos::with('rol')->where('id_user', $usuarioCab->id)->where('id_empresa', $usuarioCab->id_empresa)->first())->rol)->nombre;
        $rolCab = [$nombreRolCab ? mb_convert_case(mb_strtolower($nombreRolCab), MB_CASE_TITLE) : 'Usuario', ''];
    }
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
                    <span class="cab-emp-avatar" id="cab-emp-avatar" aria-hidden="true"><span id="cab-emp-iniciales"></span></span>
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

            {{-- Sin la clase .dropdown: argon le pone transformaciones que la descuadran --}}
            <div class="cab-perfil">
                <button type="button" class="cab-avatar" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mi cuenta"
                    @if ($avatarCab) style="background-image:url('{{ $avatarCab }}')" @endif>
                    @unless ($avatarCab){{ mb_strtoupper($inicialesCab) }}@endunless
                </button>

                <div id="dropdown-perfil" class="dropdown-menu dropdown-menu-end cab-menu-perfil">
                    <div class="cab-quien">
                        <span class="cab-quien-avatar" @if ($avatarCab) style="background-image:url('{{ $avatarCab }}')" @endif>@unless ($avatarCab){{ mb_strtoupper($inicialesCab) }}@endunless</span>
                        <span class="cab-quien-texto">
                            <b id="nombre_usuario_loggin">{{ $nombreCab }}</b>
                            @if ($usuarioCab->email)<small>{{ $usuarioCab->email }}</small>@endif
                            <span class="cab-quien-rol {{ $rolCab[1] }}">{{ $rolCab[0] }}</span>
                        </span>
                    </div>

                    <div class="cab-grupo">
                        <a href="javascript:void(0)" class="cab-opcion" onclick="abrirMiPerfil()">
                            <span class="cab-opcion-ico"><i class="fas fa-user" aria-hidden="true"></i></span>
                            <span class="cab-opcion-texto">Mi perfil<small>Tus datos, foto y empresas</small></span>
                        </a>
                        <a href="javascript:void(0)" class="cab-opcion" onclick="abrirMiPerfil('seguridad')">
                            <span class="cab-opcion-ico"><i class="fas fa-key" aria-hidden="true"></i></span>
                            <span class="cab-opcion-texto">Cambiar contraseña<small>Cierra tus otras sesiones</small></span>
                        </a>
                        <a href="javascript:void(0)" class="cab-opcion" onclick="showProfile()">
                            <span class="cab-opcion-ico"><i class="fas fa-id-card" aria-hidden="true"></i></span>
                            <span class="cab-opcion-texto">Datos de copropietario<small>Documento, avisos y fondo</small></span>
                        </a>
                    </div>

                    <div class="cab-grupo">
                        <p class="cab-grupo-titulo">Tus otras apps</p>
                        @if ($rol_usuario == 2 || $rol_usuario == 1)
                            <a href="javascript:void(0)" class="cab-opcion cab-app login-portafolioerp" data-entrar-erp>
                                <span class="cab-opcion-ico erp"><img src="/img/logo_contabilidad.png" alt="" aria-hidden="true"></span>
                                <span class="cab-opcion-texto">Portafolio ERP<small>Contabilidad y facturación</small></span>
                                <i class="fas fa-arrow-up-right-from-square cab-opcion-fin" aria-hidden="true"></i>
                                <span class="visually-hidden">(se abre en otra pestaña)</span>
                            </a>
                        @endif
                        <a href="{{ config('services.portafolio_shop.url') }}/admin" target="_blank" rel="noopener" class="cab-opcion cab-app">
                            <span class="cab-opcion-ico tienda"><i class="fas fa-store" aria-hidden="true"></i></span>
                            <span class="cab-opcion-texto">Portafolio Shop<small>Tu tienda en línea</small></span>
                            <i class="fas fa-arrow-up-right-from-square cab-opcion-fin" aria-hidden="true"></i>
                            <span class="visually-hidden">(se abre en otra pestaña)</span>
                        </a>
                    </div>

                    <div class="cab-grupo">
                        <a href="javascript:void(0)" class="cab-opcion cab-salir" onclick="closeSessionProfile()">
                            <span class="cab-opcion-ico"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i></span>
                            <span class="cab-opcion-texto">Cerrar sesión</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
<!-- End Navbar -->

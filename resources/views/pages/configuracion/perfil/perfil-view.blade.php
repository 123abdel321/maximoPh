<link href="/assets/css/sistema/perfil-copropietario.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />

@php
    $copUsuario = Auth::user();
    $copAvatar = $copUsuario->avatar
        ? (preg_match('#^https?://#i', $copUsuario->avatar) ? $copUsuario->avatar : 'https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/' . ltrim($copUsuario->avatar, '/'))
        : null;
    $copNombre = $usuario_nit ? $usuario_nit->nombre_completo : trim(($copUsuario->firstname ?? '') . ' ' . ($copUsuario->lastname ?? ''));
    $copNombre = $copNombre ?: ($copUsuario->username ?? 'Usuario');
    $copIniciales = collect(preg_split('/\s+/', trim($copNombre)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<div class="cop" id="cop">

    {{-- Encabezado: foto, nombre y accesos a la cuenta --}}
    <section class="cop-hero">
        <div class="cop-portada" id="cop-portada" aria-hidden="true"></div>
        <div class="cop-hero-in">
            <form id="perfil-imagen" class="cop-foto" enctype="multipart/form-data">
                <div class="cop-avatar {{ $copAvatar ? 'con-foto' : '' }}" id="cop-avatar" @if ($copAvatar) style="background-image:url('{{ $copAvatar }}')" @endif>
                    <span id="cop-iniciales">{{ $copIniciales ?: '?' }}</span>
                </div>
                <label class="cop-foto-cambiar" title="Cambiar foto">
                    <i class="fas fa-camera" aria-hidden="true"></i>
                    <span class="visually-hidden">Cambiar foto</span>
                    <input type="file" name="imagen_perfil" id="imagen_perfil" accept="image/jpeg,image/png,image/webp" class="visually-hidden">
                </label>
            </form>

            <div class="cop-quien">
                <span class="cop-eyebrow">Perfil de copropietario</span>
                <h2 class="cop-nombre" id="cop-nombre">{{ $copNombre }}</h2>
                <div class="cop-sellos">
                    <span class="cop-sello rol"><i class="fas fa-user-shield" aria-hidden="true"></i>{{ $nombre_rol }}</span>
                    @if ($usuario_nit)
                        <span class="cop-sello" id="cop-sello-doc"><i class="fas fa-id-card" aria-hidden="true"></i><span>{{ $usuario_nit->numero_documento }}</span></span>
                        <span class="cop-sello" id="cop-sello-inm" hidden><i class="fas fa-building" aria-hidden="true"></i><span></span></span>
                    @endif
                </div>
            </div>

            <div class="cop-hero-acc">
                <button type="button" class="cop-btn claro" onclick="abrirMiPerfil('seguridad')">
                    <i class="fas fa-key" aria-hidden="true"></i> Cambiar contraseña
                </button>
                <button type="button" class="cop-btn claro" onclick="abrirMiPerfil()">
                    <i class="fas fa-user-gear" aria-hidden="true"></i> Mi cuenta
                </button>
            </div>
        </div>
    </section>

    @if (!$usuario_nit)
        <div class="cop-aviso">
            <i class="fas fa-circle-info" aria-hidden="true"></i>
            <div>
                <b>Tu usuario no está vinculado a un copropietario</b>
                <p>Pídele a la administración que te asocie a tu inmueble para ver y editar tus datos de facturación. Mientras tanto puedes cambiar tu foto y el fondo del sistema.</p>
            </div>
        </div>
    @endif

    <div class="cop-grid {{ $usuario_nit ? '' : 'sin-nit' }}">

        @if ($usuario_nit)
        <div class="cop-col">
            {{-- Datos del copropietario --}}
            <section class="cop-caja" aria-labelledby="cop-t-datos">
                <header class="cop-caja-cab">
                    <span class="cop-caja-ico"><i class="fas fa-id-card" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="cop-t-datos">Datos personales</h3>
                        <p>Así apareces en tus facturas y comunicados de la copropiedad.</p>
                    </div>
                </header>

                <form id="cop-form" class="cop-campos" autocomplete="off" novalidate>
                    <div class="cop-campo">
                        <label for="id_tipo_documento_perfil">Tipo de documento</label>
                        <select name="id_tipo_documento_perfil" id="id_tipo_documento_perfil" class="form-control form-control-sm" required></select>
                    </div>

                    <div class="cop-campo">
                        <label for="numero_documento_perfil">Número de documento</label>
                        <input type="text" inputmode="numeric" class="form-control form-control-sm only-numbers" name="numero_documento_perfil" id="numero_documento_perfil" required maxlength="30">
                    </div>

                    <div class="cop-campo">
                        <label for="primer_nombre_perfil">Primer nombre</label>
                        <input type="text" class="form-control form-control-sm only-lyrics" name="primer_nombre_perfil" id="primer_nombre_perfil" maxlength="60" autocomplete="given-name">
                    </div>

                    <div class="cop-campo">
                        <label for="otros_nombres_perfil">Segundo nombre <small>Opcional</small></label>
                        <input type="text" class="form-control form-control-sm only-lyrics" name="otros_nombres_perfil" id="otros_nombres_perfil" maxlength="60">
                    </div>

                    <div class="cop-campo">
                        <label for="primer_apellido_perfil">Primer apellido</label>
                        <input type="text" class="form-control form-control-sm only-lyrics" name="primer_apellido_perfil" id="primer_apellido_perfil" maxlength="60" autocomplete="family-name">
                    </div>

                    <div class="cop-campo">
                        <label for="segundo_apellido_perfil">Segundo apellido <small>Opcional</small></label>
                        <input type="text" class="form-control form-control-sm only-lyrics" name="segundo_apellido_perfil" id="segundo_apellido_perfil" maxlength="60">
                    </div>

                    <div class="cop-campo todo">
                        <label for="razon_social_perfil">Razón social <small>Solo si eres empresa</small></label>
                        <input type="text" class="form-control form-control-sm" name="razon_social_perfil" id="razon_social_perfil" maxlength="150">
                    </div>

                    <div class="cop-campo">
                        <label for="email_perfil">Correo electrónico</label>
                        <input type="email" class="form-control form-control-sm" name="email_perfil" id="email_perfil" maxlength="120" autocomplete="email">
                    </div>

                    <div class="cop-campo">
                        <label for="telefono_1_perfil">Teléfono</label>
                        <input type="tel" class="form-control form-control-sm" name="telefono_1_perfil" id="telefono_1_perfil" maxlength="30" autocomplete="tel">
                    </div>
                </form>
            </section>

            {{-- Notificaciones de factura --}}
            <section class="cop-caja" aria-labelledby="cop-t-notif">
                <header class="cop-caja-cab">
                    <span class="cop-caja-ico"><i class="fas fa-bell" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="cop-t-notif">Cómo recibes tus facturas</h3>
                        <p>Elige por dónde te llega la cuenta de cobro cada mes.</p>
                    </div>
                </header>

                <div class="cop-opciones">
                    <label class="cop-opcion" for="enviar_notificaciones_mail">
                        <span class="cop-opcion-ico"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                        <span class="cop-opcion-txt"><b>Por correo</b><small>Te llega al correo, con el PDF adjunto.</small></span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="enviar_notificaciones_mail" id="enviar_notificaciones_mail">
                        </span>
                    </label>
                    <label class="cop-opcion" for="enviar_notificaciones_fisica">
                        <span class="cop-opcion-ico"><i class="fas fa-print" aria-hidden="true"></i></span>
                        <span class="cop-opcion-txt"><b>En físico</b><small>La administración te la entrega impresa.</small></span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="enviar_notificaciones_fisica" id="enviar_notificaciones_fisica">
                        </span>
                    </label>
                </div>

                <div class="cop-campos" id="cop-correos-extra">
                    <div class="cop-campo">
                        <label for="email_1_perfil">Otro correo para facturas <small>Opcional</small></label>
                        <input type="email" class="form-control form-control-sm" name="email_1_perfil" id="email_1_perfil" maxlength="120" placeholder="ej: contabilidad@correo.com">
                    </div>
                    <div class="cop-campo">
                        <label for="email_2_perfil">Un correo más <small>Opcional</small></label>
                        <input type="email" class="form-control form-control-sm" name="email_2_perfil" id="email_2_perfil" maxlength="120">
                    </div>
                </div>
            </section>

            <div class="cop-guardar" id="cop-guardar">
                <span class="cop-guardar-estado" id="cop-estado" aria-live="polite"><i class="fas fa-circle-check" aria-hidden="true"></i> Todo está guardado</span>
                <button type="button" class="cop-btn" id="cop-deshacer" hidden>Deshacer</button>
                <button id="updatePerfil" type="button" class="cop-btn principal">
                    <i class="fas fa-floppy-disk" aria-hidden="true"></i> <span>Guardar cambios</span>
                </button>
            </div>
        </div>
        @endif

        <aside class="cop-col">
            @if ($usuario_nit)
            {{-- Inmuebles --}}
            <section class="cop-caja" aria-labelledby="cop-t-inm">
                <header class="cop-caja-cab">
                    <span class="cop-caja-ico"><i class="fas fa-building" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="cop-t-inm">Mis inmuebles</h3>
                        <p>Los inmuebles que tienes en esta copropiedad.</p>
                    </div>
                </header>
                <ul class="cop-inmuebles" id="cop-inmuebles" aria-busy="true">
                    <li class="cop-cargando"></li>
                    <li class="cop-cargando"></li>
                </ul>
            </section>
            @endif

            {{-- Fondo del sistema --}}
            <section class="cop-caja" aria-labelledby="cop-t-fondo">
                <header class="cop-caja-cab">
                    <span class="cop-caja-ico"><i class="fas fa-image" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="cop-t-fondo">Fondo del sistema</h3>
                        <p>La imagen que ves detrás de tus pantallas. Solo la ves tú.</p>
                    </div>
                </header>
                <form id="fondo-imagen-perfil" class="cop-fondo" enctype="multipart/form-data">
                    {{ csrf_field() }}
                    <div class="cop-fondo-prev" id="cop-fondo-prev"></div>
                    <label class="cop-btn">
                        <i class="fas fa-upload" aria-hidden="true"></i> Cambiar fondo
                        <input type="file" name="newFondoSistema" id="newFondoSistema" accept="image/jpeg,image/png,image/webp" class="visually-hidden">
                    </label>
                    <small class="cop-ayuda">JPG, PNG o WEBP de hasta 4 MB. Mejor si es horizontal.</small>
                </form>
            </section>
        </aside>
    </div>
</div>

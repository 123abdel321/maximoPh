{{-- Mi perfil: panel lateral que se abre desde el menú del avatar (mi-perfil.js, estilos en cabecera.css) --}}
<div class="mp-fondo" id="mp-fondo" hidden></div>
<aside class="mp" id="mi-perfil" role="dialog" aria-modal="true" aria-labelledby="mp-nombre" aria-hidden="true" tabindex="-1">
    <button type="button" class="mp-cerrar" id="mp-cerrar" aria-label="Cerrar perfil"><i class="fas fa-times" aria-hidden="true"></i></button>

    {{-- La portada va dentro de la zona con scroll: si no, recorta la foto que se monta sobre ella --}}
    <div class="mp-cuerpo">
        <div class="mp-portada" aria-hidden="true"></div>
        {{-- Quién es --}}
        <section class="mp-quien">
            <div class="mp-foto">
                <div class="mp-avatar" id="mp-avatar"><span id="mp-iniciales"></span></div>
                <label class="mp-foto-cambiar" title="Cambiar foto">
                    <i class="fas fa-camera" aria-hidden="true"></i>
                    <span class="visually-hidden">Cambiar foto</span>
                    <input type="file" id="mp-foto-archivo" accept="image/png,image/jpeg,image/webp" hidden>
                </label>
            </div>
            <h2 class="mp-nombre" id="mp-nombre">Cargando…</h2>
            <p class="mp-correo"><span id="mp-correo"></span> <span class="mp-verificado" id="mp-verificado" hidden title="Correo verificado"><i class="fas fa-circle-check" aria-hidden="true"></i></span></p>
            <div class="mp-sellos">
                <span class="mp-sello rol" id="mp-rol"></span>
                <span class="mp-sello" id="mp-empresa"><i class="fas fa-building" aria-hidden="true"></i> <span></span></span>
            </div>
            <button type="button" class="mp-quitar-foto" id="mp-quitar-foto" hidden>Quitar foto</button>
        </section>

        {{-- Cifras --}}
        <dl class="mp-cifras">
            <div><dt>Empresas</dt><dd id="mp-c-empresas">–</dd></div>
            <div><dt>Menús con acceso</dt><dd id="mp-c-menus">–</dd></div>
            <div><dt>Sesiones abiertas</dt><dd id="mp-c-sesiones">–</dd></div>
        </dl>
        <p class="mp-acceso" id="mp-acceso"></p>

        {{-- Pestañas --}}
        <div class="mp-pestanas" role="tablist" aria-label="Secciones del perfil">
            <button type="button" role="tab" class="activa" aria-selected="true" aria-controls="mp-p-datos" id="mp-t-datos" data-mp-tab="datos"><i class="fas fa-id-card" aria-hidden="true"></i> Datos</button>
            <button type="button" role="tab" aria-selected="false" aria-controls="mp-p-seguridad" id="mp-t-seguridad" data-mp-tab="seguridad" tabindex="-1"><i class="fas fa-shield-halved" aria-hidden="true"></i> Seguridad</button>
            <button type="button" role="tab" aria-selected="false" aria-controls="mp-p-empresas" id="mp-t-empresas" data-mp-tab="empresas" tabindex="-1"><i class="fas fa-building" aria-hidden="true"></i> Empresas</button>
        </div>

        {{-- Datos --}}
        <section class="mp-panel" id="mp-p-datos" role="tabpanel" aria-labelledby="mp-t-datos">
            <div class="mp-ver" id="mp-ver">
                <dl class="mp-lista">
                    <div><dt>Nombre</dt><dd data-mp="firstname"></dd></div>
                    <div><dt>Apellido</dt><dd data-mp="lastname"></dd></div>
                    <div><dt>Usuario</dt><dd data-mp="username"></dd></div>
                    <div><dt>Correo</dt><dd data-mp="email"></dd></div>
                    <div><dt>Teléfono</dt><dd data-mp="telefono"></dd></div>
                    <div><dt>Ciudad</dt><dd data-mp="city"></dd></div>
                    <div class="todo"><dt>Dirección</dt><dd data-mp="address"></dd></div>
                </dl>
                <button type="button" class="mp-btn principal" id="mp-editar"><i class="fas fa-pen" aria-hidden="true"></i> Editar mis datos</button>
            </div>

            <form class="mp-form" id="mp-form" hidden novalidate>
                <div class="mp-grid">
                    <label class="mp-campo"><span>Nombre</span><input name="firstname" maxlength="100" required autocomplete="given-name"></label>
                    <label class="mp-campo"><span>Apellido</span><input name="lastname" maxlength="100" autocomplete="family-name"></label>
                    <label class="mp-campo"><span>Teléfono</span><input name="telefono" maxlength="20" inputmode="tel" autocomplete="tel"></label>
                    <label class="mp-campo"><span>Ciudad</span><input name="city" maxlength="100" autocomplete="address-level2"></label>
                    <label class="mp-campo todo"><span>Dirección</span><input name="address" maxlength="255" autocomplete="street-address"></label>
                </div>
                <p class="mp-pista"><i class="fas fa-circle-info" aria-hidden="true"></i> El correo y el usuario no se cambian aquí: con ellos entras a Máximo PH y a Portafolio ERP.</p>
                <div class="mp-acciones">
                    <button type="button" class="mp-btn" id="mp-cancelar">Cancelar</button>
                    <button type="submit" class="mp-btn principal" id="mp-guardar">Guardar cambios</button>
                </div>
            </form>
        </section>

        {{-- Seguridad --}}
        <section class="mp-panel" id="mp-p-seguridad" role="tabpanel" aria-labelledby="mp-t-seguridad" hidden>
            <form class="mp-form" id="mp-clave" novalidate>
                <h3 class="mp-titulo">Cambiar contraseña</h3>
                <label class="mp-campo"><span>Contraseña actual</span>
                    <span class="mp-ojo"><input type="password" name="actual" autocomplete="current-password" required><button type="button" aria-label="Mostrar contraseña"><i class="fas fa-eye" aria-hidden="true"></i></button></span>
                </label>
                <label class="mp-campo"><span>Nueva contraseña</span>
                    <span class="mp-ojo"><input type="password" name="nueva" autocomplete="new-password" minlength="8" required><button type="button" aria-label="Mostrar contraseña"><i class="fas fa-eye" aria-hidden="true"></i></button></span>
                </label>
                <div class="mp-fuerza" id="mp-fuerza" aria-live="polite"><i></i><i></i><i></i><i></i><small></small></div>
                <label class="mp-campo"><span>Confirma la nueva contraseña</span>
                    <span class="mp-ojo"><input type="password" name="nueva_confirmation" autocomplete="new-password" required><button type="button" aria-label="Mostrar contraseña"><i class="fas fa-eye" aria-hidden="true"></i></button></span>
                </label>
                <p class="mp-pista"><i class="fas fa-circle-info" aria-hidden="true"></i> Al cambiarla cerramos tu sesión en los otros equipos. Aquí sigues conectado.</p>
                <div class="mp-acciones">
                    <button type="submit" class="mp-btn principal" id="mp-clave-guardar">Cambiar contraseña</button>
                </div>
            </form>
            <dl class="mp-lista mp-fechas">
                <div><dt>Miembro desde</dt><dd id="mp-creado"></dd></div>
                <div><dt>Última actualización</dt><dd id="mp-actualizado"></dd></div>
            </dl>
        </section>

        {{-- Empresas --}}
        <section class="mp-panel" id="mp-p-empresas" role="tabpanel" aria-labelledby="mp-t-empresas" hidden>
            <ul class="mp-empresas" id="mp-empresas"></ul>
            <p class="mp-pista" id="mp-empresas-mas" hidden></p>
        </section>
    </div>
</aside>

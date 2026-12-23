<link href="/assets/css/sistema/panel.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />
<style>
    /* Usuario: diseño .pv. Los id los usa usuarios-controller.js: no cambiarlos */
    .uf .modal-header { align-items: flex-start; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--pv-linea); }
    .uf-titulo { display: flex; gap: 12px; align-items: center; min-width: 0; }
    .uf-icono { flex: 0 0 38px; display: grid; place-items: center; width: 38px; height: 38px; border-radius: 9px; background: var(--pv-azul-f); color: var(--pv-azul); font-size: 16px; }
    .uf .modal-title { margin: 0; font-size: 16px; font-weight: 700; color: var(--pv-tinta); }
    .uf-titulo small { display: block; font-size: 12.5px; color: var(--pv-gris); }

    .uf .modal-body { padding: 0; }
    .uf-seccion { padding: 16px 20px; border-bottom: 1px solid var(--pv-linea); }
    .uf-seccion:last-child { border-bottom: 0; }
    .uf-seccion > h6 { display: flex; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 13px; font-weight: 700; color: var(--pv-tinta); }
    .uf-seccion > h6 span { display: grid; place-items: center; width: 20px; height: 20px; border-radius: 50%; background: var(--pv-suave); border: 1px solid var(--pv-linea-2); font-size: 11px; color: var(--pv-gris); }
    .uf-seccion > h6 small { margin-left: auto; font-weight: 500; color: var(--pv-gris); }
    .uf-fila { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .uf-fila + .uf-fila { margin-top: 12px; }
    .uf .pv-campo small { display: block; margin-top: 3px; font-size: 11.5px; color: var(--pv-gris); }
    .uf .pv-campo .invalid-feedback { font-size: 11.5px; }
    .uf .pv-campo .form-control.is-invalid { border-color: var(--pv-mal); }

    /* Datos del copropietario: vienen de su nit, se leen pero no se escriben aquí */
    .uf .uf-lectura .form-control:disabled { background: var(--pv-suave); border-style: dashed; color: var(--pv-tinta); opacity: 1; }
    .uf-nota { display: flex; gap: 8px; align-items: flex-start; margin-bottom: 12px; padding: 9px 12px; border-radius: 8px; background: var(--pv-suave); border: 1px solid var(--pv-linea); font-size: 12.5px; color: var(--pv-gris); }
    .uf-nota i { margin-top: 2px; color: var(--pv-azul); }

    .uf .modal-footer { gap: 8px; padding: 12px 20px; border-top: 1px solid var(--pv-linea); }
    .uf .modal-footer > * { margin: 0; }

    @media (max-width: 575px) {
        .uf-fila { grid-template-columns: 1fr; }
        .uf-seccion { padding: 14px 16px; }
    }
</style>

<div class="modal fade" id="usuariosFormModal" tabindex="-1" role="dialog" aria-labelledby="textUsuariosCreate" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down modal-dialog-scrollable" role="document">
        <div class="modal-content pv uf">

            <div class="modal-header">
                <div class="uf-titulo">
                    <span class="uf-icono"><i class="fas fa-user-shield"></i></span>
                    <div>
                        <h5 class="modal-title" id="textUsuariosCreate">Agregar usuario</h5>
                        <h5 class="modal-title" id="textUsuariosUpdate" style="display: none;">Editar usuario</h5>
                        <small>Quién entra a Máximo, con qué rol y con qué clave.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="usuariosForm" class="modal-body" autocomplete="off" novalidate onsubmit="return false">
                <input type="text" name="id_usuarios_up" id="id_usuarios_up" hidden>

                <!-- 1. QUIÉN ES -->
                <section class="uf-seccion">
                    <h6><span>1</span> Quién es</h6>
                    <div class="uf-fila">
                        <div class="pv-campo">
                            <label for="rol_usuario">Rol</label>
                            <select name="rol_usuario" id="rol_usuario" class="form-control">
                                @if ($usuario_nit->id_rol == 1)
                                    <option value="1">DIOS</option>
                                @endif
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                                @endforeach
                            </select>
                            <small>Define qué puede ver y hacer.</small>
                        </div>

                        <div class="pv-campo" id="div-id_nit_usuario" style="display: none;">
                            <label for="id_nit_usuario">Copropietario o residente</label>
                            <select name="id_nit_usuario" id="id_nit_usuario" class="form-control"></select>
                            <div class="invalid-feedback">Elige a quién pertenece el usuario</div>
                            <small>Búscalo por cédula o nombre.</small>
                        </div>
                    </div>
                </section>

                <!-- 2. ACCESO -->
                <section class="uf-seccion">
                    <h6><span>2</span> Acceso</h6>
                    <div class="uf-fila">
                        <div class="pv-campo">
                            <label for="usuario">Usuario</label>
                            <input type="text" class="form-control" name="usuario" id="usuario" onkeypress="return usuarioNombre(event)" required autocomplete="off">
                            <div class="invalid-feedback">El usuario es requerido</div>
                            <small>Sin espacios. Con él inicia sesión.</small>
                        </div>
                        <div class="pv-campo uf-lectura">
                            <label for="email_usuario">Correo</label>
                            <input type="email" class="form-control" name="email_usuario" id="email_usuario" required disabled>
                            <div class="invalid-feedback">El correo es requerido</div>
                            <small>El del copropietario elegido.</small>
                        </div>
                    </div>
                    <div class="uf-fila">
                        <div class="pv-campo">
                            <label for="password_usuario">Contraseña</label>
                            <input type="password" class="form-control" name="password_usuario" id="password_usuario" autocomplete="new-password" aria-autocomplete="none">
                            <small>Al editar, déjala vacía para no cambiarla.</small>
                        </div>
                        <div class="pv-campo">
                            <label for="password_confirm">Confirmar contraseña</label>
                            <input type="password" class="form-control" name="password_confirm" id="password_confirm" autocomplete="new-password" aria-autocomplete="none" onfocusout="validateUserPassword()">
                            <div class="invalid-feedback" id="password-error-username">Las contraseñas no coinciden</div>
                        </div>
                    </div>
                </section>

                <!-- 3. DATOS DEL COPROPIETARIO (solo lectura) -->
                <section class="uf-seccion uf-lectura">
                    <h6><span>3</span> Datos personales <small>Solo lectura</small></h6>
                    <p class="uf-nota"><i class="fas fa-circle-info"></i><span>Se toman del copropietario o residente. Para cambiarlos, edítalo en Nits.</span></p>
                    <div class="uf-fila">
                        <div class="pv-campo">
                            <label for="firstname_usuario">Nombres</label>
                            <input type="text" class="form-control" name="firstname_usuario" id="firstname_usuario" disabled>
                        </div>
                        <div class="pv-campo">
                            <label for="lastname_usuario">Apellidos</label>
                            <input type="text" class="form-control" name="lastname_usuario" id="lastname_usuario" disabled>
                        </div>
                    </div>
                    <div class="uf-fila">
                        <div class="pv-campo">
                            <label for="telefono_usuario">Teléfono</label>
                            <input type="text" class="form-control" name="telefono_usuario" id="telefono_usuario" disabled>
                        </div>
                        <div class="pv-campo">
                            <label for="address_usuario">Dirección</label>
                            <input type="text" class="form-control" name="address_usuario" id="address_usuario" disabled>
                        </div>
                    </div>
                </section>
            </form>

            <div class="modal-footer">
                <button type="button" class="pv-btn" data-bs-dismiss="modal">Cancelar</button>
                <button id="saveUsuarios" type="button" class="pv-btn principal"><i class="fas fa-check"></i> Guardar usuario</button>
                <button id="updateUsuarios" type="button" class="pv-btn principal"><i class="fas fa-check"></i> Guardar cambios</button>
                <button id="saveUsuariosLoading" type="button" class="pv-btn principal" style="display: none;" disabled><i class="fas fa-spinner fa-spin"></i> Guardando…</button>
            </div>
        </div>
    </div>
</div>

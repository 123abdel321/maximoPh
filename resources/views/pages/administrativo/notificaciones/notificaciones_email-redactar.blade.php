<style>
    .nr .modal-header { align-items: flex-start; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--pv-linea); }
    .nr-titulo { display: flex; gap: 12px; align-items: center; min-width: 0; }
    .nr-icono { flex: 0 0 38px; display: grid; place-items: center; width: 38px; height: 38px; border-radius: 9px; background: var(--pv-azul-f); color: var(--pv-azul); font-size: 17px; }
    .nr[data-canal="whatsapp"] .nr-icono { background: var(--pv-ok-f); color: var(--pv-ok); }
    .nr .modal-title { margin: 0; font-size: 16px; font-weight: 700; color: var(--pv-tinta); }
    .nr-titulo small { display: block; font-size: 12.5px; color: var(--pv-gris); }

    .nr .modal-body { padding: 0; }
    .nr-seccion { padding: 16px 20px; border-bottom: 1px solid var(--pv-linea); }
    .nr-seccion:last-child { border-bottom: 0; }
    .nr-seccion > h6 { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 13px; font-weight: 700; color: var(--pv-tinta); }
    .nr-seccion > h6 span { display: grid; place-items: center; width: 20px; height: 20px; border-radius: 50%; background: var(--pv-suave); border: 1px solid var(--pv-linea-2); font-size: 11px; color: var(--pv-gris); }
    .nr-seccion > h6 small { margin-left: auto; font-weight: 500; color: var(--pv-gris); }
    .nr-fila { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 12px; }
    .nr-fila:first-child { margin-top: 0; }
    .nr .pv-campo small { display: block; margin-top: 3px; font-size: 11.5px; color: var(--pv-gris); }

    /* Para: tres opciones tipo segmento */
    .nr-seg { display: flex; flex-wrap: wrap; gap: 6px; }
    .nr-seg label { position: relative; flex: 1 1 150px; display: flex; gap: 10px; align-items: center; margin: 0; padding: 9px 12px; border: 1px solid var(--pv-linea-2); border-radius: 8px; background: #fff; cursor: pointer; }
    .nr-seg label:hover { background: var(--pv-suave); }
    .nr-seg input { position: absolute; opacity: 0; pointer-events: none; }
    .nr-seg i { width: 16px; text-align: center; color: var(--pv-gris); }
    .nr-seg b { display: block; font-size: 13px; font-weight: 600; color: var(--pv-tinta); }
    .nr-seg em { display: block; font-style: normal; font-size: 11.5px; color: var(--pv-gris); }
    .nr-seg label:has(input:checked) { border-color: var(--pv-azul); background: var(--pv-azul-f); box-shadow: 0 0 0 1px var(--pv-azul) inset; }
    .nr-seg label:has(input:checked) i { color: var(--pv-azul); }
    .nr-seg label:has(input:focus-visible) { outline: 2px solid var(--pv-azul); outline-offset: 2px; }

    /* Alcance: a cuántos les llega */
    .nr-alcance { display: flex; gap: 10px; align-items: flex-start; margin-top: 12px; padding: 10px 12px; border-radius: 8px; background: var(--pv-suave); border: 1px solid var(--pv-linea); font-size: 12.5px; color: var(--pv-gris); }
    .nr-alcance > i { margin-top: 2px; }
    .nr-alcance strong { color: var(--pv-tinta); }
    .nr-alcance.ok { background: var(--pv-ok-f); border-color: #abefc6; }
    .nr-alcance.ok > i { color: var(--pv-ok); }
    .nr-alcance.mal { background: var(--pv-mal-f); border-color: #fecdca; }
    .nr-alcance.mal > i, .nr-alcance.mal strong { color: var(--pv-mal); }
    .nr-alcance ul { margin: 4px 0 0; padding-left: 16px; }

    /* Mensaje */
    .nr #editor-correo { height: 220px; font-size: 14px; }
    .nr .ql-toolbar.ql-snow { border-color: var(--pv-linea-2); border-radius: 7px 7px 0 0; }
    .nr .ql-container.ql-snow { border-color: var(--pv-linea-2); border-radius: 0 0 7px 7px; }
    .nr #whatsapp_mensaje { height: auto; min-height: 130px; resize: vertical; }
    .nr-contador { display: flex; justify-content: space-between; margin-top: 4px; font-size: 11.5px; color: var(--pv-gris); }
    .nr-contador.cerca { color: var(--pv-ojo); }
    .nr-contador.lleno { color: var(--pv-mal); font-weight: 600; }
    .nr-wa { display: grid; grid-template-columns: minmax(0, 1fr) 240px; gap: 14px; }
    .nr-vista { padding: 12px; border-radius: 8px; background: #efeae2; min-height: 130px; }
    .nr-vista > span { display: block; margin-bottom: 6px; font-size: 11px; font-weight: 600; color: #54656f; text-transform: uppercase; letter-spacing: .03em; }
    .nr-burbuja { position: relative; padding: 7px 9px 16px; border-radius: 0 8px 8px 8px; background: #fff; box-shadow: 0 1px .5px #0b141a21; font-size: 13px; color: #111b21; white-space: pre-wrap; word-break: break-word; }
    .nr-burbuja .vacio { color: #8696a0; }
    .nr-burbuja .adjunto { display: flex; gap: 6px; align-items: center; margin-bottom: 6px; padding: 6px 8px; border-radius: 6px; background: #f5f6f6; font-size: 12px; color: #54656f; }
    .nr-burbuja .adjunto i { color: var(--pv-mal); }
    .nr-burbuja time { position: absolute; right: 8px; bottom: 3px; font-size: 10.5px; color: #8696a0; }

    /* Adjunto */
    .nr #contenedor_archivos .filepond--root { margin: 0; }
    .nr #contenedor_archivos .filepond--panel-root { background: var(--pv-suave); border: 1px dashed var(--pv-linea-2); }

    /* Pie */
    .nr .modal-footer { gap: 8px; padding: 12px 20px; border-top: 1px solid var(--pv-linea); }
    .nr .modal-footer > * { margin: 0; }
    .nr-saldo { margin-right: auto !important; font-size: 12.5px; color: var(--pv-gris); }
    .nr-saldo.mal { color: var(--pv-mal); font-weight: 600; }
    .nr-saldo a { font-weight: 600; cursor: pointer; }

    .nr [data-solo] { display: none; }
    .nr[data-canal="email"] [data-solo="email"], .nr[data-canal="whatsapp"] [data-solo="whatsapp"] { display: block; }
    .nr[data-canal="email"] .nr-fila[data-solo="email"], .nr[data-canal="whatsapp"] .nr-fila[data-solo="whatsapp"] { display: flex; }
    .nr[data-canal="whatsapp"] .nr-wa[data-solo="whatsapp"] { display: grid; }
    .nr .modal-footer .pv-btn[data-solo] { display: none; }
    .nr[data-canal="email"] .pv-btn[data-solo="email"], .nr[data-canal="whatsapp"] .pv-btn[data-solo="whatsapp"] { display: inline-flex; }

    .nr #sendEmailRedactadoLoading { display: none; }
    .nr.enviando .modal-footer .pv-btn[data-solo], .nr.enviando #redactarPrueba { display: none; }

    /* Ventana de la prueba */
    .nr-prueba { text-align: left; font-size: 13.5px; color: #475467; }
    .nr-prueba p { margin: 0 0 12px; }
    .nr-prueba label { display: block; margin: 10px 0 4px; font-size: 12.5px; font-weight: 600; color: #101828; }
    .nr-prueba input, .nr-prueba select { width: 100%; height: 38px; padding: 6px 10px; border: 1px solid #d0d5dd; border-radius: 7px; font-size: 14px; }
    .nr-prueba small { display: block; margin-top: 10px; font-size: 12px; color: #667085; }
    .nr.enviando #sendEmailRedactadoLoading { display: inline-flex; }

    @media (max-width: 767px) {
        .nr-wa { grid-template-columns: 1fr; }
        .nr-seccion { padding: 14px 16px; }
        .nr-saldo { flex: 1 1 100%; }
    }
</style>

<!-- REDACTAR: un mismo modal para correo y WhatsApp -->
<div class="modal fade" id="notificacionesEmailRedactarModal" tabindex="-1" role="dialog" aria-labelledby="textNotificacionesRedactar" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down modal-dialog-scrollable" role="document">
        <div class="modal-content pv nr" data-canal="email">

            <div class="modal-header">
                <div class="nr-titulo">
                    <span class="nr-icono"><i class="fas fa-envelope" id="redactarIcono"></i></span>
                    <div>
                        <h5 class="modal-title" id="textNotificacionesRedactar">Redactar correo</h5>
                        <small>Llega a los copropietarios y residentes que tienen inmueble o cuota extra.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="form-notificaciones-email" class="modal-body" novalidate onsubmit="return false">

                <!-- 1. PARA -->
                <section class="nr-seccion">
                    <h6><span>1</span> Para</h6>

                    <div class="nr-seg" role="radiogroup" aria-label="Para quién es el mensaje">
                        <label>
                            <input type="radio" name="redactar_para" value="todos" checked>
                            <i class="fas fa-users"></i>
                            <div><b>Todos</b><em>Con inmueble o cuota extra</em></div>
                        </label>
                        <label>
                            <input type="radio" name="redactar_para" value="zona">
                            <i class="fas fa-layer-group"></i>
                            <div><b>Una zona</b><em>Torre, bloque o etapa</em></div>
                        </label>
                        <label>
                            <input type="radio" name="redactar_para" value="persona">
                            <i class="fas fa-user"></i>
                            <div><b>Una persona</b><em>Un copropietario</em></div>
                        </label>
                    </div>

                    <div class="nr-fila">
                        <div class="pv-campo" id="redactarCampoZona" hidden>
                            <label for="id_zona_redactar_email">Zona</label>
                            <select class="form-control" name="id_zona_redactar_email" id="id_zona_redactar_email">
                                <option value="">Seleccionar</option>
                            </select>
                        </div>
                        <div class="pv-campo" id="redactarCampoPersona" hidden>
                            <label for="id_nit_redactar_email">Copropietario o residente</label>
                            <select class="form-control" name="id_nit_redactar_email" id="id_nit_redactar_email">
                                <option value="">Seleccionar</option>
                            </select>
                        </div>
                    </div>

                    <div class="nr-alcance" id="redactarAlcance" aria-live="polite">
                        <i class="fas fa-spinner fa-spin"></i><div>Contando destinatarios…</div>
                    </div>

                    <div class="nr-fila">
                        <div class="pv-campo" id="input_correos_adicionales_email" data-solo="email">
                            <label for="correos_adicionales_email">Copia a otros correos <span class="pv-gris">(opcional)</span></label>
                            <input type="text" class="form-control" name="correos_adicionales_email" id="correos_adicionales_email" placeholder="administracion@conjunto.com, revisor@correo.com" autocomplete="off">
                            <small>Sepáralos con coma. También gastan saldo.</small>
                        </div>
                        <div class="pv-campo" id="input_whatsapp_adicionales_email" data-solo="whatsapp">
                            <label for="whatsapp_adicionales_email">Otros números <span class="pv-gris">(opcional)</span></label>
                            <input type="text" class="form-control" name="whatsapp_adicionales_email" id="whatsapp_adicionales_email" placeholder="3001234567, 3109876543" autocomplete="off">
                            <small>Sepáralos con coma. También gastan saldo.</small>
                        </div>
                    </div>
                </section>

                <!-- 2. MENSAJE -->
                <section class="nr-seccion">
                    <h6><span>2</span> Mensaje</h6>

                    <div data-solo="email">
                        <div class="nr-fila">
                            <div class="pv-campo" id="input_asunto_email">
                                <label for="asunto_email">Asunto</label>
                                <input type="text" class="form-control" name="asunto_email" id="asunto_email" maxlength="150" placeholder="Ej.: Corte de agua el sábado 14" autocomplete="off">
                            </div>
                        </div>
                        <div class="pv-campo mt-3" id="input_mensaje_email">
                            <label>Contenido</label>
                            <div id="editor-correo"></div>
                        </div>
                    </div>

                    <div data-solo="whatsapp">
                        <div class="pv-campo" id="div_tipo_envio_whatsapp">
                            <label>Tipo de mensaje</label>
                            <div class="nr-seg" role="radiogroup" aria-label="Tipo de mensaje de WhatsApp">
                                <label>
                                    <input type="radio" name="tipo_envio_whatsapp" value="general_text" checked>
                                    <i class="fas fa-comment"></i>
                                    <div><b>Solo texto</b><em>Un mensaje escrito</em></div>
                                </label>
                                <label>
                                    <input type="radio" name="tipo_envio_whatsapp" value="general_media">
                                    <i class="fas fa-file-pdf"></i>
                                    <div><b>Texto con PDF</b><em>Circular, acta o reglamento</em></div>
                                </label>
                            </div>
                        </div>

                        <div class="nr-wa mt-3" id="input_mensaje_whatsapp" data-solo="whatsapp">
                            <div class="pv-campo">
                                <label for="whatsapp_mensaje">Texto</label>
                                <textarea class="form-control" id="whatsapp_mensaje" rows="6" maxlength="1000" placeholder="Escribe el mensaje que llegará por WhatsApp"></textarea>
                                <div class="nr-contador" id="contador_whatsapp_caja">
                                    <span>Escribe sin enlaces acortados para que no lo marquen como spam.</span>
                                    <span id="contador_whatsapp">0 / 1000</span>
                                </div>
                            </div>
                            <div class="nr-vista" aria-hidden="true">
                                <span>Así se verá</span>
                                <div class="nr-burbuja" id="redactarVistaWhatsapp"><span class="vacio">Tu mensaje aparecerá aquí</span></div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 3. ADJUNTO -->
                <section class="nr-seccion" id="contenedor_archivos">
                    <h6><span>3</span> <b id="redactarAdjuntoTitulo">Adjunto</b> <small id="redactarAdjuntoNota">Opcional · un archivo</small></h6>
                    <input type="file" class="filepond" id="email-files" name="documentos[]">
                </section>
            </form>

            <div class="modal-footer">
                <span class="nr-saldo" id="redactarSaldo"></span>
                <button type="button" class="pv-btn" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="redactarPrueba" class="pv-btn" data-email="{{ auth()->user()->email ?? '' }}" title="Te llegan a ti, cada uno con los datos de un copropietario"><i class="fas fa-flask"></i> Enviarme una prueba</button>
                <button type="button" id="sendEmailRedactado" class="pv-btn principal" data-solo="email"><i class="fas fa-paper-plane"></i> <span>Enviar correo</span></button>
                <button type="button" id="sendWhatsappRedactado" class="pv-btn principal" data-solo="whatsapp"><i class="fab fa-whatsapp"></i> <span>Enviar WhatsApp</span></button>
                <button type="button" id="sendEmailRedactadoLoading" class="pv-btn principal" disabled><i class="fas fa-spinner fa-spin"></i> Enviando…</button>
            </div>
        </div>
    </div>
</div>

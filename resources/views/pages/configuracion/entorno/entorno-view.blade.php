<link href="/assets/css/sistema/entorno.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />

{{-- Los id y name de los campos no cambian: entorno-controller.js los carga y los guarda --}}
<form id="entornoForm" class="en" onsubmit="return false;">

    <header class="en-cabeza">
        <span class="en-cabeza-ico" aria-hidden="true"><i class="fas fa-sliders"></i></span>
        <div class="en-cabeza-texto">
            <small>Configuración</small>
            <h2>Entorno de la copropiedad</h2>
            <p>Cómo se factura, se cobra y se contabiliza. Los cambios aplican para todos los usuarios.</p>
        </div>
    </header>

    <div class="en-cuerpo">

        <ul class="nav en-nav" id="myTab" role="tablist" aria-orientation="vertical">
            <li class="en-nav-sep" aria-hidden="true">Facturación</li>
            <li role="presentation"><button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#en_general" type="button" role="tab" aria-controls="en_general" aria-selected="true"><i class="fas fa-building" aria-hidden="true"></i> Copropiedad</button></li>
            <li role="presentation"><button class="nav-link" id="facturacion-tab" data-bs-toggle="tab" data-bs-target="#en_facturacion" type="button" role="tab" aria-controls="en_facturacion" aria-selected="false"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Facturación</button></li>
            <li role="presentation"><button class="nav-link" id="descuentos-tab" data-bs-toggle="tab" data-bs-target="#en_descuentos" type="button" role="tab" aria-controls="en_descuentos" aria-selected="false"><i class="fas fa-percent" aria-hidden="true"></i> Pronto pago e intereses</button></li>
            <li role="presentation"><button class="nav-link" id="pdf-tab" data-bs-toggle="tab" data-bs-target="#en_pdf" type="button" role="tab" aria-controls="en_pdf" aria-selected="false"><i class="fas fa-file-pdf" aria-hidden="true"></i> Cuenta de cobro (PDF)</button></li>
            <li role="presentation"><button class="nav-link" id="causacion-tab" data-bs-toggle="tab" data-bs-target="#en_causacion" type="button" role="tab" aria-controls="en_causacion" aria-selected="false"><i class="fas fa-calendar-check" aria-hidden="true"></i> Causación e inmuebles</button></li>
            <li role="presentation"><button class="nav-link" id="cuentas-tab" data-bs-toggle="tab" data-bs-target="#en_cuentas" type="button" role="tab" aria-controls="en_cuentas" aria-selected="false"><i class="fas fa-sitemap" aria-hidden="true"></i> Cuentas contables</button></li>

            <li class="en-nav-sep" aria-hidden="true">Copropietarios</li>
            <li role="presentation"><button class="nav-link" id="pasarela-tab" data-bs-toggle="tab" data-bs-target="#en_pasarela" type="button" role="tab" aria-controls="en_pasarela" aria-selected="false"><i class="fas fa-credit-card" aria-hidden="true"></i> Pasarela de pago</button></li>
            <li role="presentation"><button class="nav-link" id="terminos-tab" data-bs-toggle="tab" data-bs-target="#en_terminos" type="button" role="tab" aria-controls="en_terminos" aria-selected="false"><i class="fas fa-file-contract" aria-hidden="true"></i> Términos y condiciones</button></li>
            <li role="presentation"><button class="nav-link" id="pazysalvo-tab" data-bs-toggle="tab" data-bs-target="#en_pazysalvo" type="button" role="tab" aria-controls="en_pazysalvo" aria-selected="false"><i class="fas fa-file-circle-check" aria-hidden="true"></i> Paz y salvo</button></li>
            <li role="presentation"><button class="nav-link" id="notificaciones-tab" data-bs-toggle="tab" data-bs-target="#en_notificaciones" type="button" role="tab" aria-controls="en_notificaciones" aria-selected="false"><i class="fas fa-bell" aria-hidden="true"></i> Notificaciones</button></li>
        </ul>

        <div class="tab-content" id="myTabContent">

            {{-- ================= COPROPIEDAD ================= --}}
            <div class="tab-pane fade show active" id="en_general" role="tabpanel" aria-labelledby="home-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-building" aria-hidden="true"></i>
                        <div><h3>Copropiedad</h3><p>Datos base para repartir la administración entre los inmuebles.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos">
                            <div class="en-campo">
                                <label for="area_total_m2">Área total</label>
                                <div class="en-sufijo">
                                    <input type="text" data-type="currency" class="form-control text-align-right" name="area_total_m2" id="area_total_m2">
                                    <span>m²</span>
                                </div>
                            </div>
                            <div class="en-campo">
                                <label for="numero_total_unidades">Número total de unidades</label>
                                <input type="text" data-type="currency" class="form-control text-align-right" name="numero_total_unidades" id="numero_total_unidades">
                            </div>
                            <div class="en-campo">
                                <label for="valor_total_presupuesto_year_actual">Presupuesto total del año</label>
                                <div class="en-sufijo">
                                    <input type="text" data-type="currency" class="form-control text-align-right" name="valor_total_presupuesto_year_actual" id="valor_total_presupuesto_year_actual">
                                    <span>$</span>
                                </div>
                            </div>
                            <div class="en-campo">
                                <label for="id_nit_por_defecto">Tercero por defecto</label>
                                <select name="id_nit_por_defecto" id="id_nit_por_defecto" class="form-control"></select>
                            </div>
                        </div>

                        <div class="en-opciones" style="margin-top: 16px;">
                            <label class="en-opcion" for="colegios_maximo">
                                <span class="en-opcion-texto"><b>Colegios</b><small>Cada inmueble lleva su valor fijo, sin coeficiente por área.</small></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="colegios_maximo" id="colegios_maximo">
                            </label>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= FACTURACIÓN ================= --}}
            <div class="tab-pane fade" id="en_facturacion" role="tabpanel" aria-labelledby="facturacion-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
                        <div><h3>Facturación</h3><p>El periodo que se factura y cómo se identifican las cuentas de cobro.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos dos">
                            <div class="en-campo">
                                <label for="periodo_facturacion">Periodo de facturación</label>
                                <input type="date" class="form-control" name="periodo_facturacion" id="periodo_facturacion">
                            </div>
                            <div class="en-campo">
                                <label for="documento_referencia_agrupado">Documento de referencia agrupado por</label>
                                <select class="form-control" name="documento_referencia_agrupado" id="documento_referencia_agrupado">
                                    <option value="0">AÑO-MES_CANTIDAD INMUEBLES</option>
                                    <option value="1">NOMBRE INMUEBLE-NOMBRE ZONA</option>
                                    <option value="2">(NOMBRE INMUEBLE)(NOMBRE ZONA)-AÑO-MES</option>
                                    <option value="3">(NOMBRE ZONA)(NOMBRE INMUEBLE)-AÑO-MES</option>
                                </select>
                            </div>
                            <div class="en-campo">
                                <label for="id_concepto_pago_none">Concepto para pagos sin identificar</label>
                                <select name="id_concepto_pago_none" id="id_concepto_pago_none" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_forma_pago_comprobante">Forma de pago de los comprobantes adjuntos</label>
                                <select name="id_forma_pago_comprobante" id="id_forma_pago_comprobante" class="form-control"></select>
                                <span class="en-ayuda">Sin ella, los copropietarios no pueden adjuntar comprobantes en su estado de cuenta.</span>
                            </div>
                        </div>

                        <div class="en-opciones" style="margin-top: 16px;">
                            <label class="en-opcion" for="validacion_estricta">
                                <span class="en-opcion-texto"><b>Validar facturación estricta</b></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="validacion_estricta" id="validacion_estricta">
                            </label>
                            <label class="en-opcion" for="detallar_facturas">
                                <span class="en-opcion-texto"><b>Detallar facturas</b></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="detallar_facturas" id="detallar_facturas">
                            </label>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= PRONTO PAGO E INTERESES ================= --}}
            <div class="tab-pane fade" id="en_descuentos" role="tabpanel" aria-labelledby="descuentos-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-bolt" aria-hidden="true"></i>
                        <div><h3>Pronto pago</h3><p>El descuento para quien paga en los primeros días del mes.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos">
                            <div class="en-campo">
                                <label for="dias_pronto_pago">Días de pronto pago</label>
                                <div class="en-sufijo">
                                    <input type="number" min="0" max="30" class="form-control text-align-right" name="dias_pronto_pago" id="dias_pronto_pago">
                                    <span>días</span>
                                </div>
                                <span class="en-ayuda">Máximo 30 días.</span>
                            </div>
                            <div class="en-campo">
                                <label for="redondeo_pronto_pago">Redondeo del pronto pago</label>
                                <input type="text" class="form-control text-align-right" name="redondeo_pronto_pago" id="redondeo_pronto_pago">
                            </div>
                        </div>
                        <div class="en-opciones" style="margin-top: 16px;">
                            <label class="en-opcion" for="descuento_pago_parcial">
                                <span class="en-opcion-texto"><b>Descuento en pago parcial</b><small>Si paga solo una parte dentro de los días, recibe el descuento en proporción a lo que pagó.</small></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="descuento_pago_parcial" id="descuento_pago_parcial">
                            </label>
                        </div>
                    </div>
                </section>

                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-chart-line" aria-hidden="true"></i>
                        <div><h3>Intereses de mora</h3><p>Lo que se cobra sobre el saldo vencido.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos">
                            <div class="en-campo">
                                <label for="porcentaje_intereses_mora">Porcentaje de intereses de mora</label>
                                <div class="en-sufijo">
                                    <input type="text" data-type="currency" class="form-control text-align-right" name="porcentaje_intereses_mora" id="porcentaje_intereses_mora">
                                    <span>%</span>
                                </div>
                            </div>
                            <div class="en-campo">
                                <label for="redondeo_intereses">Redondeo de intereses</label>
                                <input type="text" class="form-control text-align-right" name="redondeo_intereses" id="redondeo_intereses">
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= CUENTA DE COBRO (PDF) ================= --}}
            <div class="tab-pane fade" id="en_pdf" role="tabpanel" aria-labelledby="pdf-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-file-pdf" aria-hidden="true"></i>
                        <div><h3>Diseño de la cuenta de cobro</h3><p>El PDF que reciben y descargan los copropietarios.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        {{-- El select sigue siendo el que se guarda; las tarjetas solo lo cambian --}}
                        <select name="desing_factura_pdf" id="desing_factura_pdf" class="visually-hidden" tabindex="-1" aria-hidden="true">
                            <option value="facturacion.facturaciones">Versión 1</option>
                            <option value="facturacion.facturaciones_v2">Versión 2</option>
                        </select>
                        <div class="en-disenos" role="radiogroup" aria-label="Diseño de la cuenta de cobro">
                            <button type="button" class="en-diseno" data-diseno="facturacion.facturaciones" role="radio" aria-checked="false">
                                <span class="en-diseno-muestra" aria-hidden="true">
                                    <i style="left:10px;top:10px;width:46px;height:12px;background:#98a2b3;"></i>
                                    <i style="right:10px;top:10px;width:60px;height:8px;"></i>
                                    <i style="left:10px;right:10px;top:32px;height:10px;background:#cbd5e1;"></i>
                                    <i style="left:10px;right:10px;top:48px;height:6px;"></i>
                                    <i style="left:10px;right:10px;top:58px;height:6px;"></i>
                                    <i style="left:10px;right:10px;top:68px;height:6px;"></i>
                                    <i style="right:10px;bottom:8px;width:70px;height:10px;background:#98a2b3;"></i>
                                </span>
                                <span class="en-diseno-cabeza"><b>Versión 1</b><span class="en-diseno-marca">En uso</span></span>
                                <small>El diseño clásico.</small>
                            </button>
                            <button type="button" class="en-diseno" data-diseno="facturacion.facturaciones_v2" role="radio" aria-checked="false">
                                <span class="en-diseno-muestra" aria-hidden="true">
                                    <i style="left:0;right:0;top:0;height:4px;border-radius:0;background:linear-gradient(90deg,#0b1f3a 62%,#1d4ed8 62% 88%,#0ea5e9 88%);"></i>
                                    <i style="left:10px;top:12px;width:50px;height:10px;background:#0b1f3a;"></i>
                                    <i style="right:10px;top:12px;width:40px;height:10px;background:#1d4ed8;"></i>
                                    <i style="left:10px;top:30px;width:54%;height:26px;background:#f2f4f7;"></i>
                                    <i style="right:10px;top:30px;width:34%;height:26px;background:#0b1f3a;"></i>
                                    <i style="left:10px;right:10px;top:62px;height:6px;background:#eef3ff;"></i>
                                    <i style="left:10px;right:10px;top:71px;height:5px;"></i>
                                    <i style="left:10px;right:10px;top:79px;height:6px;background:#0b1f3a;"></i>
                                </span>
                                <span class="en-diseno-cabeza"><b>Versión 2</b><span class="en-diseno-marca">En uso</span></span>
                                <small>Moderno: total y descuento por pronto pago destacados, y QR para pagar.</small>
                            </button>
                        </div>

                        <div class="en-pdf-ajustes">
                            <div class="en-campo">
                                <label for="factura_pdf_letra">Tamaño de letra</label>
                                <div class="en-letras" role="radiogroup" aria-label="Tamaño de letra">
                                    <button type="button" class="en-letra" data-letra="1" role="radio" aria-checked="false"><span style="font-size: 13px;">Aa</span><small>Normal</small></button>
                                    <button type="button" class="en-letra" data-letra="1.15" role="radio" aria-checked="false"><span style="font-size: 15px;">Aa</span><small>Grande</small></button>
                                    <button type="button" class="en-letra" data-letra="1.3" role="radio" aria-checked="false"><span style="font-size: 17px;">Aa</span><small>Más grande</small></button>
                                    <button type="button" class="en-letra" data-letra="1.45" role="radio" aria-checked="false"><span style="font-size: 19px;">Aa</span><small>Muy grande</small></button>
                                </div>
                                {{-- Lo que se guarda; los botones de arriba solo lo cambian --}}
                                <select name="factura_pdf_letra" id="factura_pdf_letra" class="visually-hidden" tabindex="-1" aria-hidden="true">
                                    <option value="1">Normal</option>
                                    <option value="1.15" selected>Grande</option>
                                    <option value="1.3">Más grande</option>
                                    <option value="1.45">Muy grande</option>
                                </select>
                                <span class="en-ayuda">Aplica al diseño versión 2. «Grande» es el recomendado. Con «Muy grande» la cuenta suele ocupar dos hojas.</span>
                            </div>
                            <div class="en-ejemplo">
                                <button type="button" class="en-btn-sec" id="en_ver_ejemplo"><i class="fas fa-eye" aria-hidden="true"></i> Ver ejemplo</button>
                                <span class="en-ayuda">Abre una cuenta de cobro de prueba con el diseño, el tamaño y los textos que tienes en pantalla, sin guardar.</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-align-left" aria-hidden="true"></i>
                        <div><h3>Textos e imagen del PDF</h3><p>Cómo pagar, los datos bancarios y el QR.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos dos">
                            <div class="en-campo">
                                <label for="factura_texto1">Texto 1: cómo pagar</label>
                                <textarea class="form-control" name="factura_texto1" id="factura_texto1" rows="3"></textarea>
                                <span class="en-ayuda">En la versión 2, si incluye un saludo («feliz navidad», «próspero año»…), sale debajo de la imagen.</span>
                            </div>
                            <div class="en-campo">
                                <label for="factura_texto2">Texto 2: datos bancarios</label>
                                <textarea class="form-control" name="factura_texto2" id="factura_texto2" rows="3"></textarea>
                                <span class="en-ayuda">En la versión 2 sale resaltado y los números de cuenta en negrita.</span>
                            </div>
                            <div class="en-campo ancho">
                                <span class="form-control-label" style="color:#344054;font-size:12.5px;font-weight:600;">QR o imagen de la cuenta de cobro</span>
                                <label class="en-imagen" for="qr_facturas_nueva">
                                    <img id="preview_qr_facturas" src="/img/add-imagen.png" alt="QR actual">
                                    <img id="qr_facturas" src="" alt="QR nuevo" style="display: none;">
                                    <span class="en-imagen-texto"><b>Toca para cambiar la imagen</b><small>Un QR de pago o una imagen de temporada. JPG o PNG.</small></span>
                                </label>
                                <input type="file" name="qr_facturas_nueva" id="qr_facturas_nueva" accept="image/*" onchange="readURLQrFactura(this);" style="display: none" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= CAUSACIÓN E INMUEBLES ================= --}}
            <div class="tab-pane fade" id="en_causacion" role="tabpanel" aria-labelledby="causacion-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-calendar-check" aria-hidden="true"></i>
                        <div><h3>Causación mensual</h3><p>Cómo se generan las cuentas de cobro de cada mes.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-opciones">
                            <label class="en-opcion" for="causacion_mensual_rapida">
                                <span class="en-opcion-texto"><b>Causación mensual rápida</b></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="causacion_mensual_rapida" id="causacion_mensual_rapida">
                            </label>
                            <label class="en-opcion" for="recausar_meses">
                                <span class="en-opcion-texto"><b>Recausar meses</b><small>Vuelve a causar el periodo sin pedir confirmación, aunque ya tenga cuentas de cobro.</small></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="recausar_meses" id="recausar_meses">
                            </label>
                            <label class="en-opcion" for="validar_fecha_entrega_causacion">
                                <span class="en-opcion-texto"><b>Validar fecha de entrega en la causación</b></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="validar_fecha_entrega_causacion" id="validar_fecha_entrega_causacion">
                            </label>
                        </div>
                    </div>
                </section>

                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-house-user" aria-hidden="true"></i>
                        <div><h3>Inmuebles</h3><p>Qué se puede editar a mano en cada inmueble.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-opciones">
                            <label class="en-opcion" for="editar_valor_admon_inmueble">
                                <span class="en-opcion-texto"><b>Editar valor de los inmuebles</b></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="editar_valor_admon_inmueble" id="editar_valor_admon_inmueble">
                            </label>
                            <label class="en-opcion" for="editar_coheficiente_admon_inmueble">
                                <span class="en-opcion-texto"><b>Editar coeficiente de los inmuebles</b></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="editar_coheficiente_admon_inmueble" id="editar_coheficiente_admon_inmueble">
                            </label>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= CUENTAS CONTABLES ================= --}}
            <div class="tab-pane fade" id="en_cuentas" role="tabpanel" aria-labelledby="cuentas-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-sitemap" aria-hidden="true"></i>
                        <div><h3>Cuentas contables</h3><p>Dónde registra Portafolio ERP cada movimiento.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos dos">
                            <div class="en-campo">
                                <label for="id_cuenta_ingreso_entorno">Cuenta de ingreso</label>
                                <select name="id_cuenta_ingreso_entorno" id="id_cuenta_ingreso_entorno" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_cuenta_anticipos_entorno">Cuenta de anticipos</label>
                                <select name="id_cuenta_anticipos_entorno" id="id_cuenta_anticipos_entorno" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_cuenta_intereses_entorno">Cuenta de intereses</label>
                                <select name="id_cuenta_intereses_entorno" id="id_cuenta_intereses_entorno" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_cuenta_ingreso_intereses_entorno">Cuenta de ingreso de intereses</label>
                                <select name="id_cuenta_ingreso_intereses_entorno" id="id_cuenta_ingreso_intereses_entorno" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_cuenta_ingreso_pagos_entorno">Cuenta de ingreso de pagos</label>
                                <select name="id_cuenta_ingreso_pagos_entorno" id="id_cuenta_ingreso_pagos_entorno" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_cuenta_ingreso_pasarela_entorno">Cuenta de ingreso de la pasarela</label>
                                <select name="id_cuenta_ingreso_pasarela_entorno" id="id_cuenta_ingreso_pasarela_entorno" class="form-control"></select>
                            </div>
                            <div class="en-campo">
                                <label for="id_cuenta_ingreso_recibos_caja">Cuenta de ingreso de comprobantes adjuntos</label>
                                <select name="id_cuenta_ingreso_recibos_caja" id="id_cuenta_ingreso_recibos_caja" class="form-control"></select>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= PASARELA ================= --}}
            <div class="tab-pane fade" id="en_pasarela" role="tabpanel" aria-labelledby="pasarela-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-credit-card" aria-hidden="true"></i>
                        <div><h3>Pasarela de pago</h3><p>Con los cuatro datos completos, los copropietarios ven el botón «Pagar en línea».</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <img class="en-marca-pasarela" src="https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/iconos_sistema/placetopay.png" alt="PlacetoPay">
                        <div class="en-campos dos">
                            <div class="en-campo">
                                <label for="placetopay_url">URL base</label>
                                <input type="text" class="form-control" name="placetopay_url" id="placetopay_url" autocomplete="off">
                            </div>
                            <div class="en-campo">
                                <label for="placetopay_login">Login key</label>
                                <input type="text" class="form-control" name="placetopay_login" id="placetopay_login" autocomplete="off">
                            </div>
                            <div class="en-campo">
                                <label for="placetopay_trankey">Secret key</label>
                                <input type="text" class="form-control" name="placetopay_trankey" id="placetopay_trankey" autocomplete="off" spellcheck="false">
                            </div>
                            <div class="en-campo">
                                <label for="placetopay_forma_pago">Forma de pago</label>
                                <select name="placetopay_forma_pago" id="placetopay_forma_pago" class="form-control"></select>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= TÉRMINOS ================= --}}
            <div class="tab-pane fade" id="en_terminos" role="tabpanel" aria-labelledby="terminos-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-file-contract" aria-hidden="true"></i>
                        <div><h3>Términos y condiciones</h3><p>El texto que aceptan los copropietarios.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos dos">
                            <div class="en-campo ancho">
                                <label for="terminos_condiciones">Términos y condiciones</label>
                                <textarea class="form-control" id="terminos_condiciones" rows="8"></textarea>
                            </div>
                        </div>
                        <div class="en-opciones" style="margin-top: 14px;">
                            <label class="en-opcion" for="aceptar_terminos">
                                <span class="en-opcion-texto"><b>Obligatorio aceptar los términos</b><small>No pueden seguir sin aceptarlos.</small></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="aceptar_terminos" id="aceptar_terminos">
                            </label>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= PAZ Y SALVO ================= --}}
            <div class="tab-pane fade" id="en_pazysalvo" role="tabpanel" aria-labelledby="pazysalvo-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-file-circle-check" aria-hidden="true"></i>
                        <div><h3>Paz y salvo</h3><p>Quién firma el documento y cómo se identifica al copropietario.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div class="en-campos dos">
                            <div class="en-campo">
                                <label for="nombre_administrador">Nombre del administrador</label>
                                <input type="text" class="form-control" name="nombre_administrador" id="nombre_administrador">
                            </div>
                            <div class="en-campo">
                                <label for="referencia_paz_salvo">Referencia</label>
                                <select class="form-control" name="referencia_paz_salvo" id="referencia_paz_salvo">
                                    <option value="0">Cédula - Nombre</option>
                                    <option value="1">Zona - Inmueble</option>
                                </select>
                            </div>
                            <div class="en-campo ancho">
                                <span class="form-control-label" style="color:#344054;font-size:12.5px;font-weight:600;">Firma digital</span>
                                <label class="en-imagen" for="firma_digital_paz_salvo_nueva">
                                    <img id="preview_firma_digital_paz_salvo" src="/img/add-imagen.png" alt="Firma actual">
                                    <img id="firma_digital_paz_salvo" src="" alt="Firma nueva" style="display: none;">
                                    <span class="en-imagen-texto"><b>Toca para cambiar la firma</b><small>Mejor en PNG con fondo transparente.</small></span>
                                </label>
                                <input type="file" name="firma_digital_paz_salvo_nueva" id="firma_digital_paz_salvo_nueva" accept="image/*" onchange="readURLFirmaDigitalNueva(this);" style="display: none" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= NOTIFICACIONES ================= --}}
            <div class="tab-pane fade" id="en_notificaciones" role="tabpanel" aria-labelledby="notificaciones-tab">
                <section class="en-seccion">
                    <div class="en-seccion-cabeza">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                        <div><h3>Canales de comunicación</h3><p>WhatsApp y correo para enviar avisos a los copropietarios.</p></div>
                    </div>
                    <div class="en-seccion-cuerpo">
                        <div id="div-canales-eco" class="row">
                            <div class="row" id="contenedor-canales">
                                <div class="col-12 text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                    <p class="text-sm mt-2 text-secondary">Obteniendo credenciales...</p>
                                </div>
                            </div>
                        </div>

                        <div id="div-token-eco" class="py-2" style="display: none;">
                            <div class="row justify-content-center">
                                <div class="col-lg-6 col-md-8">
                                    <div class="card shadow-sm text-center p-3 border-radius-xl">
                                        <div class="icon icon-shape icon-md bg-gradient-primary shadow mx-auto mb-2 border-radius-md">
                                            <i class="fas fa-key text-white opacity-10" style="font-size: 1rem;"></i>
                                        </div>
                                        <h6 class="font-weight-bolder mb-1">Autenticación requerida</h6>
                                        <p class="text-secondary text-xs mb-3 px-2">Genera un token de acceso para configurar WhatsApp y correo.</p>
                                        <div id="btn-container-token">
                                            <button type="button" class="btn btn-sm bg-gradient-dark mb-0 w-100" onclick="generarTokenEco()">
                                                <i class="fas fa-sync-alt me-1"></i> Generar token
                                            </button>
                                        </div>
                                        <div id="spinner-token" style="display: none;">
                                            <div class="spinner-border spinner-border-sm text-primary mt-2" role="status"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

        </div>
    </div>

    <div class="en-guardar">
        <span><i class="fas fa-circle-info" aria-hidden="true"></i> Los cambios aplican para toda la copropiedad.</span>
        <div>
            <button type="button" class="en-btn" id="updateEntorno"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Guardar cambios</button>
            <button type="button" class="en-btn" id="updateEntornoLoading" style="display:none;" disabled>
                <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Guardando…
            </button>
        </div>
    </div>

</form>

<script>
    var variablesEntorno = @json($variables_entorno);
</script>

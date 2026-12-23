<link href="/assets/css/sistema/estado-cuenta.css?v={{ urlencode(config('app.version')) }}" rel="stylesheet" />

<div class="ec">

    {{-- Dioses y administración: consultar el estado de cuenta de cualquier propietario --}}
    @if ($puede_ver_otros)
        <div class="ec-consulta">
            <span class="ec-consulta-ico" aria-hidden="true"><i class="fas fa-user-shield"></i></span>
            <div class="ec-consulta-texto">
                <b>Consultar otro propietario</b>
                <small>Solo lectura: verás su saldo, pagos y cuentas de cobro.</small>
            </div>
            <div class="ec-consulta-campo">
                <label for="ec_nit_consulta" class="visually-hidden">Propietario</label>
                <select id="ec_nit_consulta" style="width: 100%;"></select>
            </div>
            <button type="button" class="ec-btn" id="ec_ver_mio" style="display: none;">
                <i class="fas fa-user" aria-hidden="true"></i> Ver el mío
            </button>
        </div>
    @endif

    {{-- Lo que debe, el descuento por pronto pago y los botones para pagar --}}
    @include('pages.administrativo.estado_cuenta.estado_cuenta-total')

    <div class="ec-cuerpo">

        <section class="ec-caja">
            <nav class="ec-tabs" role="tablist" aria-label="Estado de cuenta">
                <button type="button" class="ec-tab activo" id="button_estado_cuenta" role="tab" aria-selected="true" onclick="showViewEstadoCuenta(1)">
                    <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Estado de cuenta
                </button>
                <button type="button" class="ec-tab" id="button_historico_pagos" role="tab" aria-selected="false" onclick="showViewEstadoCuenta(2)">
                    <i class="fas fa-receipt" aria-hidden="true"></i> Mis pagos <span class="ec-cuenta cifra" id="pagos_estado_cuenta">0</span>
                </button>
                <button type="button" class="ec-tab" id="button_historico_cxc" role="tab" aria-selected="false" onclick="showViewEstadoCuenta(3)">
                    <i class="fas fa-file-lines" aria-hidden="true"></i> Cuentas de cobro <span class="ec-cuenta cifra" id="cuenta_cobro_estado_cuenta">0</span>
                </button>
            </nav>

            <div id="table_estado_cuenta" class="ec-panel" role="tabpanel">
                <div class="ec-panel-cabeza">
                    <div>
                        <h3>Detalle de tu saldo</h3>
                        <p>Cada concepto con lo facturado, lo que has abonado y lo que queda por pagar.</p>
                    </div>
                </div>
                @include('pages.administrativo.estado_cuenta.estado_cuenta-table')
            </div>

            <div id="table_pagos_estado_cuenta" class="ec-panel" role="tabpanel" style="display: none;">
                <div class="ec-panel-cabeza">
                    <div>
                        <h3>Mis pagos</h3>
                        <p>Los comprobantes pendientes los revisa la administración; mientras tanto puedes editarlos o eliminarlos.</p>
                    </div>
                </div>
                @include('pages.administrativo.estado_cuenta.estado_cuenta_pagos-table')
            </div>

            <div id="table_facturas_estado_cuenta" class="ec-panel" role="tabpanel" style="display: none;">
                <div class="ec-panel-cabeza">
                    <div>
                        <h3>Cuentas de cobro</h3>
                        <p>Descarga la cuenta de cobro de cada mes.</p>
                    </div>
                </div>
                @include('pages.administrativo.estado_cuenta.estado_cuenta_facturas-table')
            </div>
        </section>

        <aside class="ec-lado">
            <section class="ec-caja ec-como">
                <h4>¿Cómo pago?</h4>
                <ol class="ec-pasos">
                    @if ($pasarela_pagos)
                        <li><b>Paga en línea</b><span>Con PSE o tarjeta, desde el botón «Pagar en línea». Se aplica al instante.</span></li>
                        <li><b>O paga por transferencia</b><span>Y luego usa «Adjuntar comprobante» para subir la foto o captura.</span></li>
                    @else
                        <li><b>Paga por transferencia o consignación</b><span>A la cuenta de tu copropiedad.</span></li>
                        <li><b>Adjunta el comprobante</b><span>Sube la foto o captura con el botón «Adjuntar comprobante».</span></li>
                    @endif
                    <li><b>Listo</b><span>Lo verás en «Mis pagos». Cuando la administración lo apruebe, podrás imprimir tu recibo.</span></li>
                </ol>
            </section>
        </aside>

    </div>

    @include('pages.administrativo.estado_cuenta.estado_cuenta-form')

    <script>
        var $idNitEstadoCuenta = @json($id_nit);
        var $idComprobante = @json($id_comprobante);
        var $pasarela_pagos = @json($pasarela_pagos);
        var $idCuentaIngreso = @json($id_cuenta_ingreso);
        var $idFormaPagoComprobante = @json($id_forma_pago_comprobante);
        var $puedeVerOtrosEstadoCuenta = @json($puede_ver_otros);

        var $numeroDocumentoEstadoCuenta = @json($numero_documento);
    </script>

</div>

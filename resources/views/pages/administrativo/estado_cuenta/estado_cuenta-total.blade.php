<section class="ec-hero">
    <div class="ec-hero-fondo" aria-hidden="true"></div>
    <div class="ec-hero-in">

        <div class="ec-saldo">
            <div class="ec-arriba">
                <span class="ec-eyebrow">Estado de cuenta</span>
                <span class="ec-estado" id="ec_estado">Consultando…</span>
                <span class="ec-viendo" id="ec_viendo" style="display: none;"><i class="fas fa-eye" aria-hidden="true"></i> Viendo a <b></b></span>
            </div>
            <p class="ec-saldo-label">Total a pagar</p>
            <div class="ec-saldo-cifra cifra"><span class="ec-signo">$</span><span id="total_estado_cuenta">0</span></div>

            <div class="ec-extras">
                {{-- El JS los muestra con .show(): por eso display y no [hidden] --}}
                <span class="ec-chip pronto" id="descuento_wrapper" style="display: none;">
                    <i class="fas fa-bolt" aria-hidden="true"></i>
                    Pronto pago: ahorras $<b class="cifra" id="descuento_estado_cuenta">0</b>
                    <span id="total_final_wrapper" style="display: none;">· pagas $<b class="cifra" id="total_final_estado_cuenta">0</b></span>
                </span>
                <span class="ec-chip favor" id="divider_total_estado_cuenta" style="display: none;">
                    <i class="fas fa-piggy-bank" aria-hidden="true"></i>
                    Saldo a favor $<b class="cifra" id="total_estado_cuentaxp">0</b>
                </span>
            </div>
        </div>

        <div class="ec-acciones">
            @if ($pasarela_pagos)
                <button type="button" class="ec-btn principal" id="generatePagoEstadoCuenta" style="display: none;">
                    <i class="fas fa-credit-card" aria-hidden="true"></i> Pagar en línea
                </button>
                <button type="button" class="ec-btn principal" id="generatePagoEstadoCuentaDisabled" disabled>
                    <i class="fas fa-credit-card" aria-hidden="true"></i> Pagar en línea
                </button>
            @endif
            <button type="button" class="ec-btn {{ $pasarela_pagos ? 'claro' : 'principal' }}" id="generateComprobanteEstadoCuenta" style="display: none;">
                <i class="fas fa-paperclip" aria-hidden="true"></i> Adjuntar comprobante
            </button>
            <button type="button" class="ec-btn {{ $pasarela_pagos ? 'claro' : 'principal' }}" id="generateComprobanteEstadoCuentaDisabled" disabled>
                <i class="fas fa-paperclip" aria-hidden="true"></i> Adjuntar comprobante
            </button>
            <button type="button" class="ec-btn claro icono" id="reloadEstadoCuenta" title="Actualizar" aria-label="Actualizar">
                <i class="fas fa-rotate-right" aria-hidden="true"></i>
            </button>
        </div>

    </div>

    {{-- Portafolio ERP: siempre a la vista, pegado al saldo --}}
    <div class="ec-erp" aria-label="Portafolio ERP">
        <img class="ec-erp-logo" src="https://app.portafolioerp.com/img/logo_contabilidad.png" alt="" width="34" height="34" loading="lazy" decoding="async">
        <div class="ec-erp-texto">
            <small>Tus pagos se contabilizan al instante con</small>
            <b>Portafolio ERP</b>
            <span class="ec-erp-pitch">¿Tienes un negocio? Llévalo con el mismo sistema.</span>
        </div>
        <ul class="ec-erp-lista">
            <li><i class="fas fa-file-invoice" aria-hidden="true"></i> Facturación electrónica</li>
            <li><i class="fas fa-calculator" aria-hidden="true"></i> Contabilidad</li>
            <li><i class="fas fa-users" aria-hidden="true"></i> Nómina</li>
            <li><i class="fas fa-boxes-stacked" aria-hidden="true"></i> Inventario y POS</li>
        </ul>
        <div class="ec-erp-acc">
            <a class="ec-btn erp" href="https://portafolioerp.com" target="_blank" rel="noopener">Conocer <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            <a class="ec-btn claro icono" href="https://wa.me/573332475846?text={{ rawurlencode('Hola, vi Portafolio ERP en Máximo PH y quiero conocerlo para mi negocio') }}" target="_blank" rel="noopener" title="Hablar con un asesor por WhatsApp" aria-label="Hablar con un asesor por WhatsApp">
                <i class="fab fa-whatsapp" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</section>

{{-- Un canal de notificaciones (whatsapp o email). Lo maneja notificaciones-controller.js por data-canal. --}}
<div class="nt-canal" data-canal="{{ $canal }}">

    <!-- RESUMEN: cada cifra filtra la lista -->
    <div class="pv-cifras nt-resumen" id="resumen_eco_{{ $canal }}">
        <button type="button" data-estado="" aria-pressed="true">
            <span class="nt-dt">Todos</span><span class="nt-dd" data-cifra="total">—</span>
        </button>
        <button type="button" data-estado="no_enviados" class="mal" title="Fallidos sin reenviar y los que llevan más de una hora en cola">
            <span class="nt-dt"><i class="fas fa-circle-exclamation"></i>No enviados</span><span class="nt-dd" data-cifra="no_enviados">—</span>
        </button>
        <button type="button" data-estado="entregados" title="Entregados o leídos">
            <span class="nt-dt"><i class="fas fa-check-double"></i>Entregados</span><span class="nt-dd" data-cifra="entregados">—</span>
        </button>
        <button type="button" data-estado="en_camino" title="En cola o enviados, sin confirmación de entrega todavía">
            <span class="nt-dt"><i class="fas fa-paper-plane"></i>En camino</span><span class="nt-dd" data-cifra="en_camino">—</span>
        </button>
        <button type="button" data-estado="reenvios" title="Reenvíos hechos desde esta pantalla">
            <span class="nt-dt"><i class="fas fa-rotate-right"></i>Reenvíos</span><span class="nt-dd" data-cifra="reenviados">—</span>
        </button>
    </div>

    <!-- NO SALIERON POR FALTA DE SALDO: se reenvían al comprar -->
    <div class="nt-sin-saldo" hidden>
        <i class="fas fa-wallet"></i>
        <span class="nt-sin-saldo-texto"></span>
        <span class="final">
            <button type="button" class="pv-btn chico nt-ver-sin-saldo">Ver cuáles</button>
            <button type="button" class="pv-btn chico principal nt-comprar" data-canal="{{ $canal }}" hidden><i class="fas fa-cart-shopping"></i> Comprar envíos</button>
            <button type="button" class="pv-btn chico principal nt-reenviar-sin-saldo" hidden><i class="fas fa-paper-plane"></i> <span>Reenviar todos</span></button>
        </span>
    </div>

    <!-- FILTROS -->
    <div class="pv-barra">
        <div class="pv-campo nt-buscar">
            <label for="buscar_eco_{{ $canal }}">Buscar</label>
            <div class="nt-relativo">
                <i class="fas fa-search"></i>
                <input type="search" class="form-control" id="buscar_eco_{{ $canal }}" placeholder="{{ $destino }}…" autocomplete="off">
            </div>
        </div>
        <div class="pv-campo">
            <label for="estado_eco_{{ $canal }}">Estado</label>
            <select class="form-control" id="estado_eco_{{ $canal }}">
                <option value="">Todos</option>
                <option value="no_enviados">No enviados</option>
                <option value="sin_saldo">Sin saldo</option>
                <option value="en_cola">En cola</option>
                @if ($canal === 'whatsapp')
                    <option value="enviado">Enviado</option>
                    <option value="entregado">Entregado</option>
                    <option value="abierto">Leído</option>
                @else
                    <option value="enviado">Enviado</option>
                    <option value="diferido">Reintentando</option>
                    <option value="entregado">Entregado</option>
                    <option value="leido">Abierto</option>
                @endif
                <option value="fallido">Fallido</option>
            </select>
        </div>
        <div class="pv-campo nt-tercero">
            <label for="id_nit_eco_{{ $canal }}">Tercero</label>
            <select class="form-control" id="id_nit_eco_{{ $canal }}"></select>
        </div>
        <div class="pv-campo">
            <label for="fecha_desde_eco_{{ $canal }}">Desde</label>
            <input type="date" class="form-control" id="fecha_desde_eco_{{ $canal }}">
        </div>
        <div class="pv-campo">
            <label for="fecha_hasta_eco_{{ $canal }}">Hasta</label>
            <input type="date" class="form-control" id="fecha_hasta_eco_{{ $canal }}">
        </div>
        <button type="button" class="pv-btn icono nt-actualizar" title="Actualizar" aria-label="Actualizar" style="align-self: flex-end;">
            <i class="fas fa-rotate"></i>
        </button>
    </div>

    <!-- SELECCIÓN -->
    <div class="nt-seleccion" hidden>
        <i class="fas fa-check-square"></i>
        <span class="nt-cuantos"></span>
        <span class="final">
            <button type="button" class="pv-btn chico nt-quitar-seleccion">Quitar selección</button>
            <button type="button" class="pv-btn chico principal nt-reenviar-seleccion"><i class="fas fa-paper-plane"></i> Reenviar seleccionados</button>
        </span>
    </div>

    <table class="table pv-datos nt-tabla" id="{{ $canal }}EcoTable" width="100%">
        <thead>
            <tr>
                <th class="c-check"><input type="checkbox" class="nt-todos" title="Elegir todos los que se pueden reenviar" aria-label="Elegir todos"></th>
                <th>{{ $destino }}</th>
                <th>Qué se envió</th>
                <th class="c-estado">Estado</th>
                <th class="c-fecha">Fecha</th>
                <th class="acc"></th>
            </tr>
        </thead>
    </table>
</div>

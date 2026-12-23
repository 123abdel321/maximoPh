<div class="ec-filtros" style="margin-bottom: 12px;">
    <label class="ec-campo">
        <span>Desde</span>
        <input type="date" name="fecha_desde_estado_cuenta_pagos" id="fecha_desde_estado_cuenta_pagos">
    </label>
    <label class="ec-campo">
        <span>Hasta</span>
        <input type="date" name="fecha_hasta_estado_cuenta_pagos" id="fecha_hasta_estado_cuenta_pagos">
    </label>
    <label class="ec-campo">
        <span>Estado</span>
        <select id="estado_estado_cuenta_pagos">
            <option value="">Todos</option>
            <option value="2">Pendientes de revisión</option>
            <option value="1">Aprobados</option>
            <option value="0">Rechazados</option>
        </select>
    </label>
</div>

<table id="estadoCuentaPagosTable" class="table display" width="100%">
    <thead>
        <tr>
            <th>Fecha pago</th>
            <th>Valor</th>
            <th>Estado</th>
            <th>Medio de pago</th>
            <th>Observación</th>
            <th>Acción</th>
        </tr>
    </thead>
</table>

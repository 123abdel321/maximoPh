<link href="{{ asset('assets/css/sistema/panel.css') }}?v={{ config('app.version') }}" rel="stylesheet" />
<style>
    /* Notificaciones: lo que se envió por WhatsApp y correo a través de Eco */
    .nt .nt-saldos { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 8px; margin-bottom: 8px; }
    .nt .nt-saldos:empty { display: none; }
    .nt .nt-saldo { display: flex; gap: 12px; align-items: flex-start; margin: 0; padding: 12px 14px; }
    .nt .nt-saldo > i { flex: none; width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; font-size: 18px; }
    .nt .nt-saldo > i.fa-whatsapp { background: #e7f8ee; color: #128c4a; }
    .nt .nt-saldo > i.fa-envelope { background: var(--pv-azul-f); color: var(--pv-azul); }
    .nt .nt-saldo h4 { margin: 0; font-size: 12px; font-weight: 600; color: var(--pv-gris); }
    .nt .nt-saldo strong { display: block; font-size: 18px; font-weight: 800; line-height: 1.3; font-variant-numeric: tabular-nums; color: var(--pv-tinta); }
    .nt .nt-saldo strong small { font-size: 12px; font-weight: 500; color: var(--pv-gris); }
    .nt .nt-saldo p { margin: 2px 0 0; font-size: 12px; color: var(--pv-gris); }
    .nt .nt-saldo p.mal { color: var(--pv-mal); font-weight: 600; }
    .nt .nt-saldo .nt-barra { height: 5px; margin-top: 6px; border-radius: 99px; background: var(--pv-suave); overflow: hidden; }
    .nt .nt-saldo .nt-barra > span { display: block; height: 100%; border-radius: 99px; background: var(--pv-ok); }
    .nt .nt-saldo .nt-barra > span.ojo { background: #f79009; }
    .nt .nt-saldo .nt-barra > span.mal { background: var(--pv-mal); }
    .nt .nt-saldo p.nt-renueva { margin-top: 4px; font-size: 11.5px; }
    .nt .nt-saldo-acciones { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px 12px; margin-top: 6px; }
    .nt .nt-saldo .nt-ver-consumo { margin: 0; padding: 0; border: 0; background: none; font-size: 12px; font-weight: 600; color: var(--pv-azul); cursor: pointer; }
    .nt .nt-saldo .nt-ver-consumo:hover { text-decoration: underline; }

    /* Canales */
    .nt .nt-canales { display: flex; gap: 2px; padding: 6px 8px 0; border-bottom: 1px solid var(--pv-linea); }
    .nt .nt-canales .nav-link { display: inline-flex; align-items: center; gap: 8px; margin-bottom: -1px; padding: 9px 14px; border: 0; border-bottom: 2px solid transparent; border-radius: 0; background: none; color: var(--pv-gris); font-size: 13.5px; font-weight: 600; }
    .nt .nt-canales .nav-link:hover { color: var(--pv-tinta); }
    .nt .nt-canales .nav-link.active { border-bottom-color: var(--pv-azul); color: var(--pv-tinta); }
    .nt .nt-canales .nav-link .fa-whatsapp { color: #128c4a; font-size: 16px; }
    .nt .nt-canales .nav-link .fa-envelope { color: var(--pv-azul); }
    .nt .nt-alerta { min-width: 20px; padding: 0 6px; border-radius: 99px; background: var(--pv-mal); color: #fff; font-size: 11px; font-weight: 700; line-height: 18px; text-align: center; font-variant-numeric: tabular-nums; }
    .nt .nt-alerta:empty { display: none; }

    /* Resumen: cada cifra filtra la lista */
    .nt .nt-resumen { border-bottom: 1px solid var(--pv-linea); }
    .nt .nt-resumen > button { display: block; width: 100%; margin: 0; padding: 10px 14px; border: 0; border-bottom: 2px solid transparent; background: none; text-align: left; cursor: pointer; }
    .nt .nt-resumen > button + button { border-left: 1px solid var(--pv-linea); }
    .nt .nt-resumen > button:hover { background: var(--pv-suave); }
    .nt .nt-resumen > button[aria-pressed=true] { border-bottom-color: var(--pv-azul); background: var(--pv-azul-f); }
    .nt .nt-resumen .nt-dt { display: block; font-size: 12px; font-weight: 500; color: var(--pv-gris); }
    .nt .nt-resumen .nt-dd { display: block; font-size: 20px; font-weight: 700; line-height: 1.25; font-variant-numeric: tabular-nums; color: var(--pv-tinta); }
    .nt .nt-resumen > button.mal .nt-dd { color: var(--pv-mal); }
    .nt .nt-resumen > button.mal[aria-pressed=true] { border-bottom-color: var(--pv-mal); background: var(--pv-mal-f); }
    .nt .nt-resumen .nt-dt i { margin-right: 4px; }

    .nt .pv-barra .pv-campo { flex: 1 1 160px; margin: 0; }
    .nt .pv-barra .pv-campo.nt-buscar { flex: 2 1 220px; }
    .nt .pv-barra .pv-campo.nt-tercero { flex: 2 1 240px; }
    .nt .nt-relativo { position: relative; }
    .nt .nt-relativo > i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #98a2b3; font-size: 12px; pointer-events: none; }
    .nt .nt-relativo > .form-control { padding-left: 30px; }

    /* Envíos que no salieron por falta de saldo */
    .nt .nt-sin-saldo { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; margin: 10px 14px 0; padding: 10px 12px; border: 1px solid #fedf89; border-radius: 10px; background: var(--pv-ojo-f); color: var(--pv-ojo); font-size: 13px; font-weight: 600; }
    .nt .nt-sin-saldo[hidden] { display: none; }
    .nt .nt-sin-saldo > i { font-size: 15px; }
    .nt .nt-sin-saldo > span:first-of-type { flex: 1 1 260px; }
    .nt .nt-sin-saldo .final { display: flex; flex-wrap: wrap; gap: 6px; margin-left: auto; }
    .nt .nt-sin-saldo .final [hidden] { display: none; }

    /* Selección para reenviar varios */
    .nt .nt-seleccion { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-top: 1px solid #fecdca; border-bottom: 1px solid #fecdca; background: var(--pv-mal-f); font-size: 13px; font-weight: 600; color: var(--pv-mal); }
    .nt .nt-seleccion[hidden] { display: none; }
    .nt .nt-seleccion .final { margin-left: auto; display: flex; gap: 6px; }

    /* Lista */
    .nt .pv-datos .c-check { width: 36px; padding-right: 0 !important; }
    .nt .pv-datos .c-fecha { width: 150px; }
    .nt .pv-datos .c-estado { width: 210px; }
    .nt .pv-datos .acc { width: 1%; }
    .nt .pv-datos input[type=checkbox] { width: 16px; height: 16px; margin: 0; vertical-align: middle; cursor: pointer; }
    .nt .pv-datos > tbody > tr[data-id] { cursor: pointer; }
    .nt .pv-datos > tbody > tr.no-enviado > td { background: #fffbfa; }
    .nt .pv-datos > tbody > tr.elegido > td { background: var(--pv-azul-f); }
    .nt .nt-destino { font-weight: 600; overflow-wrap: anywhere; }
    .nt .nt-sub { display: block; margin-top: 1px; font-size: 12px; color: var(--pv-gris); }
    .nt .nt-error { display: block; max-width: 340px; margin-top: 3px; font-size: 12px; color: var(--pv-mal); white-space: normal; }
    .nt .nt-enlace { color: var(--pv-azul); font-weight: 600; cursor: pointer; }
    .nt .nt-enlace:hover { text-decoration: underline; }
    .nt .pv-sello.azul { background: var(--pv-azul-f); color: var(--pv-azul); }
    .nt .pv-sello.gris { background: #f2f4f7; color: var(--pv-gris); }
    .nt .nt-fecha { white-space: nowrap; }

    /* Detalle: línea de tiempo */
    .nt-detalle .pv-detalle { padding: 14px; border-bottom: 1px solid var(--pv-linea); }
    .nt-linea { list-style: none; margin: 0; padding: 14px 14px 6px 14px; }
    .nt-linea li { position: relative; display: grid; grid-template-columns: 28px minmax(0, 1fr); gap: 10px; padding-bottom: 14px; }
    .nt-linea li:not(:last-child)::before { content: ''; position: absolute; left: 13px; top: 28px; bottom: 0; width: 2px; background: var(--pv-linea); }
    .nt-linea .nt-punto { width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #f2f4f7; color: var(--pv-gris); font-size: 12px; }
    .nt-linea .ok .nt-punto { background: var(--pv-ok-f); color: var(--pv-ok); }
    .nt-linea .mal .nt-punto { background: var(--pv-mal-f); color: var(--pv-mal); }
    .nt-linea .ojo .nt-punto { background: var(--pv-ojo-f); color: var(--pv-ojo); }
    .nt-linea .azul .nt-punto { background: var(--pv-azul-f); color: var(--pv-azul); }
    .nt-linea b { display: block; font-size: 13px; }
    .nt-linea small { display: block; font-size: 12px; color: var(--pv-gris); }
    .nt-linea .nt-error { display: block; margin-top: 2px; font-size: 12px; color: var(--pv-mal); }

    .nt-dialogo .pv-campo { margin: 0 0 8px; }
    .nt-dialogo .nt-nota { display: flex; gap: 6px; margin: 0 0 12px; padding: 8px 10px; border-radius: 8px; background: var(--pv-suave); font-size: 12px; color: var(--pv-gris); }

    /* Encabezado: en tarjeta, sobre la imagen de fondo el texto suelto no se lee */
    .nt .nt-cabeza { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 10px 14px; }
    .nt .nt-cabeza h1 { margin: 0; font-size: 18px; font-weight: 700; color: var(--pv-tinta); }
    .nt .nt-cabeza p { margin: 0; font-size: 13px; color: var(--pv-gris); }
    .nt .nt-cabeza .final { display: flex; flex-wrap: wrap; gap: 6px; margin-left: auto; }
    .nt .nt-cabeza .fa-whatsapp { color: #128c4a; }

    @media (max-width: 991px) {
        .nt .nt-resumen { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .nt .nt-resumen > button:nth-child(4) { border-left: 0; }
    }
</style>

<div class="container-fluid py-2">
    <div class="pv nt" id="notificacionesEco">

        <div class="pv-caja nt-cabeza">
            <div>
                <h1>Notificaciones</h1>
                <p>Todo lo que se envió por WhatsApp y correo: si llegó, si se leyó, y reenvía lo que no salió.</p>
            </div>
            <span class="final">
                @can('notificaciones email')
                    <button type="button" class="pv-btn" id="redactarEmail"><i class="fas fa-envelope"></i> Redactar correo</button>
                @endcan
                @can('notificaciones whatsapp')
                    <button type="button" class="pv-btn" id="redactarWhatsapp"><i class="fab fa-whatsapp"></i> Redactar WhatsApp</button>
                @endcan
            </span>
        </div>

        <div class="nt-saldos" id="saldo-eco" data-comprar="{{ \App\Http\Controllers\Empresa\SuscripcionErpController::empresaQuePaga(auth()->user()) ? 1 : 0 }}"></div>

        <div class="pv-avisos" id="avisoSinEco" @if($tokenEco) hidden @endif>
            <div class="mal"><i class="fas fa-circle-exclamation"></i><span>Las notificaciones no están activas para esta empresa: no hay conexión con el servicio de envíos.</span></div>
        </div>

        <div class="pv-caja">
            <ul class="nav nt-canales" role="tablist">
                <li role="presentation">
                    <button class="nav-link active" id="whatsapp-tab" data-bs-toggle="tab" data-bs-target="#whatsapp" type="button" role="tab" aria-controls="whatsapp" aria-selected="true">
                        <i class="fab fa-whatsapp"></i> WhatsApp <span class="nt-alerta" id="alerta_eco_whatsapp" title="No enviados"></span>
                    </button>
                </li>
                <li role="presentation">
                    <button class="nav-link" id="email-tab" data-bs-toggle="tab" data-bs-target="#email" type="button" role="tab" aria-controls="email" aria-selected="false">
                        <i class="fas fa-envelope"></i> Correos <span class="nt-alerta" id="alerta_eco_email" title="No enviados"></span>
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="whatsapp" role="tabpanel" aria-labelledby="whatsapp-tab">
                    @include('pages.administrativo.notificaciones.notificaciones-canal', ['canal' => 'whatsapp', 'destino' => 'Celular'])
                </div>
                <div class="tab-pane fade" id="email" role="tabpanel" aria-labelledby="email-tab">
                    @include('pages.administrativo.notificaciones.notificaciones-canal', ['canal' => 'email', 'destino' => 'Correo'])
                </div>
            </div>
        </div>
    </div>

    @include('pages.administrativo.notificaciones.notificaciones-detalle')
    @include('pages.administrativo.notificaciones.notificaciones-consumo')
    @include('pages.administrativo.notificaciones.notificaciones_email-redactar')
</div>

<script>
    var tokenEcoNotificaciones = @json($tokenEco);
</script>

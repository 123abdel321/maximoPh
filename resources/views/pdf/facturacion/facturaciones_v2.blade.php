<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta de Cobro {{ $totales->consecutivo }}</title>

    @php
        // ---------- Formato (es-CO) ----------
        $fmt = function ($v) { return number_format((float) $v, 0, ',', '.'); };

        $fecha = function ($v) {
            if (empty($v)) return '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v)) return $v;
            try {
                return \Carbon\Carbon::parse($v)->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
            } catch (\Throwable $e) {
                return $v;
            }
        };

        // "10 de diciembre": para las frases cortas del total
        $fechaCorta = function ($v) {
            if (empty($v) || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v)) return $v;
            try {
                return \Carbon\Carbon::parse($v)->locale('es')->isoFormat('D [de] MMMM');
            } catch (\Throwable $e) {
                return $v;
            }
        };

        $periodo = function ($v) {
            $v = trim((string) $v);
            if (preg_match('/^(\d{4})-(\d{2})$/', $v, $m)) {
                try {
                    return ucfirst(\Carbon\Carbon::create((int) $m[1], (int) $m[2], 1)->locale('es')->isoFormat('MMMM YYYY'));
                } catch (\Throwable $e) {
                    return $v;
                }
            }
            return $v;
        };

        // Trunca conceptos largos para que no hagan wrap en la tabla
        $short = function ($v, $max = 34) {
            $v = trim((string) $v);
            if (mb_strlen($v, 'UTF-8') <= $max) return $v;
            return rtrim(mb_substr($v, 0, $max, 'UTF-8')) . '…';
        };

        // Resalta códigos y números de cuenta dentro de las notas
        $nota = function ($t) {
            $s = e(trim((string) $t));
            $s = preg_replace('/(c[oó]digo:?\s*)([^\s]+)/iu', '$1<b class="hl">$2</b>', $s);
            $s = preg_replace('/(corriente|ahorros|cuenta)(\s+)(\d{5,})/iu', '$1$2<b class="hl">$3</b>', $s);
            return nl2br($s);
        };

        // ---------- Tamaño de letra (Entorno > Cuenta de cobro > Tamaño de letra) ----------
        // 1 = normal; todas las letras e interlineados del CSS se multiplican por este valor.
        $escala = (float) ($escala_letra ?? 1.15);
        if ($escala < 0.8 || $escala > 1.6) $escala = 1.15;
        $f = function ($n) use ($escala) { return round($n * $escala, 2) . 'px'; };

        $saldoFinal = (float) $totales->saldo_final;
        $alDia      = $saldoFinal == 0;
        $aFavor     = $saldoFinal < 0;

        // Periodo grande del encabezado: "Diciembre 2026" (fecha_texto llega como "Diciembre - 2026")
        $periodoTitulo = trim(str_replace(' - ', ' ', (string) ($totales->fecha_texto ?? '')));

        // ---------- Imagen (temporada / QR) + saludo ----------
        // Usa $imagenTemporada si el controlador la envía; si no, usa $qrFactura (como hoy).
        $imgTemporada = $imagenTemporada ?? ($qrFactura ?? null);
        $has_season   = !empty($imgTemporada);

        // Saludo bajo la imagen: usa $saludoTemporada o lo extrae de texto_1
        // (la frase que contenga "desea / feliz / navidad / próspero...").
        $saludo = trim((string) ($saludoTemporada ?? ''));
        $t1     = trim((string) ($texto_1 ?? ''));
        if ($saludo === '' && $t1 !== '') {
            $resto = [];
            foreach (preg_split('/(?<=[.!?])\s+/u', $t1) as $p) {
                if ($saludo === '' && preg_match('/(desea|feliz|navidad|pr[oó]spero|a[ñn]o nuevo)/iu', $p)) {
                    $saludo = trim($p);
                } else {
                    $resto[] = $p;
                }
            }
            $t1 = trim(implode(' ', $resto));
        }

        // ---------- Cómo pagar ----------
        $has_texto1 = $t1 !== '';
        $has_texto2 = !empty($texto_2);
        $has_left   = $has_texto1 || $has_texto2;

        // En cada descuento, 'descuento' ya es el TOTAL CON DESCUENTO (FacturacionPdf::data);
        // el ahorro es saldo_final - ese valor.
        $has_descuentos = !empty($pronto_pago) && !empty($descuentos) && count($descuentos) > 0 && !$aFavor && !$alDia;

        $logoLocal = public_path('img/logo_contabilidad.png');

        // ---------- Columnas de la fila inferior (ancho proporcional) ----------
        $cols = [];
        if ($has_season) $cols[] = ['k' => 'season', 'w' => 22];
        if ($has_left)   $cols[] = ['k' => 'pay',    'w' => 36];
        $cols[] = ['k' => 'est', 'w' => 42];
        $sumW = array_sum(array_column($cols, 'w')) ?: 1;

        // Zebra
        $z  = 0;
        $zb = function () use (&$z) { $z++; return ($z % 2) ? '' : 'odd'; };
    @endphp

    <style>
        @page { margin: 26px 26px 66px 26px; }

        body {
            margin: 0;
            font-family: "Helvetica", "DejaVu Sans", sans-serif;
            font-size: {{ $f(10.5) }};
            line-height: {{ $f(14) }};
            color: #101828;
            width: 100%;
        }

        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: middle; }
        thead { display: table-header-group; }

        .t-left   { text-align: left; }
        .t-center { text-align: center; }
        .t-right  { text-align: right; }
        .top      { vertical-align: top; }
        .spacer    { height: 8px; font-size: {{ $f(1) }}; line-height: {{ $f(1) }}; }
        .spacer-sm { height: 6px;  font-size: {{ $f(1) }}; line-height: {{ $f(1) }}; }

        /* ---------- Franja superior en dos tonos (todas las páginas) ---------- */
        .franja { position: fixed; top: -26px; left: -26px; width: 1180px; height: 7px; }
        .franja td { height: 7px; font-size: {{ $f(1) }}; line-height: {{ $f(1) }}; padding: 0; }
        .franja .a { background-color: #0b1f3a; }
        .franja .b { background-color: #1d4ed8; }
        .franja .c { background-color: #0ea5e9; }

        /* ---------- Encabezado ---------- */
        .logo-img { height: 54px; max-height: 54px; }
        .empresa-nombre { font-size: {{ $f(15.5) }}; font-weight: bold; color: #0b1f3a; line-height: 1.2; padding-bottom: 3px; }
        .empresa-datos { font-size: {{ $f(10) }}; line-height: 1.5; color: #5d6b82; }
        .empresa-datos b { color: #101828; }

        .doc-etiqueta { font-size: {{ $f(9) }}; font-weight: bold; letter-spacing: 2px; color: #1d4ed8; text-transform: uppercase; }
        .doc-periodo  { font-size: {{ $f(22) }}; font-weight: bold; color: #0b1f3a; line-height: 1.15; padding-top: 2px; }
        .doc-numero   { display: inline-block; margin-top: 5px; padding: 3px 10px; border-radius: 10px; background-color: #eef3ff; color: #1d4ed8; font-size: {{ $f(10) }}; font-weight: bold; }

        .linea { border-top: 1px solid #e4e7ec; height: 1px; font-size: {{ $f(1) }}; line-height: {{ $f(1) }}; }

        /* ---------- Etiquetas de bloque ---------- */
        .h2 { font-size: {{ $f(8.5) }}; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; color: #5d6b82; padding-bottom: 6px; }

        /* ---------- Tarjetas ---------- */
        .card { border: 1px solid #e4e7ec; border-radius: 10px; padding: 10px 14px; background-color: #ffffff; }

        .owner-name { font-size: {{ $f(14) }}; font-weight: bold; color: #0b1f3a; line-height: {{ $f(18) }}; padding-bottom: 4px; }
        .owner-tabla td { padding: 1.5px 0; font-size: {{ $f(10) }}; line-height: {{ $f(13) }}; color: #344054; vertical-align: top; }
        .owner-tabla td.k { width: {{ $f(70) }}; padding-right: 6px; color: #98a2b3; font-weight: bold; font-size: {{ $f(8.5) }}; letter-spacing: .6px; text-transform: uppercase; padding-top: 2.5px; }

        .chip-inmueble { display: inline-block; margin-bottom: 6px; padding: 3px 9px; border-radius: 8px; background-color: #f2f4f7; color: #344054; font-size: {{ $f(10) }}; font-weight: bold; }

        /* ---------- Total a pagar ---------- */
        .card-total { background-color: #0b1f3a; border: 1px solid #0b1f3a; color: #ffffff; }
        .card-total .h2 { color: #8fd8ff; }
        .total-monto { color: #ffffff; font-weight: bold; font-size: {{ $f(30) }}; line-height: {{ $f(34) }}; letter-spacing: -.4px; }
        .total-signo { color: #8fd8ff; font-size: {{ $f(18) }}; }
        .total-favor { color: #8fd8ff; font-size: {{ $f(12) }}; font-weight: bold; }

        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: {{ $f(9.5) }}; font-weight: bold; }
        .badge-ok   { background-color: #d1fadf; color: #05603a; }
        .badge-favor{ background-color: #cffafe; color: #155e75; }
        .badge-pend { background-color: #fef0c7; color: #93370d; }

        .total-fechas td { padding: 2px 0; font-size: {{ $f(10) }}; color: #cfd6e6; }
        .total-fechas td.v { text-align: right; color: #ffffff; font-weight: bold; }

        /* Pronto pago: lo más útil para el residente, dentro del total */
        .pronto { margin-top: 8px; border-radius: 8px; background-color: #12406b; }
        .pronto td { padding: 6px 9px; font-size: {{ $f(10) }}; color: #d1fadf; }
        .pronto b { color: #ffffff; }
        .pronto .monto { white-space: nowrap; }
        .pronto .ahorro { text-align: right; white-space: nowrap; color: #4ade80; font-weight: bold; }

        /* ---------- Detalle de conceptos ---------- */
        .section-title { font-size: {{ $f(8.5) }}; font-weight: bold; letter-spacing: 1.4px; color: #5d6b82; text-transform: uppercase; padding: 0 0 6px 1px; }
        .detail { border: 1px solid #e4e7ec; border-radius: 10px; }
        .detail thead th {
            background-color: #f5f8ff; color: #1e3a8a;
            font-size: {{ $f(8.5) }}; font-weight: bold; letter-spacing: .6px; text-transform: uppercase;
            padding: 7px 9px; border-bottom: 1px solid #c7d7fe;
        }
        .detail tbody td {
            padding: 6px 9px; font-size: {{ $f(10.5) }}; line-height: {{ $f(13) }};
            border-bottom: 1px solid #f2f4f7; color: #344054;
            word-wrap: break-word;
        }
        .detail tbody tr.odd td { background-color: #fcfcfd; }
        .detail .num { text-align: right; white-space: nowrap; }
        .detail .concepto { font-weight: bold; color: #101828; }
        .detail .ref { color: #5d6b82; }
        .detail .saldo { font-weight: bold; color: #0b1f3a; }
        .detail tr.total-row td {
            background-color: #0b1f3a; color: #ffffff; font-weight: bold;
            border-bottom: none; font-size: {{ $f(10.5) }}; padding: 7px 9px;
        }
        .detail tr.total-row td.ref { color: #8fd8ff; }
        .tabla-paginada tbody tr { page-break-inside: avoid; }
        .tabla-paginada { table-layout: fixed; }

        /* ---------- Fila inferior ---------- */
        .season-img { width: 80px; }
        .season-caption { font-size: {{ $f(9.5) }}; font-weight: bold; line-height: {{ $f(12) }}; color: #0b1f3a; padding-top: 6px; }
        .season-ayuda { font-size: {{ $f(8.5) }}; color: #98a2b3; padding-top: 3px; }

        .note-text { font-size: {{ $f(10) }}; line-height: {{ $f(14) }}; color: #344054; word-wrap: break-word; }
        .note-text .hl, .bank .hl { color: #0b1f3a; font-size: {{ $f(11) }}; }
        .bank { border-left: 3px solid #1d4ed8; background-color: #f5f8ff; padding: 7px 9px; font-size: {{ $f(10.5) }}; line-height: {{ $f(14) }}; color: #101828; word-wrap: break-word; }

        /* ---------- Estado de cuenta ---------- */
        .acct td { padding: 4px 8px; font-size: {{ $f(10.5) }}; color: #344054; }
        .acct td.val { text-align: right; font-weight: bold; white-space: nowrap; color: #101828; }
        .acct tr.odd td { background-color: #f9fafb; }
        .acct tr.menos td.val { color: #067647; }
        .acct tr.strong td { font-weight: bold; color: #0b1f3a; }
        .acct tr.ahorro td { background-color: #ecfdf3; color: #05603a; font-weight: bold; }
        .acct tr.ahorro td.val { color: #05603a; }
        .acct tr.grand td { background-color: #0b1f3a; color: #ffffff; font-weight: bold; font-size: {{ $f(11) }}; padding: 6px 8px; }
        .acct tr.grand td.val { color: #ffffff; font-size: {{ $f(13) }}; }

        /* ---------- Pie de página ---------- */
        .footer { position: fixed; left: 0; right: 0; bottom: -52px; width: 100%; height: 46px; }
        .footer .f-line { border-top: 1px solid #e4e7ec; font-size: {{ $f(1) }}; line-height: {{ $f(1) }}; height: 1px; }
        .footer-logo  { height: 18px; vertical-align: middle; margin-right: 4px; }
        .footer-brand { font-size: {{ $f(10) }}; font-weight: bold; color: #0b1f3a; }
        .footer-sub   { font-size: {{ $f(9) }}; color: #5d6b82; }
        .footer-meta  { font-size: {{ $f(9) }}; color: #98a2b3; line-height: {{ $f(12) }}; }
        .footer-web   { font-size: {{ $f(9.5) }}; font-weight: bold; color: #1d4ed8; }
    </style>
</head>

<body>
    <table class="franja"><tr><td class="a" style="width: 62%;">&nbsp;</td><td class="b" style="width: 26%;">&nbsp;</td><td class="c">&nbsp;</td></tr></table>

    {{-- ================= PIE DE PÁGINA ================= --}}
    <table class="footer">
        <tr><td colspan="2" class="f-line">&nbsp;</td></tr>
        <tr>
            <td style="padding-top: 5px; width: 60%; vertical-align: top;">
                <img src="{{ public_path('img/logo_base.png') }}" class="footer-logo">
                <span class="footer-brand">Máximo PH</span>
                <span class="footer-sub">&nbsp;·&nbsp;Contabilidad en tiempo real con Portafolio ERP</span><br>
                <span class="footer-meta">Generado el {{ $fecha_pdf }}</span>
            </td>
            <td class="t-right" style="padding-top: 5px; vertical-align: top;">
                <span class="footer-meta">¿Tienes un negocio? Facturación electrónica, contabilidad y nómina</span><br>
                <span class="footer-web">www.portafolioerp.com</span>
            </td>
        </tr>
    </table>

    {{-- ================= ENCABEZADO (se repite en cada página) ================= --}}
    <table>
        <thead>
            <tr>
                <td>
                    <table>
                        <tr>
                            <td style="width: 62%;">
                                <table>
                                    <tr>
                                        <td style="width: 62px;">
                                            @if ($empresa->logo)
                                                <img src="https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/{{ $empresa->logo }}" class="logo-img">
                                            @else
                                                <img class="logo-img" src="{{ $logoLocal }}">
                                            @endif
                                        </td>
                                        <td style="padding-left: 10px;">
                                            <div class="empresa-nombre">{{ $empresa->razon_social }}</div>
                                            <div class="empresa-datos">
                                                <b>NIT</b> {{ $empresa->nit }}{{ $empresa->dv ? '-'.$empresa->dv : '' }}
                                                @if($empresa->telefono) &nbsp;·&nbsp; <b>Tel</b> {{ $empresa->telefono }} @endif
                                                @if($empresa->direccion)<br>{{ $empresa->direccion }}@endif
                                                @if($empresa->correo)<br>{{ $empresa->correo }}@endif
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </td>

                            <td class="t-right top" style="width: 38%;">
                                <div class="doc-etiqueta">Cuenta de cobro</div>
                                <div class="doc-periodo">{{ $periodoTitulo }}</div>
                                <span class="doc-numero">N.º {{ $totales->consecutivo }}</span>
                            </td>
                        </tr>
                        <tr><td colspan="2" style="padding-top: 8px;"><div class="linea">&nbsp;</div></td></tr>
                    </table>
                </td>
            </tr>
        </thead>
    </table>

    {{-- ================= PROPIETARIO + TOTAL A PAGAR ================= --}}
    @if(!empty($nit))
    <table>
        <tr><td class="spacer" colspan="2"></td></tr>
        <tr>
            <td class="top" style="width: 55%; padding-right: 6px;">
                <div class="card" style="min-height: 104px;">
                    <div class="h2">Propietario</div>
                    <div class="owner-name">{{ $nit->nombre_nit }}</div>
                    @if($nit->apartamentos)
                        <span class="chip-inmueble">{{ $nit->apartamentos }}</span>
                    @endif
                    <table class="owner-tabla">
                        <tr>
                            <td class="k">Documento</td>
                            <td>{{ $nit->tipo_documento }} {{ $nit->numero_documento }}</td>
                        </tr>
                        @if($nit->telefono || $nit->email)
                        <tr>
                            <td class="k">Contacto</td>
                            <td>{{ $nit->telefono }}@if($nit->telefono && $nit->email) &nbsp;·&nbsp; @endif{{ $nit->email }}</td>
                        </tr>
                        @endif
                        @if($nit->direccion)
                        <tr>
                            <td class="k">Dirección</td>
                            <td>{{ $nit->direccion }}@if($nit->ciudad) — {{ $nit->ciudad }}@endif</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </td>

            <td class="top" style="width: 45%; padding-left: 6px;">
                <div class="card card-total" style="min-height: 104px;">
                    <table>
                        <tr>
                            <td class="h2" style="padding-bottom: 2px;">{{ $aFavor ? 'Saldo a favor' : ($alDia ? 'Estado de cuenta' : 'Total a pagar') }}</td>
                            <td class="t-right" style="padding-bottom: 2px;">
                                @if($aFavor)
                                    <span class="badge badge-ok">Al día</span>
                                @elseif($alDia)
                                    <span class="badge badge-ok">Al día</span>
                                @else
                                    <span class="badge badge-pend">Pendiente</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" class="total-monto">
                                <span class="total-signo">$</span> {{ $fmt(abs($saldoFinal)) }}
                                @if($aFavor)<span class="total-favor">&nbsp;a favor</span>@endif
                            </td>
                        </tr>
                    </table>

                    @if($has_descuentos)
                        @foreach ($descuentos as $descuento)
                        <table class="pronto">
                            <tr>
                                <td>Pagando hasta el <b>{{ $fechaCorta($descuento['fecha_limite']) }}</b>: <b class="monto">$ {{ $fmt($descuento['descuento']) }}</b></td>
                                <td class="ahorro">Ahorras $ {{ $fmt($saldoFinal - $descuento['descuento']) }}</td>
                            </tr>
                        </table>
                        @endforeach
                    @endif

                    @if(!empty($totales->fecha_manual) || !empty($totales->fecha_plazo))
                    <table class="total-fechas" style="margin-top: 7px;">
                        @if(!empty($totales->fecha_manual))
                        <tr>
                            <td>Expedición</td>
                            <td class="v">{{ $fecha($totales->fecha_manual) }}</td>
                        </tr>
                        @endif
                        @if(!empty($totales->fecha_plazo) && !$aFavor && !$alDia)
                        <tr>
                            <td>Pague hasta</td>
                            <td class="v">{{ $fecha($totales->fecha_plazo) }}</td>
                        </tr>
                        @endif
                    </table>
                    @endif
                </div>
            </td>
        </tr>
    </table>
    @endif

    {{-- ================= DETALLE DE CONCEPTOS ================= --}}
    <table>
        <tr><td class="spacer"></td></tr>
        <tr><td class="section-title">Detalle de conceptos</td></tr>
        <tr>
            <td>
                <div class="detail">
                    <table class="tabla-paginada">
                        <thead>
                            <tr>
                                <th class="t-left"  style="width: 32%;">Concepto</th>
                                <th class="t-left"  style="width: 14%;">Referencia</th>
                                <th class="t-right" style="width: 13.5%;">Saldo anterior</th>
                                <th class="t-right" style="width: 13.5%;">Valor del mes</th>
                                <th class="t-right" style="width: 13.5%;">Pagos y anticipos</th>
                                <th class="t-right" style="width: 13.5%;">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cuentas as $cuenta)
                                <tr class="{{ $loop->even ? 'odd' : '' }}">
                                    <td class="concepto">{{ $short($cuenta->concepto, 50) }}</td>
                                    <td class="ref">{{ $periodo($cuenta->documento_referencia) }}</td>
                                    <td class="num">{{ $fmt($cuenta->saldo_anterior) }}</td>
                                    <td class="num">{{ $fmt($cuenta->total_facturas) }}</td>
                                    <td class="num">{{ $fmt($cuenta->total_abono) }}</td>
                                    <td class="num saldo">{{ $fmt($cuenta->saldo_final) }}</td>
                                </tr>
                            @endforeach

                            <tr class="total-row">
                                <td>Total</td>
                                <td class="ref">{{ count($cuentas) }} {{ count($cuentas) == 1 ? 'concepto' : 'conceptos' }}</td>
                                <td class="num">{{ $fmt($totales->saldo_anterior) }}</td>
                                <td class="num">{{ $fmt($totales->total_facturas) }}</td>
                                <td class="num">{{ $fmt($totales->total_abono) }}</td>
                                <td class="num">{{ $fmt($totales->saldo_final) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- ================= IMAGEN / QR + CÓMO PAGAR + ESTADO DE CUENTA ================= --}}
    <table style="page-break-inside: avoid;">
        <tr><td class="spacer" colspan="{{ count($cols) }}"></td></tr>
        <tr>
            @foreach($cols as $c)
            <td class="top" style="width: {{ round($c['w'] / $sumW * 100, 2) }}%; padding-left: {{ $loop->first ? 0 : 5 }}px; padding-right: {{ $loop->last ? 0 : 5 }}px;">

                {{-- ---- Imagen de temporada / QR ---- --}}
                @if($c['k'] === 'season')
                <div class="card t-center">
                    <img src="{{ $imgTemporada }}" class="season-img" alt="">
                    @if($saludo !== '')
                        <div class="season-caption">{{ $saludo }}</div>
                    @elseif(empty($imagenTemporada))
                        <div class="season-ayuda">Escanea para pagar</div>
                    @endif
                </div>

                {{-- ---- Cómo pagar ---- --}}
                @elseif($c['k'] === 'pay')
                <div class="card">
                    <div class="h2">Cómo pagar</div>
                    @if($has_texto1)
                        <div class="note-text">{!! $nota($t1) !!}</div>
                    @endif
                    @if($has_texto1 && $has_texto2)
                        <div class="spacer-sm">&nbsp;</div>
                    @endif
                    @if($has_texto2)
                        <div class="bank">{!! $nota($texto_2) !!}</div>
                    @endif
                </div>

                {{-- ---- Estado de cuenta ---- --}}
                @else
                <div class="card" style="padding: 12px 8px;">
                    <div class="h2" style="padding-left: 8px;">Resumen</div>
                    <table class="acct">
                        <tr class="{{ $zb() }}">
                            <td>Saldo anterior</td>
                            <td class="val">$ {{ $fmt($totales->saldo_anterior) }}</td>
                        </tr>
                        <tr class="{{ $zb() }}">
                            <td>Valor del mes</td>
                            <td class="val">$ {{ $fmt($totales->total_facturas) }}</td>
                        </tr>
                        @if ((float) $totales->total_abono > 0)
                        <tr class="menos {{ $zb() }}">
                            <td>Pagos y anticipos</td>
                            <td class="val">- $ {{ $fmt($totales->total_abono) }}</td>
                        </tr>
                        @endif
                        @if ((float) ($totales->total_anticipos ?? 0) > 0)
                        <tr class="{{ $zb() }}">
                            <td>Anticipos disponibles</td>
                            <td class="val">$ {{ $fmt($totales->total_anticipos) }}</td>
                        </tr>
                        @endif

                        @if ($has_descuentos)
                            @foreach ($descuentos as $descuento)
                                <tr class="ahorro">
                                    <td>Descuento pronto pago hasta el {{ $fechaCorta($descuento['fecha_limite']) }}</td>
                                    <td class="val">- $ {{ $fmt($saldoFinal - $descuento['descuento']) }}</td>
                                </tr>
                                <tr class="grand">
                                    <td>Total con descuento</td>
                                    <td class="val">$ {{ $fmt($descuento['descuento']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="strong">
                                <td>Total sin descuento</td>
                                <td class="val">$ {{ $fmt($saldoFinal) }}</td>
                            </tr>
                        @else
                            <tr class="grand">
                                <td>{{ $aFavor ? 'Saldo a favor' : 'Total a pagar' }}</td>
                                <td class="val">$ {{ $fmt(abs($saldoFinal)) }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
                @endif

            </td>
            @endforeach
        </tr>
    </table>

    {{-- ================= NUMERACIÓN DE PÁGINAS (solo si hay más de una) ================= --}}
    <script type="text/php">
        if ( isset($pdf) ) {
            $pdf->page_script('
                if ($PAGE_COUNT > 1) {
                    $font = $fontMetrics->get_font("Helvetica", "normal");
                    $txt  = "Página $PAGE_NUM de $PAGE_COUNT";
                    $w    = $fontMetrics->get_text_width($txt, $font, 9);
                    $pdf->text(($pdf->get_width() - $w) / 2, $pdf->get_height() - 30, $txt, $font, 9, array(0.36, 0.42, 0.51));
                }
            ');
        }
    </script>


</body>

</html>

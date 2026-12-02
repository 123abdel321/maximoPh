<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta de Cobro {{ $totales->consecutivo }}</title>

    @php
        // ---------- Helpers de formato (es-CO) ----------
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

        $saldoFinal = (float) $totales->saldo_final;
        $alDia      = $saldoFinal == 0;
        $aFavor     = $saldoFinal < 0;

        $show_estado = true;

        $has_qr     = !empty($qrFactura);
        $has_texto1 = !empty($texto_1);
        $has_texto2 = !empty($texto_2);
        $has_left   = $has_qr || $has_texto1 || $has_texto2;

        $has_descuentos = !empty($pronto_pago) && !empty($descuentos) && count($descuentos) > 0;

        $logoLocal = public_path('img/logo_contabilidad.png');
    @endphp

    <style>
        @page { margin: 16px 24px 92px 24px; }

        body {
            margin: 0;
            font-family: "Helvetica", "DejaVu Sans", sans-serif;
            font-size: 11px;
            line-height: 14px;
            color: #1c2b2f;
            width: 100%;
        }

        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: middle; }
        thead { display: table-header-group; }

        .t-left   { text-align: left; }
        .t-center { text-align: center; }
        .t-right  { text-align: right; }
        .top      { vertical-align: top; }
        .spacer    { height: 10px; font-size: 1px; line-height: 1px; }
        .spacer-sm { height: 6px;  font-size: 1px; line-height: 1px; }

        /* ---------- Encabezado ---------- */
        .logo-img { height: 52px; max-height: 52px; }
        .empresa-nombre {
            font-size: 17px; font-weight: bold; color: #075260;
            line-height: 1.15; padding-bottom: 3px;
        }
        .empresa-datos { font-size: 11px; line-height: 1.45; color: #4a5c61; }
        .empresa-datos b { color: #075260; }

        .doc-label {
            font-size: 10px; letter-spacing: 1.6px; font-weight: bold;
            color: #0a6b7c; text-transform: uppercase;
        }
        .doc-title {
            font-size: 20px; font-weight: bold; color: #075260;
            letter-spacing: .7px; text-transform: uppercase; line-height: 1.05;
        }
        .doc-number {
            display: inline-block;
            background-color: #075260; color: #a7d8d5;
            font-size: 14px; font-weight: bold; letter-spacing: .8px;
            padding: 4px 11px; border-radius: 4px;
        }
        .doc-date-label { font-size: 10px; color: #4a5c61; font-weight: bold; text-transform: uppercase; letter-spacing: .8px; }
        .doc-date-value { font-size: 12px; color: #075260; font-weight: bold; }

        /* ---------- Total a pagar (hero) ---------- */
        .hero {
            background-color: #eef4f4;
            border: 2px solid #075260;
            border-radius: 6px;
        }
        .hero-label {
            color: #0a6b7c; font-size: 10.5px; font-weight: bold;
            letter-spacing: 2px; text-transform: uppercase;
            padding: 7px 12px 0;
        }
        .hero-amount {
            color: #075260; font-weight: bold; letter-spacing: -.4px;
            font-size: 28px; line-height: 32px; padding: 1px 12px 2px;
        }
        .hero-badge { padding: 0 12px 6px; }

        .badge {
            display: inline-block; padding: 2px 10px; border-radius: 10px;
            font-size: 10px; font-weight: bold; letter-spacing: .8px; text-transform: uppercase;
        }
        .badge-ok   { background-color: #d6ebe8; color: #075260; border: 1px solid #7fb8b4; }
        .badge-pend { background-color: #f3ece0; color: #8a5a1a; border: 1px solid #d9c39a; }

        .hero-dates td { padding: 4px 12px; font-size: 10.5px; border-top: 1px solid #b8cfce; }
        .hero-dates .dl { color: #0a6b7c; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .4px; }
        .hero-dates .dv { color: #1c2b2f; font-weight: bold; text-align: right; font-size: 11.5px; }
        .hero-dates .dv-warn { color: #8a5a1a; font-size: 12px; }

        /* ---------- Tarjetas ---------- */
        .card {
            border: 1px solid #b8cfce;
            border-radius: 5px;
            background-color: #ffffff;
        }
        .card-head {
            background-color: #e4eeed;
            border-bottom: 2px solid #075260;
            padding: 5px 12px;
            font-size: 10px; font-weight: bold; letter-spacing: 1.1px;
            color: #075260; text-transform: uppercase;
        }
        .owner-name {
            padding: 6px 12px 2px;
            font-size: 14px; font-weight: bold; color: #075260; line-height: 17px;
        }
        .kv td { font-size: 11px; padding: 2px 12px; vertical-align: top; }
        .kv .k {
            color: #4a5c61; font-weight: bold; font-size: 10px;
            text-transform: uppercase; letter-spacing: .35px; width: 84px;
        }
        .kv .v { color: #1c2b2f; }
        .kv .v-strong { font-weight: bold; color: #075260; font-size: 12px; }

        /* ---------- Detalle de conceptos ---------- */
        .section-title {
            font-size: 11px; font-weight: bold; letter-spacing: 1.6px;
            color: #075260; text-transform: uppercase; padding: 0 0 4px 2px;
        }
        .detail { border: 1px solid #b8cfce; border-radius: 5px; }
        .detail thead th {
            background-color: #075260; color: #ffffff;
            font-size: 9px; font-weight: bold; letter-spacing: .4px;
            text-transform: uppercase; padding: 6px 8px;
            border-right: 1px solid #1a6b78;
        }
        .detail thead th:last-child { border-right: none; }
        .detail tbody td {
            padding: 6px 8px; font-size: 11.5px;
            line-height: 14px;
            border-bottom: 1px solid #dbe6e5; color: #1c2b2f;
            word-wrap: break-word;
        }
        .detail tbody tr.zebra td { background-color: #f3f7f7; }
        .detail .num { text-align: right; }
        .detail .concepto { font-weight: bold; color: #075260; }
        .detail .muted { color: #4a5c61; }
        .detail tr.total-row td {
            background-color: #d6ebe8; color: #075260; font-weight: bold;
            border-top: 2px solid #075260; border-bottom: none; font-size: 11.5px;
            padding: 6px 8px;
        }
        .tabla-paginada tbody tr { page-break-inside: avoid; }
        .tabla-paginada { table-layout: fixed; }

        /* ---------- Cómo pagar ---------- */
        .qr-img { width: 96px; height: 96px; }
        .qr-caption {
            font-size: 9.5px; color: #075260; text-transform: uppercase;
            font-weight: bold; padding-top: 4px; white-space: nowrap;
        }
        .note-text {
            font-size: 11px; line-height: 15px; color: #2b3b3f; word-wrap: break-word;
            border-left: 3px solid #075260; padding: 1px 0 1px 9px;
        }
        .note-text .hl { color: #075260; font-size: 11.5px; }

        /* ---------- Estado de cuenta ---------- */
        .acct { border: 1px solid #b8cfce; border-radius: 5px; }
        .acct .acct-head td {
            background-color: #e4eeed; border-bottom: 2px solid #075260;
            padding: 5px 12px; font-size: 10px; font-weight: bold;
            letter-spacing: 1.1px; color: #075260; text-transform: uppercase;
        }
        .acct .row td {
            padding: 6px 12px; font-size: 11.5px;
            border-bottom: 1px solid #e3edec; color: #2b3b3f;
        }
        .acct .row td.val { text-align: right; font-weight: bold; color: #1c2b2f; font-size: 11.5px; }
        .acct .row.disc td { color: #0a6b7c; font-weight: bold; }
        .acct .row.disc td.val { color: #0a6b7c; }
        .acct .row.disc-total td { background-color: #d6ebe8; color: #075260; font-weight: bold; }
        .acct .row.disc-total td.val { color: #075260; font-size: 12px; }
        .acct .grand td {
            background-color: #d6ebe8; color: #075260; font-weight: bold;
            font-size: 11.5px; padding: 7px 12px;
        }
        .acct .grand td.val {
            text-align: right; font-size: 14px;
            color: #075260; padding-right: 13px;
        }

        /* ---------- Pie de página ---------- */
        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -70px;
            width: 100%;
            height: 60px;
        }
        .footer .f-line {
            border-top: 2.5px solid #075260;
            font-size: 1px; line-height: 1px; height: 1px;
        }
        .footer-logo  { height: 22px; vertical-align: middle; margin-right: 4px; }
        .footer-brand { font-size: 10.5px; font-weight: bold; color: #075260; }
        .footer-sub   { font-size: 9.5px; color: #4a5c61; }
        .footer-meta  { font-size: 9.5px; color: #4a5c61; line-height: 12px; }
    </style>
</head>

<body>
    {{-- ================= ENCABEZADO (se repite en cada página) ================= --}}
    <table>
        <thead>
            <tr>
                <td style="padding-top: 8px;">
                    <table>
                        <tr>
                            <td style="width: 60%;">
                                <table>
                                    <tr>
                                        <td style="width: 60px;">
                                            @if ($empresa->logo)
                                                <img src="https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/{{ $empresa->logo }}" class="logo-img">
                                            @else
                                                <img class="logo-img" src="{{ $logoLocal }}">
                                            @endif
                                        </td>
                                        <td style="padding-left: 8px;">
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

                            <td class="t-right" style="width: 40%; padding-left: 9px;">
                                <div class="doc-label">Documento</div>
                                <div class="doc-title">Cuenta de Cobro</div>
                                <div class="spacer-sm">&nbsp;</div>
                                <div class="doc-number"># {{ $totales->consecutivo }}</div>
                                <div style="height: 5px; font-size: 1px; line-height: 1px;">&nbsp;</div>
                                <span class="doc-date-label">Periodo&nbsp;</span>
                                <span class="doc-date-value">{{ str_replace(' - ', ' ', $totales->fecha_texto) }}</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </thead>
    </table>

    {{-- ================= PROPIETARIO + TOTAL A PAGAR ================= --}}
    @if(!empty($nit))
    <table>
        <tr><td class="spacer"></td></tr>
        <tr>
            <td class="top" style="width: 55%; padding-right: 6px;">
                <div class="card" style="height: 150px;">
                    <table>
                        <tr><td class="card-head">Propietario</td></tr>
                        <tr><td class="owner-name">{{ $nit->nombre_nit }}</td></tr>
                        <tr>
                            <td>
                                <table class="kv">
                                    <tr>
                                        <td class="k">Documento</td>
                                        <td class="v">{{ $nit->tipo_documento }} N° {{ $nit->numero_documento }}</td>
                                    </tr>
                                    @if($nit->apartamentos)
                                    <tr>
                                        <td class="k">Inmueble(s)</td>
                                        <td class="v v-strong">{{ $nit->apartamentos }}</td>
                                    </tr>
                                    @endif
                                    @if($nit->direccion)
                                    <tr>
                                        <td class="k">Dirección</td>
                                        <td class="v">{{ $nit->direccion }}@if($nit->ciudad) — {{ $nit->ciudad }}@endif</td>
                                    </tr>
                                    @endif
                                    @if($nit->telefono)
                                    <tr>
                                        <td class="k">Teléfono</td>
                                        <td class="v">{{ $nit->telefono }}</td>
                                    </tr>
                                    @endif
                                    @if($nit->email)
                                    <tr>
                                        <td class="k">Email</td>
                                        <td class="v">{{ $nit->email }}</td>
                                    </tr>
                                    @endif
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>

            <td class="top" style="width: 45%; padding-left: 6px;">
                <div class="hero">
                    <table>
                        <tr><td class="hero-label">Total a pagar</td></tr>
                        <tr><td class="hero-amount">$ {{ $fmt($totales->saldo_final) }}</td></tr>
                        <tr>
                            <td class="hero-badge">
                                @if($aFavor)
                                    <span class="badge badge-ok">Saldo a favor</span>
                                @elseif($alDia)
                                    <span class="badge badge-ok">Al día</span>
                                @else
                                    <span class="badge badge-pend">Pendiente de pago</span>
                                @endif
                            </td>
                        </tr>
                        @if(!empty($totales->fecha_manual) || !empty($totales->fecha_plazo))
                        <tr>
                            <td>
                                <table class="hero-dates">
                                    @if(!empty($totales->fecha_manual))
                                    <tr>
                                        <td class="dl">Expedición</td>
                                        <td class="dv">{{ $fecha($totales->fecha_manual) }}</td>
                                    </tr>
                                    @endif
                                    @if(!empty($totales->fecha_plazo))
                                    <tr>
                                        <td class="dl">Pague hasta</td>
                                        <td class="dv dv-warn">{{ $fecha($totales->fecha_plazo) }}</td>
                                    </tr>
                                    @endif
                                </table>
                            </td>
                        </tr>
                        @endif
                    </table>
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
                                <th class="t-right" style="width: 13.5%;">Valor factura</th>
                                <th class="t-right" style="width: 13.5%;">Ant. / Pagos</th>
                                <th class="t-right" style="width: 13.5%;">Saldo final</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cuentas as $cuenta)
                                <tr class="{{ $loop->even ? 'zebra' : '' }}">
                                    <td class="concepto">{{ $short($cuenta->concepto, 50) }}</td>
                                    <td class="muted">{{ $periodo($cuenta->documento_referencia) }}</td>
                                    <td class="num">{{ $fmt($cuenta->saldo_anterior) }}</td>
                                    <td class="num">{{ $fmt($cuenta->total_facturas) }}</td>
                                    <td class="num">{{ $fmt($cuenta->total_abono) }}</td>
                                    <td class="num" style="font-weight: bold;">{{ $fmt($cuenta->saldo_final) }}</td>
                                </tr>
                            @endforeach

                            <tr class="total-row">
                                <td>TOTAL</td>
                                <td>{{ count($cuentas) }} {{ count($cuentas) == 1 ? 'ítem' : 'ítems' }}</td>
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

    {{-- ================= CÓMO PAGAR + ESTADO DE CUENTA ================= --}}
    @if($has_left || $show_estado)
    <table style="page-break-inside: avoid;">
        <tr><td class="spacer"></td></tr>
        <tr>
            @if($has_left)
            <td class="top" style="{{ $show_estado ? 'width: 52%; padding-right: 7px;' : 'width: 100%;' }}">
                <div class="card">
                    <table>
                        <tr><td class="card-head" colspan="2">Cómo pagar</td></tr>
                        <tr>
                            @if($has_qr)
                            <td class="t-center top" style="width: 120px; padding: 9px 5px 8px 10px;">
                                <img src="{{ $qrFactura }}" class="qr-img" alt="QR">
                                <div class="qr-caption">Escanea para pagar</div>
                            </td>
                            @endif
                            <td class="top" style="padding: 9px 10px 8px 6px;">
                                @if($has_texto1)
                                    <div class="note-text">{!! $nota($texto_1) !!}</div>
                                @endif
                                @if($has_texto1 && $has_texto2)
                                    <div class="spacer-sm">&nbsp;</div>
                                @endif
                                @if($has_texto2)
                                    <div class="note-text">{!! $nota($texto_2) !!}</div>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
            @endif

            @if($show_estado)
            <td class="top" style="{{ $has_left ? 'width: 48%; padding-left: 7px;' : 'width: 100%;' }}">
                <div class="acct">
                    <table>
                        <thead>
                            <tr class="acct-head"><td colspan="2">Estado de cuenta</td></tr>
                        </thead>
                        <tbody>
                            <tr class="row">
                                <td>Saldo anterior</td>
                                <td class="val">$ {{ $fmt($totales->saldo_anterior) }}</td>
                            </tr>
                            <tr class="row">
                                <td>Valor mensual</td>
                                <td class="val">$ {{ $fmt($totales->total_facturas) }}</td>
                            </tr>
                            @if ((float) $totales->total_abono > 0)
                            <tr class="row">
                                <td>Anticipos / Pagos</td>
                                <td class="val">- $ {{ $fmt($totales->total_abono) }}</td>
                            </tr>
                            @endif
                            @if ((float) ($totales->total_anticipos ?? 0) > 0)
                            <tr class="row">
                                <td>Anticipos disponibles</td>
                                <td class="val">$ {{ $fmt($totales->total_anticipos) }}</td>
                            </tr>
                            @endif

                            @if ($has_descuentos)
                                @foreach ($descuentos as $descuento)
                                    <tr class="row disc">
                                        <td>Descuento pronto pago hasta el {{ $fecha($descuento['fecha_limite']) }}</td>
                                        <td class="val">- $ {{ $fmt($totales->saldo_final - $descuento['descuento']) }}</td>
                                    </tr>
                                    <tr class="row disc-total">
                                        <td>Total con descuento</td>
                                        <td class="val">$ {{ $fmt($descuento['descuento']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="row">
                                    <td style="font-weight: bold;">Total sin descuento</td>
                                    <td class="val">$ {{ $fmt($totales->saldo_final) }}</td>
                                </tr>
                            @else
                                <tr class="grand">
                                    <td>Total a pagar</td>
                                    <td class="val">$ {{ $fmt($totales->saldo_final) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </td>
            @endif
        </tr>
    </table>
    @endif

    {{-- ================= NUMERACIÓN DE PÁGINAS (solo si hay más de una) ================= --}}
    <script type="text/php">
        if ( isset($pdf) ) {
            $pdf->page_script('
                if ($PAGE_COUNT > 1) {
                    $font = $fontMetrics->get_font("Helvetica", "normal");
                    $txt  = "Página $PAGE_NUM de $PAGE_COUNT";
                    $w    = $fontMetrics->get_text_width($txt, $font, 9);
                    $pdf->text($pdf->get_width() - 26 - $w, $pdf->get_height() - 24, $txt, $font, 9, array(0.27, 0.34, 0.29));
                }
            ');
        }
    </script>

    {{-- ================= PIE DE PÁGINA ================= --}}
    <table class="footer">
        <tr><td colspan="2" class="f-line">&nbsp;</td></tr>
        <tr>
            <td style="padding-top: 6px; width: 55%; vertical-align: top;">
                <img src="{{ $logoLocal }}" class="footer-logo">
                <span class="footer-brand">Portafolio ERP</span>
                <span class="footer-sub">&nbsp;·&nbsp;Máximo PH</span><br>
                <span class="footer-meta">Generado el {{ $fecha_pdf }}</span>
            </td>
            <td class="t-right" style="padding-top: 6px; vertical-align: top;">
                <span class="footer-meta">
                    Documento generado por Portafolio ERP<br>
                    www.portafolioerp.com
                </span>
            </td>
        </tr>
    </table>

</body>

</html>
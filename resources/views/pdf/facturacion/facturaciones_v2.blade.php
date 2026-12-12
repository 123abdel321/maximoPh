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

        // ---------- Imagen de temporada (OPCIONAL) ----------
        // Pasa desde el controlador:
        //   'imagenTemporada' => public_path('img/temporada/navidad.png')   (ruta local, URL o data:image/...)
        //   'saludoTemporada' => 'Oasis de Alameda les desea una feliz Navidad y un próspero año.'
        // Si no se envía, la columna simplemente no aparece y las otras se reparten el ancho.
        $imgTemporada   = $imagenTemporada ?? null;
        $saludoTemporada = $saludoTemporada ?? '';
        $has_season     = !empty($imgTemporada);

        // ---------- Columnas de la fila inferior (ancho proporcional) ----------
        $cols = [];
        if ($has_season) $cols[] = ['k' => 'season', 'w' => 24];
        if ($has_left)   $cols[] = ['k' => 'pay',    'w' => 30];
        if ($show_estado) $cols[] = ['k' => 'est',   'w' => 46];
        $sumW = array_sum(array_column($cols, 'w')) ?: 1;

        // Zebra del estado de cuenta (filas impares con fondo suave)
        $z  = 0;
        $zb = function () use (&$z) { $z++; return ($z % 2) ? 'odd' : ''; };
    @endphp

    <style>
        @page { margin: 26px 24px 92px 24px; }

        body {
            margin: 0;
            font-family: "Helvetica", "DejaVu Sans", sans-serif;
            font-size: 11px;
            line-height: 14px;
            color: #182f49;
            width: 100%;
        }

        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: middle; }
        thead { display: table-header-group; }

        .t-left   { text-align: left; }
        .t-center { text-align: center; }
        .t-right  { text-align: right; }
        .top      { vertical-align: top; }
        .spacer    { height: 12px; font-size: 1px; line-height: 1px; }
        .spacer-sm { height: 6px;  font-size: 1px; line-height: 1px; }

        /* ---------- Barra superior (todas las páginas) ---------- */
        .topbar {
            position: fixed;
            top: -26px;
            left: -24px;
            width: 1000px;
            height: 8px;
            background-color: #143662;
        }

        /* ---------- Títulos de tarjeta ---------- */
        .h2 {
            font-size: 10.5px; font-weight: bold; letter-spacing: 1px;
            text-transform: uppercase; color: #20558d; padding-bottom: 6px;
        }

        /* ---------- Encabezado ---------- */
        .logo-img { height: 52px; max-height: 52px; }
        .empresa-nombre {
            font-size: 16px; font-weight: bold; color: #20558d;
            line-height: 1.15; padding-bottom: 3px;
        }
        .empresa-datos { font-size: 10.5px; line-height: 1.45; color: #182f49; }
        .empresa-datos b { color: #143662; }

        .doc-title { font-size: 24px; font-weight: bold; color: #20558d; line-height: 1.1; }
        .doc-sub   { font-size: 12px; font-weight: bold; color: #182f49; padding-top: 3px; }

        /* ---------- Tarjetas ---------- */
        .card {
            border: 1px solid #d2e0ef;
            border-radius: 9px;
            padding: 12px 14px;
            background-color: #ffffff;
        }
        .card-owner   { background-color: #edf4fc; }
        .card-balance { background-color: #143662; border: 1px solid #143662; color: #ffffff; }

        .owner-name { font-size: 15px; font-weight: bold; color: #182f49; line-height: 18px; padding-bottom: 2px; }
        .owner-line { font-size: 11px; line-height: 15px; color: #182f49; }

        /* ---------- Total a pagar ---------- */
        .card-balance .h2 { color: #d8e9ff; }
        .hero-amount { color: #ffffff; font-weight: bold; font-size: 30px; line-height: 34px; letter-spacing: -.3px; }
        .hero-badge  { text-align: right; }

        .badge {
            display: inline-block; padding: 3px 11px; border-radius: 10px;
            font-size: 10px; font-weight: bold;
        }
        .badge-ok   { background-color: #d8e9ff; color: #143662; }
        .badge-pend { background-color: #f6e3bf; color: #7a4a0a; }

        .hero-dates td { padding: 3px 0; font-size: 11px; color: #ffffff; }
        .hero-dates .dv { text-align: right; font-weight: bold; }

        /* ---------- Detalle de conceptos ---------- */
        .section-title {
            font-size: 10.5px; font-weight: bold; letter-spacing: 1px;
            color: #20558d; text-transform: uppercase; padding: 0 0 5px 1px;
        }
        .detail { border: 1px solid #d2e0ef; border-radius: 6px; }
        .detail thead th {
            background-color: #20558d; color: #ffffff;
            font-size: 9.5px; font-weight: bold;
            padding: 7px 8px;
        }
        .detail tbody td {
            padding: 7px 8px; font-size: 11.5px;
            line-height: 14px;
            border-bottom: 1px solid #d2e0ef; color: #182f49;
            word-wrap: break-word;
        }
        .detail .num { text-align: right; white-space: nowrap; }
        .detail .concepto { font-weight: bold; }
        .detail .muted { color: #182f49; }
        .detail tr.total-row td {
            background-color: #edf4fc; color: #143662; font-weight: bold;
            border-bottom: none; font-size: 11.5px;
        }
        .tabla-paginada tbody tr { page-break-inside: avoid; }
        .tabla-paginada { table-layout: fixed; }

        /* ---------- Fila inferior ---------- */
        .season-img { width: 135px; }
        .season-caption { font-size: 10.5px; font-weight: bold; line-height: 14px; color: #182f49; padding-top: 6px; }

        .qr-img { width: 92px; height: 92px; }
        .qr-caption {
            font-size: 9px; color: #20558d; text-transform: uppercase;
            font-weight: bold; padding-top: 3px;
        }
        .note-text { font-size: 11px; line-height: 15px; color: #182f49; word-wrap: break-word; }
        .note-text .hl, .bank .hl { color: #143662; font-size: 11.5px; }
        .bank {
            background-color: #edf4fc; border-radius: 6px;
            padding: 8px 9px; font-size: 11px; line-height: 15px; color: #182f49;
            word-wrap: break-word;
        }

        /* ---------- Estado de cuenta ---------- */
        .acct { width: 100%; }
        .acct td { padding: 6px 8px; font-size: 11px; color: #182f49; }
        .acct td.val { text-align: right; font-weight: bold; white-space: nowrap; }
        .acct tr.odd td { background-color: #edf4fc; }
        .acct tr.strong td { font-weight: bold; color: #143662; }
        .acct tr.grand td { background-color: #edf4fc; font-weight: bold; color: #143662; font-size: 12px; padding: 8px; }
        .acct tr.grand td.val { font-size: 14px; }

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
            border-top: 1px solid #d2e0ef;
            font-size: 1px; line-height: 1px; height: 1px;
        }
        .footer-logo  { height: 20px; vertical-align: middle; margin-right: 4px; }
        .footer-brand { font-size: 10.5px; font-weight: bold; color: #182f49; }
        .footer-sub   { font-size: 9.5px; color: #4a5c61; }
        .footer-meta  { font-size: 9.5px; color: #4a5c61; line-height: 12px; }
    </style>
</head>

<body>
    <div class="topbar">&nbsp;</div>

    {{-- ================= ENCABEZADO (se repite en cada página) ================= --}}
    <table>
        <thead>
            <tr>
                <td style="padding-top: 4px;">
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
                                <div class="doc-title">Cuenta de cobro</div>
                                <div class="doc-sub">N.º {{ $totales->consecutivo }} / {{ str_replace(' - ', ' ', $totales->fecha_texto) }}</div>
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
            <td class="top" style="width: 58%; padding-right: 6px;">
                <div class="card card-owner" style="height: 100px;">
                    <div class="h2">Propietario</div>
                    <div class="owner-name">{{ $nit->nombre_nit }}</div>
                    @if($nit->apartamentos)
                        <div class="owner-line">{{ $nit->apartamentos }}</div>
                    @endif
                    <div class="owner-line">{{ $nit->tipo_documento }} N.º {{ $nit->numero_documento }}</div>
                    @if($nit->telefono || $nit->email)
                        <div class="owner-line">{{ $nit->telefono }}@if($nit->telefono && $nit->email) &nbsp;·&nbsp; @endif{{ $nit->email }}</div>
                    @endif
                    @if($nit->direccion)
                        <div class="owner-line">{{ $nit->direccion }}@if($nit->ciudad) — {{ $nit->ciudad }}@endif</div>
                    @endif
                </div>
            </td>

            <td class="top" style="width: 42%; padding-left: 6px;">
                <div class="card card-balance" style="height: 100px;">
                    <div class="h2">Total a pagar</div>
                    <table>
                        <tr>
                            <td class="hero-amount">$ {{ $fmt($totales->saldo_final) }}</td>
                            <td class="hero-badge">
                                @if($aFavor)
                                    <span class="badge badge-ok">Saldo a favor</span>
                                @elseif($alDia)
                                    <span class="badge badge-ok">Al día</span>
                                @else
                                    <span class="badge badge-pend">Pendiente</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                    @if(!empty($totales->fecha_manual) || !empty($totales->fecha_plazo))
                    <table class="hero-dates" style="margin-top: 6px;">
                        @if(!empty($totales->fecha_manual))
                        <tr>
                            <td>Expedición</td>
                            <td class="dv">{{ $fecha($totales->fecha_manual) }}</td>
                        </tr>
                        @endif
                        @if(!empty($totales->fecha_plazo))
                        <tr>
                            <td>Pague hasta</td>
                            <td class="dv">{{ $fecha($totales->fecha_plazo) }}</td>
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
                                <th class="t-right" style="width: 13.5%;">Valor factura</th>
                                <th class="t-right" style="width: 13.5%;">Ant. / Pagos</th>
                                <th class="t-right" style="width: 13.5%;">Saldo final</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cuentas as $cuenta)
                                <tr>
                                    <td class="concepto">{{ $short($cuenta->concepto, 50) }}</td>
                                    <td class="muted">{{ $periodo($cuenta->documento_referencia) }}</td>
                                    <td class="num">{{ $fmt($cuenta->saldo_anterior) }}</td>
                                    <td class="num">{{ $fmt($cuenta->total_facturas) }}</td>
                                    <td class="num">{{ $fmt($cuenta->total_abono) }}</td>
                                    <td class="num" style="font-weight: bold;">{{ $fmt($cuenta->saldo_final) }}</td>
                                </tr>
                            @endforeach

                            <tr class="total-row">
                                <td>Total</td>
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

    {{-- ================= IMAGEN DE TEMPORADA + CÓMO PAGAR + ESTADO DE CUENTA ================= --}}
    @if(count($cols))
    <table style="page-break-inside: avoid;">
        <tr><td class="spacer" colspan="{{ count($cols) }}"></td></tr>
        <tr>
            @foreach($cols as $c)
            <td class="top" style="width: {{ round($c['w'] / $sumW * 100, 2) }}%; padding-left: {{ $loop->first ? 0 : 5 }}px; padding-right: {{ $loop->last ? 0 : 5 }}px;">

                {{-- ---- Imagen de temporada ---- --}}
                @if($c['k'] === 'season')
                <div class="card t-center">
                    <img src="{{ $imgTemporada }}" class="season-img" alt="">
                    @if(!empty($saludoTemporada))
                        <div class="season-caption">{{ $saludoTemporada }}</div>
                    @endif
                </div>

                {{-- ---- Cómo pagar ---- --}}
                @elseif($c['k'] === 'pay')
                <div class="card">
                    <div class="h2">Cómo pagar</div>
                    @if($has_qr)
                        <div class="t-center">
                            <img src="{{ $qrFactura }}" class="qr-img" alt="QR">
                            <div class="qr-caption">Escanea para pagar</div>
                        </div>
                        @if($has_texto1 || $has_texto2)
                            <div class="spacer">&nbsp;</div>
                        @endif
                    @endif
                    @if($has_texto1)
                        <div class="note-text">{!! $nota($texto_1) !!}</div>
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
                    <div class="h2" style="padding-left: 6px;">Estado de cuenta</div>
                    <table class="acct">
                        <tr class="{{ $zb() }}">
                            <td>Saldo anterior</td>
                            <td class="val">$ {{ $fmt($totales->saldo_anterior) }}</td>
                        </tr>
                        <tr class="{{ $zb() }}">
                            <td>Valor mensual</td>
                            <td class="val">$ {{ $fmt($totales->total_facturas) }}</td>
                        </tr>
                        @if ((float) $totales->total_abono > 0)
                        <tr class="{{ $zb() }}">
                            <td>Anticipos / Pagos</td>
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
                                <tr class="{{ $zb() }}">
                                    <td>Descuento pronto pago hasta el {{ $fecha($descuento['fecha_limite']) }}</td>
                                    <td class="val">- $ {{ $fmt($totales->saldo_final - $descuento['descuento']) }}</td>
                                </tr>
                                <tr class="strong {{ $zb() }}">
                                    <td>Total con descuento</td>
                                    <td class="val">$ {{ $fmt($descuento['descuento']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="strong {{ $zb() }}">
                                <td>Total sin descuento</td>
                                <td class="val">$ {{ $fmt($totales->saldo_final) }}</td>
                            </tr>
                        @else
                            <tr class="grand">
                                <td>Total a pagar</td>
                                <td class="val">$ {{ $fmt($totales->saldo_final) }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
                @endif

            </td>
            @endforeach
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
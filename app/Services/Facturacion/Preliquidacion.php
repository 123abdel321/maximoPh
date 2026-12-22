<?php

namespace App\Services\Facturacion;

use DB;
use Carbon\Carbon;

/**
 * Facturación 2.0 — previsualización del periodo.
 *
 * Calcula lo que se facturaría a cada copropietario SIN escribir nada:
 * administración, cuotas extras y multas, intereses, anticipos, morosidad y pronto pago.
 * Todo sale de pocas consultas en bloque (no una por nit) y deja avisos de lo que está mal configurado.
 */
final class Preliquidacion
{
    public const MOROSO_PEQUENO = 1000; // saldos menores que esto suelen ser residuos de redondeo
    public const MARCA = 'facturacion2'; // facturacions.mensajes de lo que genera la 2.0

    private array $entorno = [];
    private ?string $inicio = null;   // Y-m-01 del periodo
    private ?string $periodo = null;  // Y-m
    private array $conceptos = [];    // id => concepto
    private array $conceptoPorCuenta = []; // id_cuenta_cobrar => concepto
    private array $cuentas = [];      // id => {id, cuenta, nombre, tipos[]}
    private array $avisos = [];       // clave => aviso
    private array $contable = [];     // id_nit => datos para escribir la factura
    private array $estado = [];       // qué hay generado del periodo

    public function __construct()
    {
        $this->entorno = DB::connection('max')->table('entornos')->pluck('valor', 'nombre')->all();

        $periodo = $this->entorno['periodo_facturacion'] ?? null;
        if ($periodo) {
            $fecha = Carbon::parse(strlen($periodo) === 7 ? "{$periodo}-01" : $periodo)->startOfMonth();
            $this->inicio = $fecha->format('Y-m-d');
            $this->periodo = $fecha->format('Y-m');
        }
    }

    public function inicio(): ?string
    {
        return $this->inicio;
    }

    public function entorno(): array
    {
        return $this->entorno;
    }

    public function conceptos(): array
    {
        return $this->conceptos;
    }

    public function cuenta($id): ?object
    {
        return $this->cuentas[$id] ?? null;
    }

    /** Datos para el generador, por nit (después de calcular). */
    public function contable(int $idNit): ?object
    {
        return $this->contable[$idNit] ?? null;
    }

    /** Lo que ya hay generado del periodo y con qué versión. */
    public function estado(): array
    {
        if ($this->estado || !$this->inicio) return $this->estado;

        $facturas = DB::connection('max')->table('facturacions')->where('fecha_manual', $this->inicio)
            ->selectRaw("COUNT(*) AS total, SUM(mensajes = ?) AS v2", [self::MARCA])->first();
        $total = (int) ($facturas->total ?? 0);
        $v2 = (int) ($facturas->v2 ?? 0);

        $causadas = 0;
        if ($total) {
            $tokens = DB::connection('max')->table('facturacions')->where('fecha_manual', $this->inicio)->whereNotNull('token_factura')->pluck('token_factura');
            foreach ($tokens->chunk(1000) as $lote) {
                $causadas += DB::connection('sam')->table('fac_documentos')->whereIn('token_factura', $lote->all())->distinct()->count('token_factura');
            }
        }

        return $this->estado = [
            'generado' => $total > 0,
            'version' => !$total ? null : ($v2 === $total ? '2.0' : ($v2 ? 'mixta' : 'actual')),
            'facturas' => $total,
            'causadas' => $causadas,
        ];
    }

    public function calcular(): array
    {
        if (!$this->inicio) {
            $this->aviso('sin_periodo', 'mal', 'No hay periodo de facturación configurado en el entorno.');
            return $this->resultado([]);
        }

        $this->conceptos = DB::connection('max')->table('concepto_facturacions')->orderBy('id')->get()->keyBy('id')->all();
        foreach ($this->conceptos as $concepto) {
            if ($concepto->id_cuenta_cobrar && !isset($this->conceptoPorCuenta[$concepto->id_cuenta_cobrar])) {
                $this->conceptoPorCuenta[$concepto->id_cuenta_cobrar] = $concepto;
            }
        }

        $inmuebles = $this->inmuebles();
        $cuotas = $this->cuotas();

        $ids = collect($inmuebles)->pluck('id_nit')->merge(collect($cuotas)->pluck('id_nit'))
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        $this->cargarCuentas();
        $this->validarConfiguracion($inmuebles, $cuotas);

        $nits = $ids ? DB::connection('sam')->table('nits')->whereIntegerInRaw('id', $ids)->get([
            'id', 'numero_documento', 'digito_verificacion', 'razon_social', 'primer_nombre', 'otros_nombres',
            'primer_apellido', 'segundo_apellido', 'apartamentos', 'email', 'email_1', 'email_2', 'telefono_1', 'telefono_2',
        ])->keyBy('id')->all() : [];

        $cartera = $ids ? $this->cartera($ids)->groupBy('id_nit')->all() : [];
        $anticipos = $ids ? $this->anticipos($ids) : [];

        $inmueblesPorNit = collect($inmuebles)->groupBy('id_nit')->all();
        $cuotasPorNit = collect($cuotas)->groupBy('id_nit')->all();

        $filas = [];
        foreach ($ids as $idNit) {
            $filas[] = $this->nit(
                $idNit,
                $nits[$idNit] ?? null,
                $inmueblesPorNit[$idNit] ?? collect(),
                $cuotasPorNit[$idNit] ?? collect(),
                $cartera[$idNit] ?? collect(),
                $anticipos[$idNit] ?? []
            );
        }

        $this->avisosGenerales($filas);

        return $this->resultado($filas, $this->porConcepto($filas, $cartera));
    }

    /* ---------------------------------------------------------------- datos */

    private function inmuebles(): array
    {
        $validarEntrega = intval($this->entorno['validar_fecha_entrega_causacion'] ?? 0);

        return DB::connection('max')->table('inmueble_nits AS IN')
            ->leftJoin('inmuebles AS INM', 'IN.id_inmueble', 'INM.id')
            ->leftJoin('zonas AS ZO', 'INM.id_zona', 'ZO.id')
            ->whereRaw('CAST(IN.valor_total AS DECIMAL(15,2)) > 0')
            ->when($validarEntrega, fn ($q) => $q->where(fn ($q) => $q
                ->whereNull('INM.fecha_entrega')->orWhere('INM.fecha_entrega', '<', $this->inicio)))
            ->get([
                'IN.id_nit', 'IN.id_inmueble', 'IN.valor_total', 'IN.paga_administracion', 'IN.tipo',
                'INM.id AS existe', 'INM.nombre', 'INM.id_concepto_facturacion', 'INM.coeficiente',
                'ZO.id AS id_zona', 'ZO.nombre AS zona', 'ZO.id_centro_costos',
            ])->all();
    }

    private function cuotas(): array
    {
        return DB::connection('max')->table('cuotas_multas AS CM')
            ->leftJoin('inmuebles AS INM', 'CM.id_inmueble', 'INM.id')
            ->leftJoin('zonas AS ZO', 'INM.id_zona', 'ZO.id')
            ->whereRaw('LEFT(CM.fecha_inicio, 7) <= ?', [$this->periodo])
            ->whereRaw('LEFT(CM.fecha_fin, 7) >= ?', [$this->periodo])
            ->whereRaw('CAST(CM.valor_total AS DECIMAL(15,2)) > 0')
            ->get([
                'CM.id', 'CM.id_nit', 'CM.id_inmueble', 'CM.id_concepto_facturacion', 'CM.valor_total', 'CM.observacion',
                'INM.id AS existe', 'INM.nombre', 'ZO.nombre AS zona', 'ZO.id_centro_costos',
            ])->all();
    }

    /** Cuentas que usa la facturación, con sus tipos (3 por cobrar, 4/8 anticipos). */
    private function cargarCuentas(): void
    {
        $ids = collect($this->conceptos)->flatMap(fn ($c) => [$c->id_cuenta_cobrar, $c->id_cuenta_ingreso, $c->id_cuenta_gasto])
            ->merge([
                $this->entorno['id_cuenta_intereses'] ?? null,
                $this->entorno['id_cuenta_ingreso_intereses'] ?? null,
                $this->entorno['id_cuenta_anticipos'] ?? null,
            ])->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if (!$ids) return;

        $tipos = DB::connection('sam')->table('plan_cuentas_tipos')->whereIntegerInRaw('id_cuenta', $ids)
            ->get(['id_cuenta', 'id_tipo_cuenta'])->groupBy('id_cuenta');

        foreach (DB::connection('sam')->table('plan_cuentas')->whereIntegerInRaw('id', $ids)->get(['id', 'cuenta', 'nombre']) as $cuenta) {
            $cuenta->tipos = ($tipos[$cuenta->id] ?? collect())->pluck('id_tipo_cuenta')->map(fn ($t) => (int) $t)->all();
            $this->cuentas[$cuenta->id] = $cuenta;
        }
    }

    private function esCuentaAnticipo($idCuenta): bool
    {
        $cuenta = $this->cuentas[$idCuenta] ?? null;
        return $cuenta && array_intersect([4, 8], $cuenta->tipos);
    }

    /**
     * Cartera por documento. "saldo": hoy (cuenta los pagos de este mes a deudas viejas);
     * "saldo_corte": al cierre del mes anterior (base de intereses).
     * Solo documentos de meses anteriores: lo del periodo, si ya se generó, no cuenta.
     */
    private function cartera(array $ids)
    {
        $cuentas = DB::connection('sam')->table('plan_cuentas_tipos')->where('id_tipo_cuenta', 3)->pluck('id_cuenta')
            ->merge(array_keys($this->conceptoPorCuenta))
            ->merge([$this->entorno['id_cuenta_intereses'] ?? null])
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if (!$cuentas) return collect();

        $saldo = 'IF(PC.naturaleza_cuenta = 0, DG.debito - DG.credito, DG.credito - DG.debito)';

        return DB::connection('sam')->table('documentos_generals AS DG')
            ->join('plan_cuentas AS PC', 'DG.id_cuenta', 'PC.id')
            ->where('DG.anulado', 0)
            ->whereIntegerInRaw('DG.id_cuenta', $cuentas)
            ->whereIntegerInRaw('DG.id_nit', $ids)
            ->groupBy('DG.id_nit', 'DG.id_cuenta', 'DG.documento_referencia')
            ->havingRaw('fecha < ?', [$this->inicio])
            ->havingRaw('(ABS(saldo) >= 0.01 OR ABS(saldo_corte) >= 0.01)')
            ->selectRaw("DG.id_nit, DG.id_cuenta, DG.documento_referencia, MIN(DG.fecha_manual) AS fecha,
                SUM({$saldo}) AS saldo,
                SUM(IF(DG.fecha_manual < ?, {$saldo}, 0)) AS saldo_corte", [$this->inicio])
            ->get();
    }

    /**
     * Anticipos disponibles por nit, documento por documento (contra cada uno se cruza).
     * No cuenta lo que la propia facturación de este periodo ya movió (comprobante de ventas
     * desde el inicio del periodo): así la vista previa no cambia después de generar.
     *
     * Cada anticipo trae su cuenta: el cruce se hace contra la cuenta donde está, no contra la del entorno.
     *
     * @return array<int, array<int, array{id_cuenta: int, documento_referencia: string, saldo: float}>>
     */
    private function anticipos(array $ids): array
    {
        $cuentas = DB::connection('sam')->table('plan_cuentas_tipos')->whereIn('id_tipo_cuenta', [4, 8])->pluck('id_cuenta')
            ->merge([$this->entorno['id_cuenta_anticipos'] ?? null])
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if (!$cuentas) return [];

        $ventas = (int) ($this->entorno['id_comprobante_ventas'] ?? 0);

        $filas = DB::connection('sam')->table('documentos_generals AS DG')
            ->join('plan_cuentas AS PC', 'DG.id_cuenta', 'PC.id')
            ->where('DG.anulado', 0)
            ->whereIntegerInRaw('DG.id_cuenta', $cuentas)
            ->whereIntegerInRaw('DG.id_nit', $ids)
            ->where(fn ($q) => $q->where('DG.fecha_manual', '<', $this->inicio)->orWhere('DG.id_comprobante', '<>', $ventas))
            ->where('DG.fecha_manual', '<=', Carbon::parse($this->inicio)->endOfMonth()->format('Y-m-d 23:59:59')) // un pago posterior no cruza un periodo pasado
            ->groupBy('DG.id_nit', 'DG.id_cuenta', 'DG.documento_referencia')
            ->havingRaw('saldo >= 0.01')
            ->orderBy('fecha')
            ->selectRaw('DG.id_nit, DG.id_cuenta, DG.documento_referencia, MIN(DG.fecha_manual) AS fecha,
                SUM(IF(PC.naturaleza_cuenta = 0, DG.debito - DG.credito, DG.credito - DG.debito)) AS saldo')
            ->get();

        $porNit = [];
        foreach ($filas as $fila) {
            $porNit[(int) $fila->id_nit][] = ['id_cuenta' => (int) $fila->id_cuenta, 'documento_referencia' => (string) $fila->documento_referencia, 'saldo' => round((float) $fila->saldo, 2)];
        }
        return $porNit;
    }

    /* -------------------------------------------------------------- por nit */

    private function nit(int $idNit, ?object $nit, $inmuebles, $cuotas, $cartera, array $documentosAnticipo): array
    {
        $anticipos = round(array_sum(array_column($documentosAnticipo, 'saldo')), 2);

        $avisos = [];
        if (!$nit) $avisos[] = 'No existe en PortafolioERP: la factura no se puede causar.';

        $saldoAnterior = round((float) $cartera->sum('saldo'), 2);
        $moroso = $saldoAnterior - $anticipos >= 0.01;

        $diasEntorno = intval($this->entorno['dias_pronto_pago'] ?? 0);
        $descuentos = [];
        $diasPlazo = [];
        $sinProntoPorMora = false;

        $lineasInmuebles = [];
        foreach ($inmuebles as $i => $fila) {
            $concepto = $this->conceptos[$fila->id_concepto_facturacion] ?? null;
            $valor = (float) round($fila->valor_total);

            if (!$fila->existe) $avisos[] = 'Tiene un inmueble que ya no existe.';
            elseif (!$concepto) $avisos[] = "El inmueble {$fila->nombre} no tiene concepto de facturación.";

            $lineasInmuebles[] = [
                'id_concepto' => $concepto->id ?? null,
                'nombre' => $fila->nombre,
                'zona' => $fila->zona,
                'concepto' => $concepto->nombre_concepto ?? null,
                'coeficiente' => $fila->coeficiente !== null ? (float) $fila->coeficiente : null,
                'valor' => $valor,
                'no_paga_admon' => $fila->paga_administracion !== null && !$fila->paga_administracion,
            ];

            if ($concepto && ProntoPago::tieneDescuento($concepto) && $concepto->pronto_pago) {
                if (ProntoPago::aplica($concepto, $moroso)) {
                    $descuentos["i{$i}"] = ProntoPago::descuentoLinea($concepto, $valor);
                    $diasPlazo[] = ProntoPago::dias($concepto, $diasEntorno);
                } else {
                    $sinProntoPorMora = true;
                }
            }
        }

        $lineasCuotas = [];
        $totalCuotas = 0.0;
        $totalCuotasAnticipo = 0.0;
        foreach ($cuotas as $i => $fila) {
            $concepto = $this->conceptos[$fila->id_concepto_facturacion] ?? null;
            $valor = (float) round($fila->valor_total);
            if (!$concepto) {
                $avisos[] = 'Tiene una cuota extra o multa sin concepto: no se factura.';
                continue;
            }
            if (!$fila->existe) $avisos[] = "La cuota «{$concepto->nombre_concepto}» no tiene inmueble.";

            // Concepto cuyo ingreso es una cuenta de anticipos: se causa y queda como anticipo (no cambia lo que debe)
            $aAnticipo = $this->esCuentaAnticipo($concepto->id_cuenta_ingreso);

            $lineasCuotas[] = [
                'id_concepto' => (int) $concepto->id,
                'concepto' => $concepto->nombre_concepto,
                'inmueble' => $fila->nombre,
                'observacion' => $fila->observacion,
                'valor' => $valor,
                'a_anticipo' => $aAnticipo,
            ];

            if ($aAnticipo) {
                $totalCuotasAnticipo += $valor;
                continue;
            }
            $totalCuotas += $valor;

            if (ProntoPago::tieneDescuento($concepto) && $concepto->pronto_pago) {
                if (ProntoPago::aplica($concepto, $moroso)) {
                    $descuentos["c{$i}"] = ProntoPago::descuentoLinea($concepto, $valor);
                    $diasPlazo[] = ProntoPago::dias($concepto, $diasEntorno);
                } else {
                    $sinProntoPorMora = true;
                }
            }
        }

        $intereses = [];
        if (isset($this->cuentas[$this->entorno['id_cuenta_intereses'] ?? 0]) && isset($this->cuentas[$this->entorno['id_cuenta_ingreso_intereses'] ?? 0])) {
            $intereses = Intereses::calcular(
                $cartera,
                $this->conceptoPorCuenta,
                floatval($this->entorno['porcentaje_intereses_mora'] ?? 0),
                $this->redondeo('redondeo_intereses'),
                $this->inicio
            );
        }

        $totalInmuebles = (float) array_sum(array_column($lineasInmuebles, 'valor'));
        $totalIntereses = (float) array_sum(array_map(fn ($l) => $l->valor, $intereses));
        $periodo = $totalInmuebles + $totalCuotas + $totalIntereses;
        $aPagar = round($saldoAnterior + $periodo - $anticipos, 2);

        // Pronto pago: lo que mostraría la factura
        $descuento = 0.0;
        $fechaLimite = null;
        $dias = $diasPlazo ? min(array_filter($diasPlazo) ?: [0]) : 0;
        if ($descuentos && $dias > 0) {
            $descuento = max(0.0, Redondeo::aplicar(array_sum($descuentos), $this->redondeo('redondeo_pronto_pago')));
            $descuento = min($descuento, max(0.0, $aPagar));
            $fechaLimite = ProntoPago::fechaLimite($this->inicio, $dias);
        }
        $cubierto = $descuento > 0 && $aPagar - $descuento <= 0; // los anticipos ya lo cubren: se aplica al causar

        // Lo que necesita el generador para escribir la factura y su contabilidad
        $this->contable[$idNit] = (object) [
            'inmuebles' => $inmuebles,
            'cuotas' => $cuotas,
            'intereses' => $intereses,
            'anticipos' => $documentosAnticipo,
            'descuentos' => $cubierto ? Redondeo::repartir($descuento, $descuentos) : [],
            'existe_nit' => (bool) $nit,
        ];

        $email = collect([$nit->email ?? null, $nit->email_1 ?? null, $nit->email_2 ?? null])->first(fn ($e) => trim((string) $e) !== '');
        $celular = collect([$nit->telefono_1 ?? null, $nit->telefono_2 ?? null])->first(fn ($t) => trim((string) $t) !== '');

        if ($moroso && $saldoAnterior - $anticipos < self::MOROSO_PEQUENO) {
            $avisos[] = 'Es moroso por un saldo menor a $' . number_format(self::MOROSO_PEQUENO, 0, ',', '.') . ': revisa si es un residuo de redondeo.';
        }

        return [
            'id_nit' => $idNit,
            'nombre' => $nit ? $this->nombre($nit) : "Tercero #{$idNit}",
            'documento' => $nit->numero_documento ?? null,
            'apartamentos' => $nit->apartamentos ?? null,
            'email' => $email,
            'celular' => $celular,
            'inmuebles' => $lineasInmuebles,
            'cuotas' => $lineasCuotas,
            'intereses' => array_map(fn ($l) => [
                'concepto' => $l->nombre_concepto,
                'base' => $l->base,
                'tasa' => $l->tasa,
                'valor_fijo' => $l->valor_fijo,
                'valor' => $l->valor,
                'documentos' => count($l->documentos),
            ], $intereses),
            'saldo_anterior' => $saldoAnterior,
            'anticipos' => $anticipos,
            'moroso' => $moroso,
            'total_inmuebles' => $totalInmuebles,
            'total_cuotas' => $totalCuotas,
            'total_cuotas_anticipo' => $totalCuotasAnticipo,
            'total_intereses' => $totalIntereses,
            'total_periodo' => $periodo,
            'anticipo_cruzado' => min($anticipos + $totalCuotasAnticipo, max(0.0, $periodo - ($cubierto ? $descuento : 0))),
            'a_pagar' => $aPagar,
            'pronto_pago' => [
                'descuento' => $descuento,
                'fecha_limite' => $fechaLimite,
                'pagar' => $descuento > 0 ? max(0.0, $aPagar - $descuento) : null,
                'cubierto' => $cubierto,
                'sin_por_mora' => !$descuento && $sinProntoPorMora,
            ],
            'avisos' => array_values(array_unique($avisos)),
        ];
    }

    /* ------------------------------------------------------ por concepto */

    /**
     * Resumen por concepto: saldo anterior, lo que se facturaría y lo que ya está generado
     * en el periodo con la facturación actual (para comparar las dos versiones).
     */
    private function porConcepto(array $filas, array $cartera): array
    {
        $idIntereses = (int) ($this->entorno['id_cuenta_intereses'] ?? 0);
        $tasa = floatval($this->entorno['porcentaje_intereses_mora'] ?? 0);
        $vacia = fn ($nombre, $tipo) => ['nombre' => $nombre, 'tipo' => $tipo, 'items' => 0, 'saldo_anterior' => 0.0, 'a_facturar' => 0.0, 'causado' => 0.0, 'items_causados' => 0];

        $conceptos = [];
        $intereses = $vacia($tasa > 0 ? 'Intereses de mora · ' . rtrim(rtrim(number_format($tasa, 3, ',', '.'), '0'), ',') . ' %' : 'Intereses de mora', 'intereses');
        $intereses['base'] = 0.0;
        $otros = $vacia('Otras cuentas por cobrar', 'otros');

        $fila = function ($idConcepto, $tipo) use (&$conceptos, $vacia) {
            $concepto = $this->conceptos[$idConcepto] ?? null;
            $clave = $concepto ? (int) $concepto->id : 'sin';
            $conceptos[$clave] ??= $vacia($concepto->nombre_concepto ?? 'Sin concepto', $tipo);
            return $clave;
        };

        foreach ($filas as $f) {
            foreach ($f['inmuebles'] as $l) {
                $c = $fila($l['id_concepto'], 'administracion');
                $conceptos[$c]['items']++;
                $conceptos[$c]['a_facturar'] += $l['valor'];
            }
            foreach ($f['cuotas'] as $l) {
                $c = $fila($l['id_concepto'], $l['a_anticipo'] ? 'anticipo' : 'cuota');
                $conceptos[$c]['items']++;
                $conceptos[$c]['a_facturar'] += $l['valor'];
            }
            foreach ($f['intereses'] as $l) {
                $intereses['items']++;
                $intereses['a_facturar'] += $l['valor'];
                $intereses['base'] += $l['base'];
            }
        }

        // Saldo anterior por la cuenta por cobrar de cada concepto
        foreach ($cartera as $documentos) {
            foreach ($documentos as $doc) {
                $saldo = (float) $doc->saldo;
                if ($concepto = $this->conceptoPorCuenta[$doc->id_cuenta] ?? null) {
                    $c = $fila($concepto->id, 'administracion');
                    $conceptos[$c]['saldo_anterior'] += $saldo;
                } elseif ((int) $doc->id_cuenta === $idIntereses) {
                    $intereses['saldo_anterior'] += $saldo;
                } else {
                    $otros['saldo_anterior'] += $saldo;
                }
            }
        }

        // Lo que ya generó la facturación actual en este periodo
        $causado = DB::connection('max')->table('facturacion_detalles AS FD')
            ->join('facturacions AS FA', 'FD.id_factura', 'FA.id')
            ->where('FA.fecha_manual', $this->inicio)
            ->where(fn ($q) => $q->whereNull('FA.anulado')->orWhere('FA.anulado', 0))
            ->where('FD.naturaleza_opuesta', 0)
            ->where('FD.id_comprobante', $this->entorno['id_comprobante_ventas'] ?? 0)
            ->groupBy('FD.id_concepto_facturacion', 'FD.id_cuenta_por_cobrar')
            ->selectRaw('FD.id_concepto_facturacion, FD.id_cuenta_por_cobrar, SUM(FD.valor) AS valor, COUNT(*) AS items')
            ->get();

        foreach ($causado as $g) {
            if ($g->id_concepto_facturacion) {
                $c = $fila($g->id_concepto_facturacion, 'administracion');
                $destino = &$conceptos[$c];
            } elseif ((int) $g->id_cuenta_por_cobrar === $idIntereses) {
                $destino = &$intereses;
            } else {
                $destino = &$otros;
            }
            $destino['causado'] += (float) $g->valor;
            $destino['items_causados'] += (int) $g->items;
            unset($destino);
        }

        $orden = ['administracion' => 0, 'cuota' => 1, 'anticipo' => 2];
        $lista = collect($conceptos)
            ->sortBy([fn ($a, $b) => ($orden[$a['tipo']] ?? 9) <=> ($orden[$b['tipo']] ?? 9), fn ($a, $b) => $b['a_facturar'] <=> $a['a_facturar']])
            ->values();
        if ($otros['saldo_anterior'] || $otros['causado']) $lista->push($otros);

        $redondear = fn ($f) => array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $f);
        $filasConceptos = $lista->map($redondear)->all();
        $intereses = $redondear($intereses);

        $total = $vacia('Total', 'total');
        foreach (array_merge($filasConceptos, [$intereses]) as $f) {
            if ($f['tipo'] === 'anticipo') continue; // se causa y vuelve como anticipo: no suma a lo que deben
            foreach (['items', 'saldo_anterior', 'a_facturar', 'causado', 'items_causados'] as $k) $total[$k] += $f[$k];
        }

        $disponibles = round(collect($filas)->sum('anticipos'), 2);
        $cruzan = round(collect($filas)->sum('anticipo_cruzado'), 2);

        return [
            'generado' => $total['items_causados'] > 0,
            'conceptos' => $filasConceptos,
            'intereses' => $intereses,
            'total' => $redondear($total),
            'anticipos' => ['disponibles' => $disponibles, 'cruzan' => $cruzan, 'quedan' => round($disponibles - $cruzan, 2), 'copropietarios' => collect($filas)->where('anticipos', '>', 0)->count()],
        ];
    }

    /* --------------------------------------------------------------- avisos */

    private function validarConfiguracion(array $inmuebles, array $cuotas): void
    {
        foreach (['id_comprobante_ventas' => 'ventas', 'id_comprobante_notas' => 'notas'] as $clave => $nombre) {
            $id = $this->entorno[$clave] ?? null;
            if (!$id || !DB::connection('sam')->table('comprobantes')->where('id', $id)->exists()) {
                $this->aviso("comprobante_{$nombre}", 'mal', "Falta el comprobante de {$nombre} de la facturación en el entorno.");
            }
        }

        if (empty($this->entorno['id_cuenta_anticipos']) || !isset($this->cuentas[$this->entorno['id_cuenta_anticipos']])) {
            $this->aviso('cuenta_anticipos', 'ojo', 'Falta la cuenta de anticipos en el entorno: los anticipos no se podrán cruzar.');
        }

        // Solo los conceptos que de verdad se van a facturar
        $usados = collect($inmuebles)->pluck('id_concepto_facturacion')->merge(collect($cuotas)->pluck('id_concepto_facturacion'))
            ->filter()->unique()->map(fn ($id) => $this->conceptos[$id] ?? null)->filter();

        $sinConcepto = collect($inmuebles)->filter(fn ($i) => $i->existe && !isset($this->conceptos[$i->id_concepto_facturacion]))->count();
        if ($sinConcepto) $this->aviso('inmueble_sin_concepto', 'mal', "{$sinConcepto} " . ($sinConcepto === 1 ? 'inmueble no tiene' : 'inmuebles no tienen') . ' concepto de facturación.', 'con_avisos');

        $cuotasSinInmueble = collect($cuotas)->filter(fn ($c) => !$c->existe)->count();
        if ($cuotasSinInmueble) $this->aviso('cuota_sin_inmueble', 'mal', "{$cuotasSinInmueble} " . ($cuotasSinInmueble === 1 ? 'cuota extra o multa no tiene' : 'cuotas extras o multas no tienen') . ' inmueble. La facturación actual se detiene con esto.', 'con_avisos');

        $cuotasSinConcepto = collect($cuotas)->filter(fn ($c) => !isset($this->conceptos[$c->id_concepto_facturacion]))->count();
        if ($cuotasSinConcepto) $this->aviso('cuota_sin_concepto', 'ojo', "{$cuotasSinConcepto} " . ($cuotasSinConcepto === 1 ? 'cuota extra o multa no tiene' : 'cuotas extras o multas no tienen') . ' concepto: no se facturan.', 'con_avisos');

        $sinZona = collect($inmuebles)->filter(fn ($i) => $i->existe && !$i->id_zona)->count();
        if ($sinZona) $this->aviso('inmueble_sin_zona', 'ojo', "{$sinZona} " . ($sinZona === 1 ? 'inmueble no tiene' : 'inmuebles no tienen') . ' zona: se causan con el centro de costos por defecto.');

        $noPaga = collect($inmuebles)->filter(fn ($i) => $i->paga_administracion !== null && !$i->paga_administracion)->count();
        if ($noPaga) $this->aviso('no_paga_admon', 'ojo', "{$noPaga} " . ($noPaga === 1 ? 'persona marcada como «no paga administración» tiene' : 'personas marcadas como «no paga administración» tienen') . ' valor a facturar.');

        $interesesConfigurados = isset($this->cuentas[$this->entorno['id_cuenta_intereses'] ?? 0])
            && isset($this->cuentas[$this->entorno['id_cuenta_ingreso_intereses'] ?? 0]);
        $tasa = floatval($this->entorno['porcentaje_intereses_mora'] ?? 0);

        foreach ($usados as $c) {
            $nombre = "«{$c->nombre_concepto}»";
            $cobrar = $this->cuentas[$c->id_cuenta_cobrar] ?? null;

            if (!$cobrar) $this->aviso("concepto_cobrar_{$c->id}", 'mal', "El concepto {$nombre} no tiene cuenta por cobrar válida.");
            elseif (!in_array(3, $cobrar->tipos)) $this->aviso("concepto_tipo_{$c->id}", 'ojo', "La cuenta {$cobrar->cuenta} del concepto {$nombre} no está marcada como «cuenta por cobrar» en el plan de cuentas: la facturación actual no ve esa deuda ni le cobra intereses.");

            if (!isset($this->cuentas[$c->id_cuenta_ingreso])) $this->aviso("concepto_ingreso_{$c->id}", 'mal', "El concepto {$nombre} no tiene cuenta de ingreso válida.");

            if ($c->intereses && !$interesesConfigurados) $this->aviso('intereses_cuentas', 'ojo', 'Hay conceptos que cobran intereses, pero las cuentas de intereses del entorno faltan o no existen en el plan de cuentas: no se cobrarán.');
            if ($c->intereses && $interesesConfigurados && $tasa <= 0 && floatval($c->valor_fijo_intereses) <= 0) $this->aviso('intereses_tasa', 'info', 'La tasa de intereses de mora del entorno está en 0 %: no se cobrarán intereses.');

            if ($c->pronto_pago && ProntoPago::tieneDescuento($c)) {
                if (!isset($this->cuentas[$c->id_cuenta_gasto])) $this->aviso("pronto_gasto_{$c->id}", 'ojo', "El concepto {$nombre} da pronto pago pero no tiene cuenta de gasto: el descuento no se podrá registrar.");
                if (ProntoPago::dias($c, intval($this->entorno['dias_pronto_pago'] ?? 0)) <= 0) $this->aviso("pronto_dias_{$c->id}", 'ojo', "El concepto {$nombre} da pronto pago pero tiene 0 días de plazo: nadie lo alcanza.");
            }
        }
    }

    private function avisosGenerales(array $filas): void
    {
        $estado = $this->estado();
        if ($estado['generado'] && $estado['version'] !== '2.0') {
            $this->aviso('ya_generado', 'info', "Este periodo ya tiene {$estado['facturas']} " . ($estado['facturas'] === 1 ? 'factura generada' : 'facturas generadas') . ' con la facturación actual. Para generarlo con la 2.0, primero elimínalo en Operaciones > Facturación.');
        }
        if ($estado['generado'] && $estado['causadas'] < $estado['facturas']) {
            $faltan = $estado['facturas'] - $estado['causadas'];
            $this->aviso('sin_causar', 'ojo', "{$faltan} " . ($faltan === 1 ? 'factura del periodo no llegó' : 'facturas del periodo no llegaron') . ' a la contabilidad. Vuelve a generar antes de confirmar el periodo.');
        }

        $sinNit = collect($filas)->filter(fn ($f) => !($this->contable[$f['id_nit']]->existe_nit ?? true))->count();
        if ($sinNit) {
            $this->aviso('nit_inexistente', 'mal', "{$sinNit} " . ($sinNit === 1 ? 'copropietario no existe' : 'copropietarios no existen') . ' en PortafolioERP: sus facturas no se pueden causar.', 'con_avisos');
        }

        $pequenos = collect($filas)->filter(fn ($f) => $f['moroso'] && $f['saldo_anterior'] - $f['anticipos'] < self::MOROSO_PEQUENO)->count();
        if ($pequenos) {
            $this->aviso('morosos_pequenos', 'ojo', "{$pequenos} " . ($pequenos === 1 ? 'copropietario es moroso' : 'copropietarios son morosos') . ' por menos de $' . number_format(self::MOROSO_PEQUENO, 0, ',', '.') . ' y pierden el pronto pago. Revisa si son residuos de redondeo.', 'morosos');
        }

        $sinContacto = collect($filas)->filter(fn ($f) => !$f['email'] && !$f['celular'])->count();
        if ($sinContacto) {
            $this->aviso('sin_contacto', 'info', "{$sinContacto} sin correo ni celular: no les llegará la factura.", 'sin_contacto');
        }
    }

    private function aviso(string $clave, string $tipo, string $texto, ?string $filtro = null): void
    {
        $this->avisos[$clave] ??= compact('tipo', 'texto', 'filtro');
    }

    /* -------------------------------------------------------------- ayudas */

    private function redondeo(string $clave): ?float
    {
        $valor = $this->entorno[$clave] ?? null;
        return $valor === null || $valor === '' ? 0.0 : floatval($valor);
    }

    private function nombre(object $nit): string
    {
        if (trim((string) $nit->razon_social) !== '') return trim($nit->razon_social);
        return trim(preg_replace('/\s+/', ' ', "{$nit->primer_nombre} {$nit->otros_nombres} {$nit->primer_apellido} {$nit->segundo_apellido}"));
    }

    private function resultado(array $filas, array $porConcepto = []): array
    {
        $orden = ['mal' => 0, 'ojo' => 1, 'info' => 2];
        $avisos = collect($this->avisos)->sortBy(fn ($a) => $orden[$a['tipo']] ?? 3)->values()->all();

        $suma = fn ($campo) => round(collect($filas)->sum($campo), 2);

        return [
            'periodo' => $this->inicio,
            'avisos' => $avisos,
            'bloqueado' => collect($avisos)->contains('tipo', 'mal'),
            'por_concepto' => $porConcepto,
            'estado' => $this->inicio ? $this->estado() : null,
            'resumen' => [
                'copropietarios' => count($filas),
                'inmuebles' => collect($filas)->sum(fn ($f) => count($f['inmuebles'])),
                'administracion' => $suma('total_inmuebles'),
                'cuotas' => $suma('total_cuotas'),
                'cuotas_anticipo' => $suma('total_cuotas_anticipo'),
                'intereses' => $suma('total_intereses'),
                'periodo' => $suma('total_periodo'),
                'anticipos' => $suma('anticipo_cruzado'),
                'saldo_anterior' => $suma('saldo_anterior'),
                'a_pagar' => round(collect($filas)->sum(fn ($f) => max(0, $f['a_pagar'])), 2),
                'pronto_pago' => round(collect($filas)->sum(fn ($f) => $f['pronto_pago']['descuento']), 2),
                'conteos' => [
                    'todos' => count($filas),
                    'morosos' => collect($filas)->where('moroso', true)->count(),
                    'pronto_pago' => collect($filas)->filter(fn ($f) => $f['pronto_pago']['descuento'] > 0)->count(),
                    'con_intereses' => collect($filas)->filter(fn ($f) => $f['total_intereses'] > 0)->count(),
                    'con_anticipos' => collect($filas)->filter(fn ($f) => $f['anticipos'] > 0)->count(),
                    'saldo_a_favor' => collect($filas)->filter(fn ($f) => $f['a_pagar'] < 0)->count(),
                    'sin_contacto' => collect($filas)->filter(fn ($f) => !$f['email'] && !$f['celular'])->count(),
                    'con_avisos' => collect($filas)->filter(fn ($f) => $f['avisos'])->count(),
                ],
            ],
            'nits' => $filas,
        ];
    }
}

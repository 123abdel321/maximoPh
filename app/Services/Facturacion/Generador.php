<?php

namespace App\Services\Facturacion;

use DB;
use Exception;
use Carbon\Carbon;
use App\Helpers\Documento;
use App\Models\Portafolio\PlanCuentas;
use App\Models\Portafolio\Comprobantes;
use App\Models\Portafolio\FacDocumentos;
use App\Models\Portafolio\DocumentosGeneral;

/**
 * Facturación 2.0 — escribe la factura de un copropietario en Máximo y la causa en PortafolioERP.
 *
 * Toma lo que calculó la Preliquidacion (los mismos números de la vista previa) y produce
 * las mismas líneas y asientos que la facturación actual, en este orden:
 *   intereses → cuotas que van a anticipos → cruce de intereses → cuotas → administración
 *   → pronto pago (solo si los anticipos ya cubren el mes).
 * Cada copropietario va en una transacción en Máximo y otra en el ERP: o queda todo o nada.
 */
final class Generador
{
    private array $e;
    private string $inicio;
    private string $mes;      // Y-m
    private array $cuentasPlan = [];

    public function __construct(private Preliquidacion $pre, private int $idUsuario, private int $idCentroCostos)
    {
        $this->e = $pre->entorno();
        $this->inicio = $pre->inicio();
        $this->mes = substr($this->inicio, 0, 7);
    }

    /**
     * @param  array $fila  La fila del nit que devolvió Preliquidacion::calcular()
     * @return array{valor: float, consecutivo: int, lineas: int}
     */
    public function nit(array $fila): array
    {
        $datos = $this->pre->contable($fila['id_nit']);
        if (!$datos || !$datos->existe_nit) throw new Exception('No existe en PortafolioERP.');

        $lineas = $this->lineas($fila, $datos);
        if (!$lineas) return ['valor' => 0.0, 'consecutivo' => 0, 'lineas' => 0];

        $max = DB::connection('max');
        $sam = DB::connection('sam');
        $max->beginTransaction();
        $sam->beginTransaction();

        try {
            $token = $this->token();
            $ahora = now();

            $idFactura = $max->table('facturacions')->insertGetId([
                'id_comprobante' => $this->e['id_comprobante_ventas'],
                'id_nit' => $fila['id_nit'],
                'fecha_manual' => $this->inicio,
                'token_factura' => $token,
                'valor' => $fila['total_inmuebles'] + $fila['total_cuotas'] + $fila['total_cuotas_anticipo'] + $fila['total_intereses'],
                'valor_admon' => $fila['total_inmuebles'],
                'valor_intereses' => $fila['total_intereses'],
                'count_intereses' => array_sum(array_map(fn ($l) => count($l->documentos), $datos->intereses)),
                'saldo_base' => array_sum(array_map(fn ($l) => $l->base, $datos->intereses)),
                'valor_anticipos' => $this->anticiposUsados,
                'valor_cuotas_multas' => $fila['total_cuotas'] + $fila['total_cuotas_anticipo'],
                'count_cuotas_multas' => collect($fila['cuotas'])->where('a_anticipo', false)->count(),
                'mensajes' => Preliquidacion::MARCA,
                'created_by' => $this->idUsuario,
                'updated_by' => $this->idUsuario,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            $max->table('facturacion_detalles')->insert(array_map(fn ($l) => $l + [
                'id_factura' => $idFactura,
                'fecha_manual' => $this->inicio,
                'created_by' => $this->idUsuario,
                'updated_by' => $this->idUsuario,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ], $lineas));

            $consecutivo = $this->causar($fila['id_nit'], $token, $lineas);

            $sam->commit();
            $max->commit();

            return ['valor' => (float) array_sum(array_column(array_filter($lineas, fn ($l) => !$l['naturaleza_opuesta'] && $l['id_comprobante'] == $this->e['id_comprobante_ventas']), 'valor')), 'consecutivo' => $consecutivo, 'lineas' => count($lineas)];
        } catch (Exception $e) {
            if ($sam->transactionLevel()) $sam->rollBack();
            if ($max->transactionLevel()) $max->rollBack();
            throw $e;
        }
    }

    /* ------------------------------------------------------------- líneas */

    private float $anticiposUsados = 0.0;

    private function lineas(array $fila, object $d): array
    {
        $lineas = [];
        $pool = $d->anticipos; // [documento_referencia, saldo] en orden de antigüedad
        $inicialAnticipos = array_sum(array_column($pool, 'saldo'));
        $ventas = (int) $this->e['id_comprobante_ventas'];

        $primerInmueble = collect($d->inmuebles)->first();
        $cecosPrimero = $primerInmueble->id_centro_costos ?? null ?: $this->idCentroCostos;

        // 1. Intereses: una línea por cuenta
        $interesesCargados = [];
        $n = 0;
        foreach ($d->intereses as $l) {
            $n++;
            $ref = "{$l->documento_referencia}_{$n}";
            $tasa = $l->tasa === null ? 'VALOR FIJO' : '%' . $l->tasa;
            $lineas[] = $this->linea(null, (int) $this->e['id_cuenta_intereses'], (int) $this->e['id_cuenta_ingreso_intereses'], $ventas, $cecosPrimero, $ref, $l->valor,
                "INTERESES - {$this->inicio} - {$tasa} - BASE: " . number_format($l->base), $fila['id_nit']);
            $interesesCargados[] = ['ref' => $ref, 'valor' => $l->valor, 'cuenta' => (int) $this->e['id_cuenta_intereses'], 'concepto' => $lineas[array_key_last($lineas)]['concepto']];
        }

        // 2. Cuotas cuyo ingreso es una cuenta de anticipos: se causan y alimentan los anticipos
        $conceptos = $this->pre->conceptos();
        $cuotasCxP = collect($d->cuotas)->filter(fn ($c) => isset($conceptos[$c->id_concepto_facturacion]) && $this->esAnticipo($conceptos[$c->id_concepto_facturacion]->id_cuenta_ingreso));
        $cuotasCxC = collect($d->cuotas)->filter(fn ($c) => isset($conceptos[$c->id_concepto_facturacion]) && !$this->esAnticipo($conceptos[$c->id_concepto_facturacion]->id_cuenta_ingreso));

        $n = 0;
        foreach ($cuotasCxP as $c) {
            if ($cuotasCxP->count() > 1) $n++;
            $concepto = $conceptos[$c->id_concepto_facturacion];
            $ref = $this->referencia($c->nombre, $c->zona, $n);
            $valor = (float) round($c->valor_total);
            $lineas[] = $this->linea($concepto->id, $concepto->id_cuenta_cobrar, $concepto->id_cuenta_ingreso, $ventas, $c->id_centro_costos ?: $this->idCentroCostos, $ref, $valor,
                trim("{$concepto->nombre_concepto} {$c->observacion}"), $concepto->id_nit_cuenta_ingreso ?: $fila['id_nit']);
            $pool[] = ['id_cuenta' => (int) $concepto->id_cuenta_ingreso, 'documento_referencia' => $ref, 'saldo' => $valor];
        }

        // 3. Cruce de anticipos contra intereses
        foreach ($interesesCargados as $i) {
            $this->cruzar($lineas, $pool, $i['valor'], $i['ref'], $i['cuenta'], $i['concepto'], $fila['id_nit']);
        }

        // 4. Cuotas extras y multas; 5. Administración
        $descuentos = $d->descuentos; // solo si los anticipos ya cubren el mes
        $gastos = [];                 // id_cuenta_gasto => [valor, ref, concepto]

        $n = 0;
        foreach ($cuotasCxC as $i => $c) {
            if ($cuotasCxC->count() > 1) $n++;
            $concepto = $conceptos[$c->id_concepto_facturacion];
            $ref = $this->referencia($c->nombre, $c->zona, $n);
            $valor = (float) round($c->valor_total);
            $lineas[] = $this->linea($concepto->id, $concepto->id_cuenta_cobrar, $concepto->id_cuenta_ingreso, $ventas, $c->id_centro_costos ?: $this->idCentroCostos, $ref, $valor,
                trim("{$concepto->nombre_concepto} {$c->observacion}"), $concepto->id_nit_cuenta_ingreso ?: $fila['id_nit']);
            $desc = $this->descontar($lineas, $gastos, $descuentos["c{$i}"] ?? 0, $concepto, $ref, $valor, "{$concepto->nombre_concepto} {$c->nombre}", $fila['id_nit'], $c->id_centro_costos);
            $this->cruzar($lineas, $pool, $valor - $desc, $ref, $concepto->id_cuenta_cobrar, "{$concepto->nombre_concepto} {$c->nombre}", $fila['id_nit']);
        }

        $n = 0;
        foreach ($d->inmuebles as $i => $inm) {
            $concepto = $conceptos[$inm->id_concepto_facturacion] ?? null;
            if (!$concepto) throw new Exception("El inmueble {$inm->nombre} no tiene concepto de facturación.");
            if (count($d->inmuebles) > 1) $n++;
            $ref = $this->referencia($inm->nombre, $inm->zona, $n);
            $valor = (float) round($inm->valor_total);
            $coef = $inm->coeficiente ? 'Coef: ' . number_format($inm->coeficiente, 2, '.', '') : '';
            $lineas[] = $this->linea($concepto->id, $concepto->id_cuenta_cobrar, $concepto->id_cuenta_ingreso, $ventas, $inm->id_centro_costos ?: $this->idCentroCostos, $ref, $valor,
                trim("{$concepto->nombre_concepto} {$inm->zona} {$inm->nombre} {$coef}"), $fila['id_nit']);
            $desc = $this->descontar($lineas, $gastos, $descuentos["i{$i}"] ?? 0, $concepto, $ref, $valor, "{$concepto->nombre_concepto} {$inm->nombre}", $fila['id_nit'], $inm->id_centro_costos);
            $this->cruzar($lineas, $pool, $valor - $desc, $ref, $concepto->id_cuenta_cobrar, "{$concepto->nombre_concepto} {$inm->nombre}", $fila['id_nit']);
        }

        // 6. Gasto del pronto pago, una línea por cuenta de gasto
        foreach ($gastos as $idCuenta => $g) {
            $lineas[] = $this->linea(null, $idCuenta, null, (int) $this->e['id_comprobante_notas'], $this->idCentroCostos, $g['ref'], $g['valor'], $g['concepto'], $fila['id_nit'], true);
        }

        $this->anticiposUsados = round($inicialAnticipos + $cuotasCxP->sum(fn ($c) => round($c->valor_total)) - array_sum(array_column($pool, 'saldo')), 2);

        return $lineas;
    }

    private function linea($idConcepto, $cxc, $ingreso, $comprobante, $cecos, string $ref, float $valor, string $concepto, int $idNit, bool $opuesta = false, ?string $refAnticipo = null): array
    {
        return [
            'id_nit' => $idNit,
            'id_concepto_facturacion' => $idConcepto,
            'id_cuenta_por_cobrar' => $cxc ?: null,
            'id_cuenta_ingreso' => $ingreso ?: null,
            'id_comprobante' => $comprobante,
            'id_centro_costos' => $cecos ?: $this->idCentroCostos,
            'documento_referencia' => $ref,
            'documento_referencia_anticipo' => $refAnticipo,
            'valor' => round($valor, 2),
            'concepto' => mb_substr($concepto, 0, 250),
            'naturaleza_opuesta' => $opuesta,
        ];
    }

    /** Cruza anticipos contra un cargo, documento por documento (del más viejo al más nuevo). */
    private function cruzar(array &$lineas, array &$pool, float $valor, string $refCargo, $cuentaCargo, string $concepto, int $idNit): void
    {
        $porCruzar = round($valor, 2);
        if ($porCruzar <= 0) return;

        foreach ($pool as &$anticipo) {
            if ($porCruzar <= 0) break;
            if ($anticipo['saldo'] <= 0) continue;
            $cruce = round(min($anticipo['saldo'], $porCruzar), 2);
            $cuentaAnticipo = (int) ($anticipo['id_cuenta'] ?? 0) ?: (int) ($this->e['id_cuenta_anticipos'] ?? 0);
            if (!$cuentaAnticipo) continue;
            $lineas[] = $this->linea(null, $cuentaAnticipo, $cuentaCargo, (int) $this->e['id_comprobante_notas'], $this->idCentroCostos,
                $refCargo, $cruce, "CRUCE ANTICIPOS {$concepto}", $idNit, true, $anticipo['documento_referencia']);
            $anticipo['saldo'] = round($anticipo['saldo'] - $cruce, 2);
            $porCruzar = round($porCruzar - $cruce, 2);
        }
        unset($anticipo);
    }

    /** Pronto pago al causar (solo cuando los anticipos cubren el mes). Devuelve lo descontado. */
    private function descontar(array &$lineas, array &$gastos, float $descuento, object $concepto, string $ref, float $valor, string $texto, int $idNit, $cecos): float
    {
        $descuento = min(round($descuento, 2), $valor);
        if ($descuento <= 0 || !$concepto->id_cuenta_gasto) return 0.0;

        $pct = floatval($concepto->valor_fijo_pronto_pago) > 0 ? 'VALOR FIJO' : floatval($concepto->porcentaje_pronto_pago) . '%';
        $lineas[] = $this->linea(null, null, $concepto->id_cuenta_cobrar, (int) $this->e['id_comprobante_notas'], $cecos ?: $this->idCentroCostos,
            $ref, $descuento, "PRONTO PAGO {$pct} {$texto}", $idNit, true);

        $gastos[$concepto->id_cuenta_gasto] ??= ['valor' => 0.0, 'ref' => $ref, 'concepto' => "PRONTO PAGO {$pct} {$texto}"];
        $gastos[$concepto->id_cuenta_gasto]['valor'] += $descuento;

        return $descuento;
    }

    /** Documento de referencia, igual que la facturación actual (según «documento_referencia_agrupado»). */
    private function referencia(?string $inmueble, ?string $zona, int $n): string
    {
        $ym = $this->mes;
        return match ((string) ($this->e['documento_referencia_agrupado'] ?? '0')) {
            '1' => "{$inmueble}-{$zona}",
            '2' => "{$inmueble}{$zona}-{$ym}",
            '3' => "{$zona}{$inmueble}-{$ym}",
            default => $ym . ($n ? "_{$n}" : ''),
        };
    }

    private function esAnticipo($idCuenta): bool
    {
        $cuenta = $this->pre->cuenta($idCuenta);
        return $cuenta && array_intersect([4, 8], $cuenta->tipos);
    }

    /* ------------------------------------------------------------ causar */

    /** Mismo asiento que ProcessFacturacionGeneralCausar, para una sola factura. */
    private function causar(int $idNit, string $token, array $lineas): int
    {
        $idComprobante = (int) $this->e['id_comprobante_ventas'];
        $comprobante = Comprobantes::where('id', $idComprobante)->lockForUpdate()->first();
        if (!$comprobante) throw new Exception('No existe el comprobante de ventas configurado en el entorno.');

        $consecutivo = (int) $comprobante->consecutivo_siguiente;
        if ($comprobante->tipo_consecutivo == Comprobantes::CONSECUTIVO_MENSUAL) {
            $ultimo = DocumentosGeneral::where('id_comprobante', $idComprobante)
                ->whereYear('fecha_manual', substr($this->inicio, 0, 4))
                ->whereMonth('fecha_manual', substr($this->inicio, 5, 2))
                ->max(DB::raw('CAST(consecutivo AS UNSIGNED)'));
            $consecutivo = (int) $ultimo + 1;
        }

        $facDocumento = FacDocumentos::create([
            'id_nit' => $idNit,
            'id_comprobante' => $idComprobante,
            'fecha_manual' => $this->inicio,
            'consecutivo' => $consecutivo,
            'token_factura' => $token,
            'debito' => 0,
            'credito' => 0,
            'saldo_final' => 0,
            'created_by' => $this->idUsuario,
            'updated_by' => $this->idUsuario,
        ]);

        $documento = new Documento($idComprobante, $facDocumento, $this->inicio, $consecutivo, true);

        foreach ($lineas as $item) {
            foreach (['id_cuenta_por_cobrar', 'id_cuenta_ingreso'] as $campo) {
                $cuenta = $this->cuentaPlan($item[$campo]);
                if (!$cuenta) continue;

                $fila = [
                    'id_nit' => $item['id_nit'], 'id_cuenta' => $cuenta->id, 'id_centro_costos' => $item['id_centro_costos'],
                    'concepto' => $item['concepto'], 'consecutivo' => $consecutivo, 'documento_referencia' => $item['documento_referencia'],
                    'created_by' => $this->idUsuario, 'updated_by' => $this->idUsuario, 'debito' => 0, 'credito' => 0, 'saldo' => 0,
                ];

                if (mb_substr($cuenta->cuenta, 0, 1) === '5') {
                    $naturaleza = PlanCuentas::DEBITO;
                } elseif ($item['naturaleza_opuesta']) {
                    // Cruce (anticipo o pronto pago): la deuda que se paga va al lado contrario de como se cargó
                    // y la cuenta que la paga, al otro. Así siempre cuadra, aunque el anticipo esté en una cuenta
                    // de activo con saldo crédito (antes se usaba naturaleza_ventas y ahí descuadraba).
                    if ($this->esCuentaAnticipoPlan($cuenta)) $fila['documento_referencia'] = $item['documento_referencia_anticipo'] ?: $item['documento_referencia'];
                    $pagada = $this->cuentaPlan($item['id_cuenta_ingreso']);
                    $ladoPagada = $pagada ? ($pagada->naturaleza_cuenta == PlanCuentas::DEBITO ? PlanCuentas::CREDITO : PlanCuentas::DEBITO) : null;
                    if ($campo === 'id_cuenta_ingreso') {
                        $naturaleza = $ladoPagada;
                    } elseif ($ladoPagada !== null) {
                        $naturaleza = $ladoPagada == PlanCuentas::DEBITO ? PlanCuentas::CREDITO : PlanCuentas::DEBITO;
                    } else {
                        $naturaleza = PlanCuentas::DEBITO; // gasto del pronto pago (no tiene contrapartida en la línea)
                    }
                } else {
                    $naturaleza = $cuenta->naturaleza_cuenta == PlanCuentas::DEBITO ? PlanCuentas::DEBITO : PlanCuentas::CREDITO;
                }
                $fila[$naturaleza == PlanCuentas::DEBITO ? 'debito' : 'credito'] = $item['valor'];

                $documento->addRow(new DocumentosGeneral($fila), $naturaleza);
            }
        }

        if (!$documento->save()) {
            $errores = collect($documento->getErrors())->flatten()->implode(' ');
            throw new Exception($errores ?: 'El documento contable no se pudo guardar.');
        }

        if ($comprobante->tipo_consecutivo == Comprobantes::CONSECUTIVO_MENSUAL) {
            $comprobante->consecutivo_siguiente = $comprobante->consecutivo_siguiente + 1;
        } else {
            $comprobante->consecutivo_siguiente = max((int) $comprobante->consecutivo_siguiente, $consecutivo) + 1;
        }
        $comprobante->save();

        return $consecutivo;
    }

    private function cuentaPlan($id): ?PlanCuentas
    {
        if (!$id) return null;
        if (!array_key_exists($id, $this->cuentasPlan)) {
            $this->cuentasPlan[$id] = PlanCuentas::with('tipos_cuenta')->find($id);
        }
        return $this->cuentasPlan[$id];
    }

    private function esCuentaAnticipoPlan(PlanCuentas $cuenta): bool
    {
        return $cuenta->tipos_cuenta->contains(fn ($t) => in_array((int) $t->id_tipo_cuenta, [4, 8], true));
    }

    private function token(): string
    {
        return bin2hex(random_bytes(32)); // 64 caracteres, como el token de la facturación actual
    }
}

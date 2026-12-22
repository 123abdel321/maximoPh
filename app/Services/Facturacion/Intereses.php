<?php

namespace App\Services\Facturacion;

use Carbon\Carbon;

/**
 * Intereses de mora mensuales sobre el saldo vencido.
 *
 * - Solo cuentas de conceptos con "intereses" activo.
 * - Cada documento se revisa por separado contra los días de gracia del concepto
 *   (antes solo se revisaba el primero de cada cuenta).
 * - Base = saldo al cierre del mes anterior de los documentos que pasan la gracia.
 * - Una línea por cuenta: valor fijo del concepto, o base × tasa del entorno, redondeado
 *   una sola vez; el total es la suma de las líneas.
 */
final class Intereses
{
    /**
     * @param  iterable $documentos  Cartera del nit: id_cuenta, documento_referencia, fecha, saldo_corte
     * @param  array    $conceptoPorCuenta  [id_cuenta_cobrar => concepto]
     * @return array<int, object>   Líneas: id_cuenta, concepto, base, valor, documentos, documento_referencia, tasa
     */
    public static function calcular(iterable $documentos, array $conceptoPorCuenta, float $tasa, ?float $redondeo, string $inicioPeriodo): array
    {
        $inicio = Carbon::parse($inicioPeriodo)->startOfMonth();
        $porCuenta = [];

        foreach ($documentos as $doc) {
            $saldo = floatval($doc->saldo_corte);
            if ($saldo <= 0) continue;

            $concepto = $conceptoPorCuenta[$doc->id_cuenta] ?? null;
            if (!$concepto || !$concepto->intereses) continue;

            $gracia = $concepto->dias_generar_intereses;
            if ($gracia !== null && $gracia !== '') {
                $dias = Carbon::parse($doc->fecha)->startOfDay()->diffInDays($inicio, false);
                if ($dias < intval($gracia)) continue;
            }

            $porCuenta[$doc->id_cuenta] ??= (object) [
                'id_cuenta' => (int) $doc->id_cuenta,
                'concepto' => $concepto,
                'base' => 0.0,
                'documentos' => [],
            ];
            $porCuenta[$doc->id_cuenta]->base += $saldo;
            $porCuenta[$doc->id_cuenta]->documentos[] = $doc->documento_referencia;
        }

        $lineas = [];
        foreach ($porCuenta as $grupo) {
            $fijo = floatval($grupo->concepto->valor_fijo_intereses);
            $valor = $fijo > 0 ? $fijo : Redondeo::aplicar($grupo->base * $tasa / 100, $redondeo);
            $valor = (float) round($valor); // la línea y el total usan el mismo número
            if ($valor <= 0) continue;

            $lineas[] = (object) [
                'id_cuenta' => $grupo->id_cuenta,
                'id_concepto' => (int) $grupo->concepto->id,
                'nombre_concepto' => $grupo->concepto->nombre_concepto,
                'base' => round($grupo->base, 2),
                'tasa' => $fijo > 0 ? null : $tasa,
                'valor_fijo' => $fijo > 0,
                'valor' => $valor,
                'documentos' => $grupo->documentos,
                'documento_referencia' => $grupo->documentos[0],
            ];
        }

        return $lineas;
    }
}

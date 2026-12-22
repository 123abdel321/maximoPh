<?php

namespace App\Services\Facturacion;

use Carbon\Carbon;

/**
 * La regla de pronto pago, en un solo lugar.
 *
 * - Al día: si el concepto tiene pronto pago y paga dentro de los días.
 * - Moroso (debía meses anteriores al causar): solo si el concepto además tiene
 *   "Pronto pago morosos" y paga TODA la deuda dentro de los días.
 * - El descuento cuenta para cubrir la deuda: debe 1.000 con 10 % → paga 900 y queda en cero.
 * - "Descuento pago parcial" (entorno): si paga una parte a tiempo, gana la parte proporcional.
 * - El descuento se contabiliza al recibir el pago; en la causación solo si los anticipos ya cubren.
 */
final class ProntoPago
{
    /** ¿El concepto le da pronto pago a este copropietario? */
    public static function aplica(object $concepto, bool $moroso): bool
    {
        if (!$concepto->pronto_pago) return false;
        if (!self::tieneDescuento($concepto)) return false;
        return !$moroso || (bool) $concepto->pronto_pago_morosos;
    }

    public static function tieneDescuento(object $concepto): bool
    {
        return floatval($concepto->porcentaje_pronto_pago) > 0 || floatval($concepto->valor_fijo_pronto_pago) > 0;
    }

    /** Descuento de una línea, sin redondear. El valor fijo nunca supera la línea. */
    public static function descuentoLinea(object $concepto, float $valor): float
    {
        if ($valor <= 0) return 0.0;
        $fijo = floatval($concepto->valor_fijo_pronto_pago);
        if ($fijo > 0) return min($fijo, $valor);
        return $valor * floatval($concepto->porcentaje_pronto_pago) / 100;
    }

    /** Días de plazo: los del concepto, o los del entorno si el concepto no tiene. */
    public static function dias(object $concepto, int $diasEntorno): int
    {
        $dias = intval($concepto->dias_pronto_pago ?? 0);
        return $dias > 0 ? $dias : $diasEntorno;
    }

    /** Último día para pagar con descuento (mismo criterio de hoy: día del mes ≤ días). */
    public static function fechaLimite(string $inicioPeriodo, int $dias): ?string
    {
        if ($dias <= 0) return null;
        $inicio = Carbon::parse($inicioPeriodo)->startOfMonth();
        return $inicio->copy()->day(min($dias, $inicio->daysInMonth))->format('Y-m-d');
    }

    public static function dentroDelPlazo(string $fechaPago, string $inicioPeriodo, int $dias): bool
    {
        $limite = self::fechaLimite($inicioPeriodo, $dias);
        if (!$limite) return false;
        $pago = Carbon::parse($fechaPago)->startOfDay();
        return $pago->gte(Carbon::parse($inicioPeriodo)->startOfMonth()) && $pago->lte(Carbon::parse($limite));
    }

    /**
     * Descuento que se gana con un pago dentro del plazo.
     *
     * @param float $deuda      Lo que debe (ya restados los anticipos). Moroso: toda la deuda.
     * @param float $descuento  Descuento máximo del periodo, ya redondeado.
     * @param float $pagado     Lo que paga ahora.
     * @param bool  $parcial    Opción "Descuento pago parcial" del entorno.
     */
    public static function ganado(float $deuda, float $descuento, float $pagado, bool $parcial, ?float $redondeo = null): float
    {
        if ($descuento <= 0 || $pagado <= 0) return 0.0;

        $neto = $deuda - $descuento;
        if ($neto <= 0 || $pagado >= $neto) return $descuento; // cubre todo con el descuento
        if (!$parcial) return 0.0;

        return min($descuento, Redondeo::aplicar($descuento * $pagado / $neto, $redondeo));
    }
}

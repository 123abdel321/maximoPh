<?php

namespace App\Services\Facturacion;

/**
 * Redondeo configurable del entorno (redondeo_intereses, redondeo_pronto_pago).
 *  0     → a pesos enteros
 *  > 0   → al múltiplo más cercano (100, 1000...)
 *  < 0   → sin redondear
 */
final class Redondeo
{
    public static function aplicar(float $valor, ?float $multiplo): float
    {
        if ($multiplo === null || $multiplo < 0) return $valor;
        if ($multiplo == 0) return (float) round($valor);
        return round($valor / $multiplo) * $multiplo;
    }

    /**
     * Reparte un total ya redondeado entre partes, sin que la suma cambie:
     * la diferencia de redondeo queda en la parte más grande.
     *
     * @param  array<string|int, float>  $partes
     * @return array<string|int, float>
     */
    public static function repartir(float $total, array $partes): array
    {
        $suma = array_sum($partes);
        if (!$partes || $suma <= 0) return array_map(fn () => 0.0, $partes);

        $resultado = [];
        foreach ($partes as $clave => $parte) {
            $resultado[$clave] = (float) round($total * $parte / $suma);
        }

        $diferencia = $total - array_sum($resultado);
        if ($diferencia != 0) {
            $mayor = array_keys($partes, max($partes))[0];
            $resultado[$mayor] += $diferencia;
        }

        return $resultado;
    }
}

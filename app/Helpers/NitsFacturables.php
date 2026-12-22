<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

/**
 * Nits que se facturan en la copropiedad: los que tienen un inmueble o una cuota extra / multa.
 * El informe de facturaciones y los envíos de facturas (email, WhatsApp, PDF) solo trabajan con ellos;
 * así no salen proveedores ni terceros que solo tienen movimientos contables.
 *
 * Inmuebles y cuotas viven en la base de Máximo (conexión max); la cartera, en la de PortafolioERP (sam).
 * Por eso se trae la lista de ids y se filtra la cartera con ella.
 */
class NitsFacturables
{
    /**
     * @param  int|null  $idZona  solo los que tienen un inmueble (o una cuota de un inmueble) en esa zona
     * @return int[]
     */
    public static function ids(?int $idZona = null): array
    {
        $enZona = fn ($query, $columna) => $query->when($idZona, fn ($q) => $q->whereIn(
            $columna,
            DB::connection('max')->table('inmuebles')->where('id_zona', $idZona)->select('id')
        ));

        $inmuebles = $enZona(DB::connection('max')->table('inmueble_nits')->whereNotNull('id_nit'), 'id_inmueble')->select('id_nit');
        $cuotas = $enZona(DB::connection('max')->table('cuotas_multas')->whereNotNull('id_nit'), 'id_inmueble')->select('id_nit');

        return $inmuebles->union($cuotas)
            ->pluck('id_nit')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Cuántos inmuebles y cuotas extras tiene cada nit.
     *
     * @param  int[]  $ids
     * @return array<int, array{inmuebles: int, cuotas: int}>
     */
    public static function conteos(array $ids): array
    {
        if (!$ids) return [];

        $inmuebles = DB::connection('max')->table('inmueble_nits')
            ->whereIntegerInRaw('id_nit', $ids)
            ->groupBy('id_nit')
            ->selectRaw('id_nit, COUNT(DISTINCT id_inmueble) AS total')
            ->pluck('total', 'id_nit');

        $cuotas = DB::connection('max')->table('cuotas_multas')
            ->whereIntegerInRaw('id_nit', $ids)
            ->groupBy('id_nit')
            ->selectRaw('id_nit, COUNT(*) AS total')
            ->pluck('total', 'id_nit');

        $conteos = [];
        foreach ($ids as $id) {
            $conteos[$id] = [
                'inmuebles' => (int) ($inmuebles[$id] ?? 0),
                'cuotas' => (int) ($cuotas[$id] ?? 0),
            ];
        }
        return $conteos;
    }
}

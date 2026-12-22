<?php

namespace App\Http\Controllers\Sistema;

use DB;
use Exception;
use Carbon\Carbon;
use App\Jobs\ProcessFacturacion2;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Services\Facturacion\Preliquidacion;

/**
 * Facturación 2.0. Por ahora: previsualización del periodo (no escribe nada).
 * Usa los mismos permisos de la facturación actual.
 */
class Facturacion2Controller extends Controller
{
    public const FILTROS = ['morosos', 'pronto_pago', 'con_intereses', 'con_anticipos', 'saldo_a_favor', 'sin_contacto', 'con_avisos'];

    public function index()
    {
        return view('pages.operaciones.facturacion2.facturacion2-view');
    }

    public function preliquidacion(Request $request)
    {
        try {
            $resultado = (new Preliquidacion)->calcular();
        } catch (Exception $e) {
            Log::error('Facturación 2.0: previsualización', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
            return response()->json(['success' => false, 'message' => 'No se pudo calcular la previsualización: ' . $e->getMessage()], 422);
        }

        $filas = collect($resultado['nits']);
        $total = $filas->count();

        $buscar = mb_strtolower(trim((string) $request->get('search')));
        if ($buscar !== '') {
            $filas = $filas->filter(function ($f) use ($buscar) {
                $texto = mb_strtolower(implode(' ', [
                    $f['nombre'], $f['documento'], $f['apartamentos'], $f['email'],
                    collect($f['inmuebles'])->map(fn ($i) => "{$i['zona']} {$i['nombre']}")->implode(' '),
                ]));
                return str_contains($texto, $buscar);
            });
        }

        $filtro = $request->get('filtro');
        if (in_array($filtro, self::FILTROS, true)) {
            $filas = $filas->filter(fn ($f) => match ($filtro) {
                'morosos' => $f['moroso'],
                'pronto_pago' => $f['pronto_pago']['descuento'] > 0,
                'con_intereses' => $f['total_intereses'] > 0,
                'con_anticipos' => $f['anticipos'] > 0,
                'saldo_a_favor' => $f['a_pagar'] < 0,
                'sin_contacto' => !$f['email'] && !$f['celular'],
                'con_avisos' => (bool) $f['avisos'],
            });
        }

        // Primero los que tienen avisos; luego por inmueble
        $filas = $filas->sortBy([
            fn ($a, $b) => (bool) $b['avisos'] <=> (bool) $a['avisos'],
            fn ($a, $b) => strnatcasecmp($this->ubicacion($a), $this->ubicacion($b)),
        ])->values();

        $inicio = max(0, (int) $request->get('start', 0));
        $largo = (int) $request->get('length', 25);
        $pagina = $largo > 0 ? $filas->slice($inicio, min($largo, 200))->values() : $filas;

        return response()->json([
            'success' => true,
            'draw' => (int) $request->get('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filas->count(),
            'data' => $pagina,
            'periodo' => $resultado['periodo'],
            'avisos' => $resultado['avisos'],
            'bloqueado' => $resultado['bloqueado'],
            'resumen' => $resultado['resumen'],
            'por_concepto' => $resultado['por_concepto'] ?? null,
        ]);
    }

    /** Genera y causa el periodo con la 2.0 (en segundo plano, avisa el progreso por Pusher). */
    public function generar(Request $request)
    {
        try {
            $resultado = (new Preliquidacion)->calcular();
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'No se pudo calcular el periodo: ' . $e->getMessage()], 422);
        }

        if ($resultado['bloqueado']) {
            return response()->json(['success' => false, 'message' => 'Hay configuración por corregir (avisos en rojo). Corrígela y vuelve a intentar.'], 422);
        }
        $estado = $resultado['estado'] ?? [];
        if (!empty($estado['generado']) && $estado['version'] !== '2.0') {
            return response()->json(['success' => false, 'message' => 'Este periodo ya fue generado con la facturación actual. Elimínalo en Operaciones > Facturación antes de generarlo con la 2.0.'], 422);
        }
        if (!collect($resultado['nits'])->contains(fn ($f) => $f['total_periodo'] + $f['total_cuotas_anticipo'] > 0)) {
            return response()->json(['success' => false, 'message' => 'No hay nada por facturar en este periodo.'], 422);
        }

        $idEmpresa = (int) $request->user()->id_empresa;
        $bloqueo = ProcessFacturacion2::bloqueo($idEmpresa);
        if (!$bloqueo->get()) {
            return response()->json(['success' => false, 'message' => 'Ya hay una facturación en curso para esta empresa. Espera a que termine.'], 422);
        }

        try {
            ProcessFacturacion2::dispatch((int) $request->user()->id, $idEmpresa, $bloqueo->owner());
        } catch (Exception $e) {
            $bloqueo->release();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'message' => 'Generando y causando el periodo…', 'total' => count($resultado['nits'])]);
    }

    /** Pasa al siguiente periodo, solo si todo lo generado llegó a la contabilidad. */
    public function confirmar(Request $request)
    {
        $bloqueo = ProcessFacturacion2::bloqueo((int) $request->user()->id_empresa);
        if (!$bloqueo->get()) {
            return response()->json(['success' => false, 'message' => 'Hay una facturación en curso. Espera a que termine.'], 422);
        }

        try {
            $pre = new Preliquidacion;
            $estado = $pre->estado();

            if (empty($estado['generado'])) {
                return response()->json(['success' => false, 'message' => 'El periodo todavía no se ha generado.'], 422);
            }
            if ($estado['causadas'] < $estado['facturas']) {
                $faltan = $estado['facturas'] - $estado['causadas'];
                return response()->json(['success' => false, 'message' => "{$faltan} " . ($faltan === 1 ? 'factura no llegó' : 'facturas no llegaron') . ' a la contabilidad. Vuelve a generar antes de confirmar.'], 422);
            }

            $siguiente = Carbon::parse($pre->inicio())->addMonthNoOverflow()->format('Y-m-d');
            DB::connection('max')->table('entornos')->where('nombre', 'periodo_facturacion')->update(['valor' => $siguiente]);

            return response()->json(['success' => true, 'message' => 'Periodo confirmado.', 'periodo' => $siguiente]);
        } finally {
            $bloqueo->release();
        }
    }

    private function ubicacion(array $fila): string
    {
        $primero = $fila['inmuebles'][0] ?? null;
        return $primero ? "{$primero['zona']} {$primero['nombre']}" : "~{$fila['nombre']}";
    }
}

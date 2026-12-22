<?php

namespace App\Jobs;

use DB;
use Throwable;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Events\PrivateMessageEvent;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\Empresa\Empresa;
use App\Models\Portafolio\CentroCostos;
use App\Services\Facturacion\Generador;
use App\Services\Facturacion\Preliquidacion;

/**
 * Facturación 2.0: genera y causa el periodo, un copropietario a la vez.
 * Si uno falla se detiene y avisa; los anteriores quedan completos (cada uno es atómico)
 * y al volver a generar se reemplaza todo lo que la 2.0 haya hecho del periodo.
 */
class ProcessFacturacion2 implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600;
    public $tries = 1;

    public const BLOQUEO_SEGUNDOS = 3600;

    public function __construct(public int $idUsuario, public int $idEmpresa, public string $duenoBloqueo)
    {
    }

    public static function bloqueo(int $idEmpresa)
    {
        return Cache::lock("facturacion-empresa-{$idEmpresa}", self::BLOQUEO_SEGUNDOS);
    }

    public function handle()
    {
        $empresa = Empresa::find($this->idEmpresa);
        $canal = "facturacion2-{$empresa->token_db_maximo}_{$this->idUsuario}";
        $nombreActual = null;

        try {
            copyDBConnection('max', 'max');
            setDBInConnection('max', $empresa->token_db_maximo);
            copyDBConnection('sam', 'sam');
            setDBInConnection('sam', $empresa->token_db_portafolio);

            $this->avisar($canal, ['fase' => 'preparando', 'texto' => 'Calculando el periodo…']);

            $pre = new Preliquidacion;
            $resultado = $pre->calcular();
            $estado = $resultado['estado'] ?? [];

            if ($resultado['bloqueado']) {
                throw new Exception('Hay configuración por corregir (avisos en rojo). Corrígela y vuelve a generar.');
            }
            if (!empty($estado['generado']) && $estado['version'] !== '2.0') {
                throw new Exception('Este periodo ya fue generado con la facturación actual. Elimínalo en Operaciones > Facturación antes de generarlo con la 2.0.');
            }

            if (!empty($estado['generado'])) {
                $this->avisar($canal, ['fase' => 'eliminando', 'texto' => 'Reemplazando lo generado antes con la 2.0…']);
                $this->eliminarPropias($pre->inicio());
            }

            $nits = array_values(array_filter($resultado['nits'], fn ($f) => $f['total_periodo'] + $f['total_cuotas_anticipo'] > 0));
            $total = count($nits);
            $paso = max(1, (int) floor($total / 40));
            $generador = new Generador($pre, $this->idUsuario, (int) CentroCostos::value('id'));

            $hechas = 0;
            $valor = 0.0;
            foreach ($nits as $fila) {
                $nombreActual = $fila['nombre'];
                $r = $generador->nit($fila);
                $valor += $r['valor'];
                $hechas++;

                if ($hechas % $paso === 0 || $hechas === $total) {
                    $this->avisar($canal, ['fase' => 'generando', 'hechas' => $hechas, 'total' => $total, 'texto' => "Generando y causando {$hechas} de {$total}…"]);
                }
            }

            $this->avisar($canal, ['fase' => 'listo', 'tipo' => 'exito', 'success' => true, 'hechas' => $hechas, 'total' => $total, 'valor' => round($valor, 2)]);
        } catch (Throwable $e) {
            Log::error('Facturación 2.0: generar y causar', ['empresa' => $this->idEmpresa, 'nit' => $nombreActual, 'message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
            $this->avisar($canal, [
                'fase' => 'error',
                'tipo' => 'error',
                'success' => false,
                'message' => ($nombreActual ? "Se detuvo en {$nombreActual}: " : '') . $e->getMessage(),
            ]);
        } finally {
            Cache::restoreLock("facturacion-empresa-{$this->idEmpresa}", $this->duenoBloqueo)->release();
        }
    }

    /** Quita del periodo solo lo que generó la 2.0: facturas en Máximo y documentos en el ERP. */
    private function eliminarPropias(string $inicio): void
    {
        $max = DB::connection('max');
        $sam = DB::connection('sam');

        $max->table('facturacions')->where('fecha_manual', $inicio)->where('mensajes', Preliquidacion::MARCA)
            ->select('id', 'token_factura')->orderBy('id')
            ->chunkById(300, function ($facturas) use ($max, $sam) {
                $sam->beginTransaction();
                $max->beginTransaction();
                try {
                    $tokens = $facturas->pluck('token_factura')->filter()->all();
                    if ($tokens) {
                        $ids = $sam->table('fac_documentos')->whereIn('token_factura', $tokens)->pluck('id')->all();
                        if ($ids) {
                            $sam->table('documentos_generals')->whereIn('relation_id', $ids)->where('relation_type', 2)->delete();
                            $sam->table('fac_documentos')->whereIn('id', $ids)->delete();
                        }
                    }
                    $idsFacturas = $facturas->pluck('id')->all();
                    $max->table('facturacion_detalles')->whereIn('id_factura', $idsFacturas)->delete();
                    $max->table('facturacions')->whereIn('id', $idsFacturas)->delete();
                    $sam->commit();
                    $max->commit();
                } catch (Throwable $e) {
                    if ($sam->transactionLevel()) $sam->rollBack();
                    if ($max->transactionLevel()) $max->rollBack();
                    throw $e;
                }
            });
    }

    private function avisar(string $canal, array $datos): void
    {
        try {
            event(new PrivateMessageEvent($canal, $datos));
        } catch (Throwable $e) {
            Log::warning('Facturación 2.0: no se pudo avisar el progreso', ['message' => $e->getMessage()]);
        }
    }
}

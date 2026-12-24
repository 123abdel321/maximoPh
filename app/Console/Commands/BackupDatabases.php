<?php

namespace App\Console\Commands;

use App\Jobs\BackupDatabaseJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
//MODELS
use App\Models\Empresa\Empresa;

/**
 * Respalda la base central y la de cada empresa activa, una por una (la misma versión de Portafolio ERP).
 * Cada corrida queda en backup_ejecuciones para el panel Dioses > Respaldos.
 */
class BackupDatabases extends Command
{
    protected $signature = 'app:backup:databases
                            {--id=* : Solo estas empresas}
                            {--todas : También las empresas inactivas}
                            {--origen=programado : programado o manual (desde el panel)}
                            {--usuario= : Quien lo pidió desde el panel}';

    protected $description = 'Respalda la base central y la de cada empresa activa, una por una';

    public function handle(): int
    {
        $ids = array_filter((array) $this->option('id'));
        $empresas = Empresa::query()
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when(!$ids && !$this->option('todas'), fn ($q) => $q->where('estado', 1))
            ->whereNotNull('token_db_maximo')->where('token_db_maximo', '<>', '')
            ->orderBy('id')->get(['id', 'token_db_maximo']);

        $bases = $empresas->map(fn ($e) => [$e->token_db_maximo, $e->id]);
        if (!$ids || in_array('central', $ids, true)) $bases->prepend([config('database.connections.clientes.database'), null]);

        $inicio = now();
        $idEjecucion = DB::connection('clientes')->table('backup_ejecuciones')->insertGetId([
            'origen' => $this->option('origen') === 'manual' ? 'manual' : 'programado',
            'pedido_por' => $this->option('usuario') ?: null,
            'total' => count($bases),
            'hechos' => 0,
            'fallas' => 0,
            'bytes' => 0,
            'inicio' => $inicio,
            'created_at' => $inicio,
            'updated_at' => $inicio,
        ]);

        $hechos = 0;
        $bytes = 0;
        $fallas = [];
        foreach ($bases as [$db, $id]) {
            try {
                $tamano = BackupDatabaseJob::dispatchSync($db, $id);
                $hechos++;
                $bytes += $tamano;
                $this->line("<info>✔</info> $db (" . number_format($tamano / 1048576, 1) . ' MB)');
            } catch (\Throwable $e) {
                // Una base con problemas no deja a las demás sin respaldo
                $fallas[] = ['id_empresa' => $id, 'db' => $db, 'error' => mb_strimwidth($e->getMessage(), 0, 500, '…')];
                $this->line("<error>✘</error> $db: " . $e->getMessage());
                Log::error("[Respaldos] Falló $db: " . $e->getMessage());
            }

            // El panel ve el avance mientras corre
            DB::connection('clientes')->table('backup_ejecuciones')->where('id', $idEjecucion)->update([
                'hechos' => $hechos, 'fallas' => count($fallas), 'bytes' => $bytes,
                'detalle' => $fallas ? json_encode($fallas, JSON_UNESCAPED_UNICODE) : null,
                'updated_at' => now(),
            ]);
        }

        DB::connection('clientes')->table('backup_ejecuciones')->where('id', $idEjecucion)->update(['fin' => now(), 'updated_at' => now()]);

        $resumen = "Respaldos hechos: $hechos · Con fallas: " . count($fallas) . ' · Minutos: ' . (int) $inicio->diffInMinutes(now());
        $this->info($resumen);
        Log::info("[Respaldos] $resumen");

        return $fallas ? self::FAILURE : self::SUCCESS;
    }
}

<?php

namespace App\Jobs;

use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Bus\Dispatchable;
use Symfony\Component\Process\Process;

/**
 * Respalda una base en Spaces. Lo corre el comando app:backup:databases, una base a la vez:
 * no va a la cola, para no hacer todas al mismo tiempo y llevar el servidor al 100%.
 * Es la misma versión de Portafolio ERP, con la base de Máximo (token_db_maximo) y su carpeta.
 * Lanza una excepción si el respaldo no quedó completo.
 */
class BackupDatabaseJob
{
    use Dispatchable;

    public const CARPETA = 'backups-maximoph';

    /** Un respaldo comprimido más liviano que esto es una base vacía o un mysqldump que no exportó nada. */
    public const MINIMO_BYTES = 2048;

    protected $maxBackups = 10;

    /** @param int|null $idEmpresa null para la base central (clientes) */
    public function __construct(protected string $db, protected ?int $idEmpresa = null)
    {
    }

    public function handle(): int
    {
        $dir = storage_path('app/temp');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $nombre = "{$this->db}_" . date('Y_m_d_H_i_s') . '.sql.gz';
        $archivo = "$dir/$nombre";

        try {
            $this->exportar($archivo);
            clearstatcache(true, $archivo);
            $tamano = filesize($archivo);
            if ($tamano < self::MINIMO_BYTES) {
                throw new \RuntimeException("El respaldo pesa solo {$tamano} bytes: la base está vacía o no se exportó");
            }

            // Privado: son los datos completos de una copropiedad
            $disco = Storage::disk('do_spaces');
            $ruta = $disco->putFileAs(self::CARPETA, new File($archivo), $nombre, ['visibility' => 'private']);
            if (!$ruta || $disco->size($ruta) !== $tamano) throw new \RuntimeException('El respaldo no se subió completo a Spaces');

            $this->registrar($nombre, $disco->url($ruta), $tamano);
            $this->cleanOldBackups(); // solo después de uno bueno, para no quedarse sin respaldos

            return $tamano;
        } finally {
            if (is_file($archivo)) unlink($archivo);
        }
    }

    private function exportar(string $archivo): void
    {
        $c = config('database.connections.' . ($this->idEmpresa ? 'max' : 'clientes'));
        $opciones = [
            '--host=' . $c['host'], '--port=' . $c['port'], '--user=' . $c['username'],
            '--single-transaction', '--quick', // copia consistente sin bloquear las tablas a quien esté trabajando
            '--no-tablespaces',
        ];
        $version = new Process(['mysqldump', '--version']);
        $version->run();
        if (!str_contains($version->getOutput(), 'MariaDB')) $opciones[] = '--set-gtid-purged=OFF'; // para poder restaurarlo en otro servidor

        // pipefail: sin él, si mysqldump falla se toma el resultado de gzip y un respaldo vacío pasa por bueno.
        // nice: cede el procesador a quien esté usando el sistema.
        $proceso = new Process(
            ['bash', '-c', 'set -o pipefail; nice -n 19 mysqldump "$@" | nice -n 19 gzip > "$ARCHIVO_RESPALDO"', 'respaldo', ...$opciones, $this->db],
            null,
            ['MYSQL_PWD' => (string) $c['password'], 'ARCHIVO_RESPALDO' => $archivo],
            null,
            null
        );
        $proceso->run();
        if (!$proceso->isSuccessful()) throw new \RuntimeException('Falló mysqldump: ' . trim($proceso->getErrorOutput()));
    }

    /** Con reintento por el error 1615 (Prepared statement needs to be re-prepared) de la base administrada. */
    private function registrar(string $nombre, string $url, int $tamano): void
    {
        $this->conReintento(fn () => DB::connection('clientes')->table('backup_empresas')->insert([
            'id_empresa' => $this->idEmpresa,
            'url_file' => $url,
            'file_name' => $nombre,
            'tamano' => $tamano,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    protected function cleanOldBackups(): void
    {
        $viejos = DB::connection('clientes')->table('backup_empresas')
            ->when($this->idEmpresa, fn ($q) => $q->where('id_empresa', $this->idEmpresa), fn ($q) => $q->whereNull('id_empresa'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get()
            ->slice($this->maxBackups);

        $disco = Storage::disk('do_spaces');
        foreach ($viejos as $backup) {
            try {
                if (trim((string) $backup->file_name) !== '') {
                    $ruta = self::CARPETA . '/' . $backup->file_name;
                    if ($disco->exists($ruta)) $disco->delete($ruta);
                }
                $this->conReintento(fn () => DB::connection('clientes')->table('backup_empresas')->where('id', $backup->id)->delete());
            } catch (\Throwable $e) {
                Log::error("[Respaldos] No se pudo borrar el respaldo viejo {$backup->id}: " . $e->getMessage());
            }
        }
    }

    private function conReintento(callable $consulta, int $intentos = 3)
    {
        for ($i = 1; ; $i++) {
            try {
                return $consulta();
            } catch (\Throwable $e) {
                if ($i >= $intentos || !str_contains($e->getMessage(), 'Prepared statement needs to be re-prepared')) throw $e;
                DB::connection('clientes')->reconnect();
                sleep(1);
            }
        }
    }
}

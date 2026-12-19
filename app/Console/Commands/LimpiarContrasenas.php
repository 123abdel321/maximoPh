<?php

namespace App\Console\Commands;

use DateTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LimpiarContrasenas extends Command
{
    protected $signature = 'seguridad:limpiar-contrasenas {--aplicar : Sin esta opción solo cuenta, no cambia nada}';
    protected $description = 'Quita las contraseñas que el login guardaba en la tabla de visitantes y en los logs';

    private array $zonas;

    public function handle(): int
    {
        $this->zonas = array_flip(DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC));
        $aplicar = (bool) $this->option('aplicar');

        $visitantes = 0;
        DB::connection('clientes')->table('visitantes')->select('id', 'timezone')->whereNotNull('timezone')
            ->chunkById(1000, function ($filas) use (&$visitantes, $aplicar) {
                foreach ($filas as $fila) {
                    $limpio = $this->limpiar($fila->timezone);
                    if ($limpio === $fila->timezone) {
                        continue;
                    }
                    $visitantes++;
                    if ($aplicar) {
                        DB::connection('clientes')->table('visitantes')->where('id', $fila->id)->update(['timezone' => $limpio]);
                    }
                }
            });
        $this->line("Visitantes con contraseña: $visitantes");

        foreach (glob(storage_path('logs/*.log')) as $archivo) {
            $lineas = $this->limpiarLog($archivo, $aplicar);
            if ($lineas) {
                $this->line(basename($archivo) . ": $lineas líneas con contraseña");
            }
        }

        $this->info($aplicar ? 'Listo: quedaron borradas.' : 'No se cambió nada. Para borrarlas: php artisan seguridad:limpiar-contrasenas --aplicar');

        return self::SUCCESS;
    }

    /** Deja la zona horaria o el correo del intento; cualquier otra cosa en esa columna era una contraseña. */
    private function limpiar(string $valor): ?string
    {
        if ($valor === '' || isset($this->zonas[$valor]) || (str_starts_with($valor, 'email: ') && !str_contains($valor, ' - pass: '))) {
            return $valor;
        }
        if (preg_match('/^(email: .*?) - pass: /s', $valor, $partes)) {
            return $partes[1];
        }
        $zona = explode('. pass: ', $valor, 2)[0];

        return isset($this->zonas[$zona]) ? $zona : null;
    }

    private function limpiarLog(string $archivo, bool $aplicar): int
    {
        $origen = fopen($archivo, 'r');
        $limpio = tmpfile();
        $cambiadas = 0;

        while (($linea = fgets($origen)) !== false) {
            $nueva = $linea;
            if (str_contains($linea, '"timezone":"')) {
                $nueva = preg_replace_callback('/"timezone":("(?:[^"\\\\]|\\\\.)*")/', fn ($m) => '"timezone":' . json_encode($this->limpiar((string) json_decode($m[1]))), $linea) ?? $linea;
                // Solo cuenta si cambió el contenido y no la forma de escribirlo
                $nueva = str_replace('\\/', '/', $nueva) === str_replace('\\/', '/', $linea) ? $linea : $nueva;
            } elseif (str_contains($linea, 'Fallido login Email: ')) {
                $nueva = preg_replace('/(Fallido login Email: .*?) Pass: .*/', '$1', $linea);
            }
            $cambiadas += $nueva !== $linea ? 1 : 0;
            fwrite($limpio, $nueva);
        }
        fclose($origen);

        if ($cambiadas && $aplicar) {
            // Se escribe sobre el mismo archivo para no cambiarle dueño ni permisos
            rewind($limpio);
            file_put_contents($archivo, $limpio);
        }
        fclose($limpio);

        return $cambiadas;
    }
}

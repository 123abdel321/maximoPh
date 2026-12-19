<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CerrarSesiones extends Command
{
    protected $signature = 'seguridad:cerrar-sesiones {--aplicar : Sin esta opción solo cuenta, no cambia nada}';
    protected $description = 'Saca a todos los usuarios para que vuelvan a entrar y anula los tokens guardados';

    public function handle(): int
    {
        $db = DB::connection('clientes');
        $tokens = fn () => $db->table('personal_access_tokens')->where('name', 'web_token');
        $guardados = fn () => $db->table('users')->whereNotNull('remember_token')->where('remember_token', '<>', '');
        $enArchivos = config('session.driver') === 'file';
        $sesiones = $enArchivos ? array_filter(glob(config('session.files') . '/*'), fn ($a) => strlen(basename($a)) === 40) : [];

        $this->line('Tokens de la página: ' . $tokens()->count());
        $this->line('Usuarios con token guardado a la vista: ' . $guardados()->count());
        $this->line('Sesiones abiertas (' . config('session.driver') . '): ' . count($sesiones));
        $this->line('Tokens de otros sistemas, no se tocan: ' . $db->table('personal_access_tokens')->where('name', '<>', 'web_token')->count());

        if (!$this->option('aplicar')) {
            $this->info('No se cambió nada. Para cerrarlas: php artisan seguridad:cerrar-sesiones --aplicar');

            return self::SUCCESS;
        }

        // Con la sesión viva y sin token, la página abriría vacía: se cierran las dos cosas o ninguna
        if (!$enArchivos) {
            $this->error('Las sesiones no se guardan en archivos en este servidor. No se cambió nada.');

            return self::FAILURE;
        }
        $tokens()->delete();
        $guardados()->update(['remember_token' => null]);
        array_map(fn ($archivo) => @unlink($archivo), $sesiones);
        $this->info('Listo: todos deben volver a entrar.');

        return self::SUCCESS;
    }
}

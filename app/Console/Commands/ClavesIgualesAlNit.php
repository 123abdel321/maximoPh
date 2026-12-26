<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Busca a los administradores cuya contraseña es el NIT de una de sus empresas (así los creaba el instalador)
 * y, con --cambiar, les pone una clave aleatoria. El NIT es público: con él y el correo cualquiera entraba.
 * El 2026-12-25 un script usó correo + NIT de 23 copropiedades para entrar a Portafolio ERP.
 *
 * Revisa dueños y usuarios con rol 1 o 2 (los que administran). Los residentes no: su clave es su documento
 * y son miles; cambiárselas sin aviso los dejaría por fuera.
 *
 * Las personas recuperan la clave con «¿Olvidaste tu contraseña?» en el login (código al correo, 1 hora).
 *
 *   php artisan seguridad:claves-nit                              (solo muestra)
 *   php artisan seguridad:claves-nit --cambiar                    (cambia las claves)
 *   php artisan seguridad:claves-nit --cambiar --cerrar-sesiones  (y los saca de sus sesiones abiertas)
 */
class ClavesIgualesAlNit extends Command
{
    protected $signature = 'seguridad:claves-nit
                            {--cambiar : Cambia las claves; sin esto solo muestra a quién le pasa}
                            {--cerrar-sesiones : Cierra las sesiones abiertas de los afectados}';

    protected $description = 'Cambia las contraseñas de los administradores que son iguales al NIT de la empresa';

    public function handle(): int
    {
        $cambiar = (bool) $this->option('cambiar');
        $cerrar = (bool) $this->option('cerrar-sesiones');
        $db = DB::connection('clientes');

        // Cada administrador con los NIT de sus empresas (como dueño o con rol 1/2)
        $filas = $db->table('usuario_empresas AS ue')
            ->join('empresas AS e', 'e.id', 'ue.id_empresa')
            ->whereIn('ue.id_rol', [1, 2])
            ->whereNotNull('e.nit')->where('e.nit', '<>', '')
            ->select('ue.id_usuario', 'e.id AS id_empresa', 'e.nit', 'e.dv', 'e.razon_social')
            ->union($db->table('empresas AS e')
                ->whereNotNull('e.id_usuario_owner')->whereNotNull('e.nit')->where('e.nit', '<>', '')
                ->select('e.id_usuario_owner AS id_usuario', 'e.id AS id_empresa', 'e.nit', 'e.dv', 'e.razon_social'))
            ->get()
            ->groupBy('id_usuario');

        $this->info("Revisando {$filas->count()} usuarios... (tarda: cada revisión de clave es lenta a propósito)");
        $barra = $this->output->createProgressBar($filas->count());

        $afectados = [];
        foreach (User::whereIn('id', $filas->keys())->get(['id', 'email', 'firstname', 'lastname', 'password']) as $usuario) {
            $barra->advance();
            if (!$usuario->password) continue;

            foreach ($filas[$usuario->id]->unique('id_empresa') as $e) {
                $nit = preg_replace('/\D/', '', (string) $e->nit);
                $candidatos = array_unique(array_filter([
                    (string) $e->nit, $nit,
                    $e->dv !== null && $e->dv !== '' ? $nit . $e->dv : null,
                    $e->dv !== null && $e->dv !== '' ? "{$nit}-{$e->dv}" : null,
                ]));

                foreach ($candidatos as $clave) {
                    if (Hash::check($clave, $usuario->password)) {
                        $afectados[] = ['usuario' => $usuario, 'empresa' => $e];
                        continue 3;
                    }
                }
            }
        }
        $barra->finish();
        $this->newLine(2);

        if (!$afectados) {
            $this->info('Ningún administrador tiene como contraseña el NIT de su empresa.');
            return self::SUCCESS;
        }

        $this->table(['ID', 'Correo', 'Empresa', 'NIT'], array_map(fn ($a) => [
            $a['usuario']->id, $a['usuario']->email, $a['empresa']->razon_social, $a['empresa']->nit,
        ], $afectados));

        if (!$cambiar) {
            $this->warn(count($afectados) . ' administradores tienen como contraseña el NIT. Corre de nuevo con --cambiar para arreglarlo.');
            return self::SUCCESS;
        }

        $ids = [];
        foreach ($afectados as $a) {
            $usuario = User::find($a['usuario']->id);
            $usuario->password = Str::random(40); // el modelo la cifra; nadie la conoce: se recupera por correo
            $usuario->save();
            $ids[] = $usuario->id;
        }

        $sesiones = $cerrar ? $this->cerrarSesiones($ids) : 0;

        Log::warning('[Seguridad] Contraseñas iguales al NIT cambiadas', ['usuarios' => $ids]);
        $this->info(count($ids) . ' contraseñas cambiadas por claves aleatorias.' . ($cerrar ? " Sesiones cerradas: {$sesiones}." : ''));
        $this->line('Las personas ponen una clave nueva con «¿Olvidaste tu contraseña?» en el login (les llega un código al correo).');

        return self::SUCCESS;
    }

    /** Tokens, token guardado y archivos de sesión de esos usuarios. Devuelve cuántas cosas cerró. */
    private function cerrarSesiones(array $ids): int
    {
        $db = DB::connection('clientes');
        $cerradas = $db->table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $ids)->delete();
        $db->table('users')->whereIn('id', $ids)->update(['remember_token' => null]);

        if (config('session.driver') === 'file') {
            $buscados = array_flip($ids);
            foreach (glob(config('session.files') . '/*') as $archivo) {
                if (strlen(basename($archivo)) !== 40) continue;
                $contenido = (string) @file_get_contents($archivo);
                // Laravel guarda el usuario como login_web_<hash>";i:<id>;
                if (preg_match('/login_web_[a-f0-9]+";i:(\d+);/', $contenido, $m) && isset($buscados[(int) $m[1]])) {
                    @unlink($archivo);
                    $cerradas++;
                }
            }
        }

        return $cerradas;
    }
}

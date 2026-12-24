<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Junta en el menú "Dioses" los menús que solo ve el rol DIOS.
 * Un menú es "solo de dioses" si su permiso de lectura ("{code_name} read") lo tiene un rol DIOS
 * y ningún otro rol (ni los generales ni los que crea cada empresa).
 *
 *   php artisan menus:dioses                          muestra cuáles se moverían, sin cambiar nada
 *   php artisan menus:dioses --mover                  los pasa a Dioses
 *   php artisan menus:dioses --mover --url=email      solo esos (también sirve para uno que no salga en la lista)
 *   php artisan menus:dioses --devolver               los regresa a donde estaban
 *
 * Mover cambia solo el lugar en el lateral: los permisos siguen iguales.
 */
class MenusDioses extends Command
{
    protected $signature = 'menus:dioses
                            {--mover : Pasar los menús a Dioses}
                            {--devolver : Regresar a su lugar los menús que se pasaron a Dioses}
                            {--url=* : Solo estos menús (por su url)}';

    protected $description = 'Lista o pasa al menú Dioses los menús que solo ve el rol DIOS';

    public function handle(): int
    {
        $db = DB::connection('clientes');
        $idDioses = $db->table('componentes_menus')->whereNull('id_padre')->where('nombre', 'Dioses')->value('id');
        if (!$idDioses) {
            $this->error('No existe el menú Dioses: corre primero las migraciones de clientes.');
            return self::FAILURE;
        }
        $urls = array_filter((array) $this->option('url'));

        if ($this->option('devolver')) {
            $menus = $db->table('componentes_menus')->where('id_padre', $idDioses)->whereNotNull('id_padre_original')
                ->when($urls, fn ($q) => $q->whereIn('url', $urls))->get();
            foreach ($menus as $m) {
                $db->table('componentes_menus')->where('id', $m->id)->update([
                    'id_padre' => $m->id_padre_original,
                    'orden_menu' => $m->orden_menu_original ?? $m->orden_menu,
                    'id_padre_original' => null,
                    'orden_menu_original' => null,
                    'updated_at' => now(),
                ]);
                $this->line("<info>↩</info> {$m->nombre} ({$m->url})");
            }
            $this->info($menus->count() . ' menús regresaron a su lugar.');
            return self::SUCCESS;
        }

        $padres = $db->table('componentes_menus')->whereNull('id_padre')->pluck('nombre', 'id');
        $menus = $db->table('componentes_menus')
            ->whereNotNull('id_padre')->where('id_padre', '<>', $idDioses)
            ->whereNotNull('id_componente')->where('estado', 1)
            ->when($urls, fn ($q) => $q->whereIn('url', $urls), fn ($q) => $q->where('code_name', '<>', ''))
            ->orderBy('orden_menu')->get();

        $elegidos = $urls ? $menus : $menus->filter(fn ($m) => $this->soloDioses($m->code_name));

        if ($urls && $faltan = array_diff($urls, $menus->pluck('url')->all())) {
            $this->warn('No se encontraron (o ya están en Dioses): ' . implode(', ', $faltan));
        }
        if ($elegidos->isEmpty()) {
            $this->info('No hay menús para pasar a Dioses.');
            return self::SUCCESS;
        }

        $this->table(['Menú', 'url', 'Está en', 'Permiso'], $elegidos->map(fn ($m) => [
            $m->nombre, $m->url, $padres[$m->id_padre] ?? '?', $m->code_name ? "{$m->code_name} read" : '(sin permiso: lo ven todos)',
        ]));

        if (!$this->option('mover')) {
            $this->line('Nada cambió. Para pasarlos a Dioses: php artisan menus:dioses --mover');
            return self::SUCCESS;
        }

        $orden = 2; // Respaldos es el 99.1
        foreach ($elegidos as $m) {
            $db->table('componentes_menus')->where('id', $m->id)->update([
                'id_padre_original' => $m->id_padre,
                'orden_menu_original' => $m->orden_menu,
                'id_padre' => $idDioses,
                'orden_menu' => '99.' . $orden++,
                'updated_at' => now(),
            ]);
        }
        $this->info($elegidos->count() . ' menús pasaron a Dioses. Se ven al recargar la página.');

        return self::SUCCESS;
    }

    private ?array $permisosPorRol = null;

    private function soloDioses(string $codeName): bool
    {
        $db = DB::connection('clientes');
        $idPermiso = $db->table('permissions')->where('name', "{$codeName} read")->value('id');
        if (!$idPermiso) return false;

        $this->permisosPorRol ??= $db->table('roles_generales')->get(['nombre', 'ids_permission'])
            ->map(fn ($r) => [strtoupper(trim($r->nombre)) === 'DIOS', array_filter(explode(',', (string) $r->ids_permission))])
            ->all();

        $dios = false;
        foreach ($this->permisosPorRol as [$esDios, $ids]) {
            if (!in_array((string) $idPermiso, $ids, true)) continue;
            if (!$esDios) return false;
            $dios = true;
        }

        return $dios;
    }
}

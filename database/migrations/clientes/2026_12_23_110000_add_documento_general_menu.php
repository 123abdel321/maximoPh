<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones > Documentos generales (la captura de Portafolio ERP) y los permisos para editar lo ya grabado:
 *   documentogeneral read    capturar documentos
 *   documentogeneral update  abrir y cambiar un documento ya grabado
 *   recibo update            abrir y cambiar un recibo ya grabado
 * Portafolio deja editar todo con la llave de la empresa: estos permisos los hace cumplir PuenteErpController.
 * Se dan a los roles generales DIOS y ADMINISTRADOR; a los demás, desde Configuración > Roles.
 * Los usuarios los reciben al volver a iniciar sesión (LoginController copia los permisos del rol).
 */
return new class extends Migration
{
    protected $connection = 'clientes';

    private const ROLES = ['DIOS', 'ADMINISTRADOR'];

    public function up(): void
    {
        $db = DB::connection('clientes');
        $recibo = $db->table('componentes_menus')->where('url', 'recibo')->first();
        if (!$recibo) return;

        $idMenu = $db->table('componentes_menus')->where('url', 'documentogeneral')->value('id');
        if (!$idMenu) {
            $idMenu = $db->table('componentes_menus')->insertGetId([
                'id_padre' => $recibo->id_padre,
                'id_componente' => $recibo->id_componente,
                'nombre' => 'Documentos generales',
                'tipo' => $recibo->tipo,
                'url' => 'documentogeneral',
                'icon' => 'fas fa-book',
                'code_name' => 'documentogeneral',
                'estado' => 1,
                'orden_menu' => $recibo->orden_menu . '.5',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $ids = [
            $this->permiso('documentogeneral read', $idMenu),
            $this->permiso('documentogeneral update', $idMenu),
            $this->permiso('recibo update', $recibo->id),
        ];

        $roles = $db->table('roles_generales')->where('id_empresa', 0)->whereIn('nombre', self::ROLES)->get(['id', 'ids_permission']);
        foreach ($roles as $rol) {
            $actuales = array_filter(explode(',', (string) $rol->ids_permission));
            $todos = array_values(array_unique(array_merge($actuales, array_map('strval', $ids))));
            $db->table('roles_generales')->where('id', $rol->id)->update(['ids_permission' => implode(',', $todos)]);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $db = DB::connection('clientes');
        $ids = $db->table('permissions')->whereIn('name', ['documentogeneral read', 'documentogeneral update', 'recibo update'])->pluck('id')->map(fn ($id) => (string) $id)->all();

        foreach ($db->table('roles_generales')->get(['id', 'ids_permission']) as $rol) {
            $quedan = array_diff(array_filter(explode(',', (string) $rol->ids_permission)), $ids);
            $db->table('roles_generales')->where('id', $rol->id)->update(['ids_permission' => implode(',', $quedan)]);
        }

        $db->table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        $db->table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        $db->table('permissions')->whereIn('id', $ids)->delete();
        $db->table('componentes_menus')->where('url', 'documentogeneral')->delete();

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function permiso(string $nombre, int $idMenu): int
    {
        $db = DB::connection('clientes');
        $id = $db->table('permissions')->where('name', $nombre)->where('guard_name', 'sanctum')->value('id');

        return $id ?: $db->table('permissions')->insertGetId([
            'name' => $nombre,
            'id_componente_menu' => $idMenu,
            'guard_name' => 'sanctum',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};

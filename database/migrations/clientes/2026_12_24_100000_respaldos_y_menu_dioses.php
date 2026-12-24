<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Panel de respaldos y el menú "Dioses":
 *   backup_empresas.tamano          lo que pesa cada respaldo, para ver los vacíos o los que bajaron de golpe
 *   backup_ejecuciones              cada corrida de app:backup:databases (la de la noche o la pedida en el panel)
 *   componentes_menus.id_padre_original y orden_menu_original  dónde estaba un menú antes de pasarlo a Dioses (php artisan menus:dioses)
 *   Dioses > Respaldos              con el permiso "respaldos read", solo para el rol general DIOS
 * Los dioses lo ven al volver a iniciar sesión o al cambiar de empresa (se copian los permisos del rol).
 */
return new class extends Migration
{
    protected $connection = 'clientes';

    public function up(): void
    {
        $schema = Schema::connection('clientes');

        if (!$schema->hasColumn('backup_empresas', 'tamano')) {
            $schema->table('backup_empresas', function (Blueprint $table) {
                $table->unsignedBigInteger('tamano')->nullable()->after('file_name');
            });
        }

        if (!$schema->hasTable('backup_ejecuciones')) {
            $schema->create('backup_ejecuciones', function (Blueprint $table) {
                $table->id();
                $table->string('origen', 20)->default('programado');
                $table->string('pedido_por', 150)->nullable();
                $table->unsignedInteger('total')->default(0);
                $table->unsignedInteger('hechos')->default(0);
                $table->unsignedInteger('fallas')->default(0);
                $table->unsignedBigInteger('bytes')->default(0);
                $table->json('detalle')->nullable()->comment('Las bases que fallaron y por qué');
                $table->dateTime('inicio');
                $table->dateTime('fin')->nullable();
                $table->timestamps();
                $table->index('inicio');
            });
        }

        if (!$schema->hasColumn('componentes_menus', 'id_padre_original')) {
            $schema->table('componentes_menus', function (Blueprint $table) {
                $table->integer('id_padre_original')->nullable()->after('id_padre');
                $table->string('orden_menu_original', 100)->nullable()->after('orden_menu');
            });
        }

        $db = DB::connection('clientes');

        $idDioses = $db->table('componentes_menus')->whereNull('id_padre')->where('nombre', 'Dioses')->value('id');
        if (!$idDioses) {
            $idDioses = $db->table('componentes_menus')->insertGetId([
                'id_padre' => null,
                'id_componente' => null, // los padres no llevan componente: así no salen como opción suelta
                'tipo' => 0,
                'nombre' => 'Dioses',
                'url' => '',
                'icon' => 'fas fa-crown',
                'code_name' => '',
                'orden_menu' => '99',
                'estado' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $idMenu = $db->table('componentes_menus')->where('url', 'respaldos')->value('id');
        if (!$idMenu) {
            $idMenu = $db->table('componentes_menus')->insertGetId([
                'id_padre' => $idDioses,
                'id_componente' => $idDioses,
                'tipo' => 1,
                'nombre' => 'Respaldos',
                'url' => 'respaldos',
                'icon' => 'fas fa-database',
                'code_name' => 'respaldos',
                'orden_menu' => '99.1',
                'estado' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $idPermiso = $db->table('permissions')->where('name', 'respaldos read')->where('guard_name', 'sanctum')->value('id')
            ?: $db->table('permissions')->insertGetId([
                'name' => 'respaldos read',
                'id_componente_menu' => $idMenu,
                'guard_name' => 'sanctum',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        foreach ($db->table('roles_generales')->where('id_empresa', 0)->where('nombre', 'DIOS')->get(['id', 'ids_permission']) as $rol) {
            $actuales = array_filter(explode(',', (string) $rol->ids_permission));
            if (!in_array((string) $idPermiso, $actuales, true)) $actuales[] = (string) $idPermiso;
            $db->table('roles_generales')->where('id', $rol->id)->update(['ids_permission' => implode(',', $actuales)]);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $db = DB::connection('clientes');
        $schema = Schema::connection('clientes');

        $idDioses = $db->table('componentes_menus')->whereNull('id_padre')->where('nombre', 'Dioses')->value('id');

        // Los menús que se pasaron a Dioses vuelven a su lugar
        if ($schema->hasColumn('componentes_menus', 'id_padre_original') && $idDioses) {
            $db->table('componentes_menus')->where('id_padre', $idDioses)->whereNotNull('id_padre_original')
                ->update([
                    'id_padre' => $db->raw('id_padre_original'),
                    'orden_menu' => $db->raw('COALESCE(orden_menu_original, orden_menu)'),
                ]);
        }

        $ids = $db->table('permissions')->where('name', 'respaldos read')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach ($db->table('roles_generales')->get(['id', 'ids_permission']) as $rol) {
            $quedan = array_diff(array_filter(explode(',', (string) $rol->ids_permission)), $ids);
            $db->table('roles_generales')->where('id', $rol->id)->update(['ids_permission' => implode(',', $quedan)]);
        }
        $db->table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        $db->table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        $db->table('permissions')->whereIn('id', $ids)->delete();
        $db->table('componentes_menus')->where('url', 'respaldos')->delete();
        if ($idDioses && !$db->table('componentes_menus')->where('id_padre', $idDioses)->exists()) {
            $db->table('componentes_menus')->where('id', $idDioses)->delete();
        }

        if ($schema->hasColumn('componentes_menus', 'id_padre_original')) {
            $schema->table('componentes_menus', fn (Blueprint $table) => $table->dropColumn(['id_padre_original', 'orden_menu_original']));
        }
        $schema->dropIfExists('backup_ejecuciones');
        if ($schema->hasColumn('backup_empresas', 'tamano')) {
            $schema->table('backup_empresas', fn (Blueprint $table) => $table->dropColumn('tamano'));
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menú Operaciones > Facturación 2.0, al lado de la facturación actual.
 * Usa el mismo permiso (facturacion read) para no crear permisos nuevos.
 */
return new class extends Migration
{
    protected $connection = 'clientes';

    public function up(): void
    {
        $db = DB::connection('clientes');
        if ($db->table('componentes_menus')->where('url', 'facturacion2')->exists()) return;

        $actual = $db->table('componentes_menus')->where('url', 'facturacion')->first();
        if (!$actual) return;

        $db->table('componentes_menus')->insert([
            'id_padre' => $actual->id_padre,
            'id_componente' => $actual->id_componente,
            'nombre' => 'Facturación 2.0',
            'tipo' => $actual->tipo,
            'url' => 'facturacion2',
            'icon' => 'fas fa-file-invoice-dollar',
            'code_name' => 'facturacion',
            'estado' => 1,
            'orden_menu' => $actual->orden_menu . '.5',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::connection('clientes')->table('componentes_menus')->where('url', 'facturacion2')->delete();
    }
};

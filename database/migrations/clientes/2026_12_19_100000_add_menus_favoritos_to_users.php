<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'clientes';

    public function up(): void
    {
        if (Schema::connection('clientes')->hasColumn('users', 'menus_favoritos')) return;

        Schema::connection('clientes')->table('users', function (Blueprint $table) {
            $table->text('menus_favoritos')->nullable(); // JSON: menús que fijó en Inicio
        });
    }

    public function down(): void
    {
        Schema::connection('clientes')->table('users', function (Blueprint $table) {
            $table->dropColumn('menus_favoritos');
        });
    }
};

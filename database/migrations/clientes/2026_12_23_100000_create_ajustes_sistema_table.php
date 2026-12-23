<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes generales de Máximo (valen para todas las empresas y usuarios).
 * Primer uso: el tema de temporada que escogen los dioses desde la tuerca del encabezado.
 */
return new class extends Migration
{
    protected $connection = 'clientes';

    public function up(): void
    {
        if (Schema::connection('clientes')->hasTable('ajustes_sistema')) return;

        Schema::connection('clientes')->create('ajustes_sistema', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->text('valor')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('clientes')->dropIfExists('ajustes_sistema');
    }
};

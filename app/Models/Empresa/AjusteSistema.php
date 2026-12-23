<?php

namespace App\Models\Empresa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes generales de Máximo: una fila por clave, valen para todos.
 */
class AjusteSistema extends Model
{
    protected $connection = 'clientes';

    protected $table = 'ajustes_sistema';

    protected $fillable = ['clave', 'valor', 'updated_by'];

    /** Tema de temporada: auto = navidad del 7 de diciembre (velitas) al 6 de enero (Reyes). */
    public const TEMAS = ['auto', 'navidad', 'ninguno'];

    public static function valor(string $clave, ?string $porDefecto = null): ?string
    {
        // Sin la tabla (migración pendiente) el sistema sigue normal
        if (!Schema::connection('clientes')->hasTable('ajustes_sistema')) return $porDefecto;

        return static::where('clave', $clave)->value('valor') ?? $porDefecto;
    }

    public static function guardar(string $clave, ?string $valor, ?int $usuario = null): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor, 'updated_by' => $usuario]);
    }

    public static function tema(): string
    {
        $tema = static::valor('tema', 'auto');
        return in_array($tema, self::TEMAS, true) ? $tema : 'auto';
    }

    /** El tema que se ve hoy: 'navidad' o null. */
    public static function temaActivo(?string $tema = null, ?Carbon $hoy = null): ?string
    {
        $tema = $tema ?? static::tema();
        if ($tema === 'navidad') return 'navidad';
        if ($tema === 'ninguno') return null;

        $hoy = $hoy ?? now();
        $enTemporada = ($hoy->month === 12 && $hoy->day >= 7) || ($hoy->month === 1 && $hoy->day <= 6);
        return $enTemporada ? 'navidad' : null;
    }
}

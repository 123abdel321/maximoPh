<?php

namespace App\Console\Commands;

use Illuminate\Support\Str;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RotarLlavesErp extends Command
{
    protected $signature = 'seguridad:rotar-llaves-erp {--aplicar : Sin esta opción solo revisa, no cambia nada}';
    protected $description = 'Cambia la llave con la que cada empresa entra a Portafolio ERP y anula la anterior';

    public function handle(): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $clientes = DB::connection('clientes');
        $erp = DB::connection('cliporta');
        $listas = $fallidas = 0;

        $empresas = $clientes->table('empresas')->whereNotNull('token_api_portafolio')->where('token_api_portafolio', '<>', '')
            ->get(['id', 'razon_social', 'token_api_portafolio'])
            ->groupBy('token_api_portafolio'); // por si dos empresas comparten llave

        foreach ($empresas as $llave => $grupo) {
            $nombres = $grupo->map(fn ($e) => "$e->id $e->razon_social")->implode(', ');
            $fila = preg_match('/^(?:Bearer\s+)?(\d+)\|(\S+)$/', $llave, $partes)
                ? $erp->table('personal_access_tokens')->where('id', $partes[1])->first()
                : null;

            if (!$fila || !hash_equals($fila->token, hash('sha256', $partes[2]))) {
                $this->warn("No coincide con Portafolio, se deja igual: $nombres");
                $fallidas++;
                continue;
            }

            if ($aplicar) {
                $nueva = Str::random(40);
                $clientes->transaction(function () use ($clientes, $erp, $fila, $partes, $nueva, $llave) {
                    $clientes->table('empresas')->where('token_api_portafolio', $llave)->update(['token_api_portafolio' => "Bearer $fila->id|$nueva"]);
                    $erp->transaction(function () use ($erp, $fila, $partes, $nueva) {
                        $erp->table('personal_access_tokens')->where('id', $fila->id)->update(['token' => hash('sha256', $nueva)]);
                        $erp->table('users')->where('id', $fila->tokenable_id)->where('remember_token', "$fila->id|$partes[2]")->update(['remember_token' => "$fila->id|$nueva"]);
                    });
                });
            }
            $listas++;
            $this->line(($aplicar ? 'Cambiada: ' : 'Se puede cambiar: ') . $nombres);
        }

        $this->info("$listas " . ($aplicar ? 'cambiadas' : 'por cambiar') . ", $fallidas sin cambio." . ($aplicar ? '' : ' Para cambiarlas: php artisan seguridad:rotar-llaves-erp --aplicar'));

        return self::SUCCESS;
    }
}

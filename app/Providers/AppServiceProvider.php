<?php

namespace App\Providers;

use App\Observers\MessageObserver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobReleasedAfterException;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
//MODELS SISTEMA
use App\Models\Sistema\Turno;
use App\Models\Sistema\Pqrsf;
use App\Models\Sistema\Message;
use App\Models\Sistema\Porteria;
use App\Models\Sistema\Novedades;
use App\Models\Sistema\TurnoEvento;
use App\Models\Portafolio\ConRecibos;
use App\Models\Sistema\PqrsfMensajes;
use App\Models\Sistema\PorteriaEvento;
use App\Models\Portafolio\FacDocumentos;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Relation::morphMap([
            '2' => FacDocumentos::class,
            '6' => ConRecibos::class,
            '10' => Porteria::class,
            '11' => PorteriaEvento::class,
            '12' => Pqrsf::class,
            '13' => PqrsfMensajes::class,
            '14' => Turno::class,
            '15' => TurnoEvento::class,
            '16' => Novedades::class,
            '17' => Message::class
		]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Las sesiones de personas (página y api/login) dejan de servir si no se usan en estos días:
        // una llave olvidada o robada ya no vale para siempre. Las de otros sistemas no se tocan.
        \Laravel\Sanctum\Sanctum::authenticateAccessTokensUsing(function ($llave, bool $valida) {
            if (!$valida || !in_array($llave->name, ['web_token', 'api_token'], true)) return $valida;
            $ultimoUso = $llave->last_used_at ?? $llave->created_at;
            return $ultimoUso && $ultimoUso->gt(now()->subDays(max(1, (int) config('sanctum.inactividad_dias', 30))));
        });
        Message::observe(MessageObserver::class);

        // Los workers viven días: si no cierran sus conexiones (clientes, max, sam...) quedan abiertas
        // sin uso y MySQL llega a "Too many connections". Se cierran al terminar cada job.
        Event::listen([JobProcessed::class, JobFailed::class, JobReleasedAfterException::class], function ($event) {
            // En sync el job corre dentro de la petición web: cerrar ahí rompería sus transacciones
            if ($event->connectionName === "sync") {
                return;
            }
            foreach (array_keys(DB::getConnections()) as $nombre) {
                if (DB::connection($nombre)->transactionLevel() === 0) {
                    DB::disconnect($nombre);
                }
            }
        });
    }
}

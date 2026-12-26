<?php

namespace App\Http\Middleware;

use DB;
use Config;
use Closure;
use App\Providers\RouteServiceProvider;
//MODELS
use App\Models\Empresa\Empresa;

class ClientConnectionWeb
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
		$user = $request->user();
        
        if(!$user->has_empresa){
            return redirect(RouteServiceProvider::SELECT_EMPRESA);
        }

		$empresa = Empresa::where('token_db_maximo', $user->has_empresa)->first();

        // has_empresa solo dice cuál eligió: debe ser una empresa suya (o ser dios)
        $suya = $empresa && ((int) $user->rol_maximo === 1
            || \App\Models\Empresa\UsuarioPermisos::where('id_user', $user->id)->where('id_empresa', $empresa->id)->exists()
            || \App\Models\Empresa\UsuarioEmpresa::where('id_usuario', $user->id)->where('id_empresa', $empresa->id)->exists());
        if (!$suya) {
            \Log::warning('Acceso negado a una empresa ajena', ['usuario' => $user->id, 'email' => $user->email, 'base' => $user->has_empresa, 'ruta' => $request->path(), 'ip' => $request->ip()]);
            $user->forceFill(['has_empresa' => null])->save();
            return redirect(RouteServiceProvider::SELECT_EMPRESA);
        }

        // Cerrar la conexión max actual si existe
        if (DB::connection('max')->getDatabaseName() !== $empresa->token_db_maximo) {
            DB::purge('max'); // Cierra la conexión actual
        }

        // Cerrar la conexión sam actual si existe
        if (DB::connection('sam')->getDatabaseName() !== $empresa->token_db_portafolio) {
            DB::purge('sam'); // Cierra la conexión actual
        } 

		Config::set('database.connections.max.database', $empresa->token_db_maximo);
		Config::set('database.connections.sam.database', $empresa->token_db_portafolio);
        
        return $next($request);
    }
}

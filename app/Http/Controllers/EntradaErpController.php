<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Helpers\PaseErp;
use App\Models\User;
use App\Models\Empresa\Empresa;
use App\Models\Empresa\Permission;
use App\Models\Empresa\RolesGenerales;
use App\Models\Empresa\UsuarioEmpresa;
use App\Models\Empresa\UsuarioPermisos;

/**
 * Entrada directa desde Portafolio ERP (menú del avatar → Máximo PH).
 * GET muestra una página que lee el pase del fragmento (#) y lo envía por POST: así no queda en
 * registros del servidor ni en el Referer. POST valida el pase y entra como al iniciar sesión.
 *
 * Solo entra si la cuenta de Máximo con ese correo tiene acceso a la MISMA empresa que en el ERP
 * (empresas.token_db_portafolio), y si ser "dios" coincide en las dos apps.
 */
class EntradaErpController extends Controller
{
    public function mostrar()
    {
        return response()->view('auth.entrar-erp')->header('Referrer-Policy', 'no-referrer');
    }

    public function entrar(Request $request)
    {
        $datos = PaseErp::leer($request->input('pase'), 'maximo');
        if (is_string($datos)) return $this->negar($datos);

        $usuario = User::where('email', $datos['sub'])->first();
        if (!$usuario) return $this->negar('No tienes cuenta en Máximo PH con el correo ' . $datos['sub'] . '.');

        $esDios = (int) $usuario->rol_maximo === 1;
        if ($esDios !== (bool) ($datos['dios'] ?? false)) {
            Log::warning('Entrada desde el ERP: el rol dios no coincide', ['email' => $usuario->email]);
            return $this->negar('Tu cuenta no tiene el mismo tipo de acceso en las dos aplicaciones. Inicia sesión con tu contraseña.');
        }

        // Empresa de Máximo unida a la empresa del ERP (el pase trae el sha256 de su base)
        $candidatas = $esDios
            ? Empresa::whereNotNull('token_db_portafolio')->where('estado', '!=', 4)->get(['id', 'token_db_portafolio', 'token_db_maximo', 'razon_social', 'logo'])
            : Empresa::whereIn('id', UsuarioPermisos::where('id_user', $usuario->id)->pluck('id_empresa'))->get(['id', 'token_db_portafolio', 'token_db_maximo', 'razon_social', 'logo']);
        $empresa = $candidatas->first(fn ($e) => $e->token_db_portafolio && hash_equals((string) $datos['emp'], hash('sha256', $e->token_db_portafolio)));
        if (!$empresa) return $this->negar('Tu usuario no tiene acceso en Máximo PH a la empresa en la que estás en Portafolio ERP.');

        try {
            DB::connection('clientes')->beginTransaction();

            $permisos = UsuarioPermisos::where('id_user', $usuario->id)->where('id_empresa', $empresa->id)->with('rol')->first();
            if (!$permisos && $esDios) {
                // Igual que select-empresa: el dios entra con el rol DIOS
                $rolDios = RolesGenerales::where('nombre', 'DIOS')->first();
                UsuarioEmpresa::firstOrCreate(
                    ['id_usuario' => $usuario->id, 'id_empresa' => $empresa->id],
                    ['id_rol' => 1, 'id_nit' => '', 'estado' => 1]
                );
                $permisos = UsuarioPermisos::create([
                    'id_user' => $usuario->id, 'id_empresa' => $empresa->id, 'id_rol' => 1, 'ids_permission' => $rolDios->ids_permission,
                ])->load('rol');
            }
            if (!$permisos || !$permisos->rol) {
                DB::connection('clientes')->rollBack();
                return $this->negar('Tu usuario no tiene permisos en esta empresa de Máximo PH.');
            }

            $usuario->id_empresa = $empresa->id;
            $usuario->has_empresa = $empresa->token_db_maximo;
            $usuario->save();

            $usuario->syncPermissions(Permission::whereIn('id', explode(',', (string) $permisos->rol->ids_permission))->pluck('name')->all());

            DB::connection('clientes')->commit();
        } catch (\Throwable $e) {
            DB::connection('clientes')->rollBack();
            Log::error('Entrada desde el ERP: no se pudo entrar', ['email' => $usuario->email, 'error' => $e->getMessage()]);
            return $this->negar('No se pudo entrar a Máximo PH. Inténtalo de nuevo.', 500);
        }

        Auth::login($usuario);
        $request->session()->regenerate();
        $token = $usuario->createToken('web_token')->plainTextToken;

        Log::info('Entrada desde Portafolio ERP', ['usuario' => $usuario->id, 'empresa' => $empresa->id]);

        return response()->json([
            'success' => true,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'empresa' => ['razon_social' => $empresa->razon_social, 'logo' => $empresa->logo],
            'token_db_portafolio' => base64_encode($empresa->token_db_portafolio),
            'notificacion_code' => $empresa->token_db_maximo . '_' . $usuario->id,
            'notificacion_code_general' => $empresa->token_db_maximo,
            'fondo_sistema' => $usuario->fondo_sistema,
        ]);
    }

    private function negar(string $mensaje, int $estado = 403)
    {
        return response()->json(['success' => false, 'message' => $mensaje], $estado);
    }
}

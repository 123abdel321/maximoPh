<?php

namespace App\Http\Controllers\Empresa;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Empresa\Empresa;
use App\Models\Empresa\Permission;
use App\Models\Empresa\UsuarioEmpresa;
use App\Models\Empresa\UsuarioPermisos;
use App\Models\Portafolio\Nits;

/**
 * Perfil del usuario que inició sesión: panel lateral del menú del avatar (igual que en Portafolio ERP).
 * Su cuenta: datos, foto, contraseña y empresas. Los datos de copropietario y el fondo siguen en la
 * pantalla Perfil (PerfilController). El correo no se cambia aquí: es el usuario de entrada y une con el ERP.
 */
class MiPerfilController extends Controller
{
    private const BUCKET = 'https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/';

    public function show(Request $request)
    {
        return response()->json(['success' => true, 'data' => $this->datos($request->user())]);
    }

    public function update(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'firstname' => 'required|string|max:100',
            'lastname' => 'nullable|string|max:100',
            'telefono' => ['nullable', 'regex:/^\+?[0-9 ]{7,20}$/'],
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
        ], [
            'firstname.required' => 'Escribe tu nombre.',
            'telefono.regex' => 'El teléfono solo puede tener números (7 a 20).',
            'max' => 'Es demasiado largo (máximo :max caracteres).',
        ], [
            'firstname' => 'nombre', 'lastname' => 'apellido', 'address' => 'dirección', 'city' => 'ciudad',
        ]);

        if ($validar->fails()) {
            return response()->json(['success' => false, 'data' => [], 'message' => $validar->errors()], 422);
        }

        $usuario = $request->user();
        $limpio = fn ($campo) => ($v = trim((string) $request->get($campo))) === '' ? null : $v;
        $usuario->update([
            'firstname' => $limpio('firstname'),
            'lastname' => $limpio('lastname'),
            'telefono' => $limpio('telefono') ? preg_replace('/\s+/', '', $limpio('telefono')) : null,
            'address' => $limpio('address'),
            'city' => $limpio('city'),
            'updated_by' => $usuario->id,
        ]);

        return response()->json(['success' => true, 'data' => $this->datos($usuario->fresh()), 'message' => 'Tus datos quedaron guardados.']);
    }

    public function clave(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'actual' => 'required|string',
            'nueva' => 'required|string|min:8|max:100|confirmed|different:actual',
        ], [
            'actual.required' => 'Escribe tu contraseña actual.',
            'nueva.required' => 'Escribe la nueva contraseña.',
            'nueva.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'nueva.confirmed' => 'La confirmación no coincide con la nueva contraseña.',
            'nueva.different' => 'La nueva contraseña debe ser distinta de la actual.',
        ]);

        if ($validar->fails()) {
            return response()->json(['success' => false, 'data' => [], 'message' => $validar->errors()], 422);
        }

        $usuario = $request->user();
        if (!Hash::check($request->get('actual'), $usuario->password)) {
            return response()->json(['success' => false, 'data' => [], 'message' => ['actual' => ['La contraseña actual no es correcta.']]], 422);
        }

        $usuario->password = $request->get('nueva'); // el modelo la cifra
        $usuario->updated_by = $usuario->id;
        $usuario->save();

        // Cierra las demás sesiones (otros equipos); esta sigue. Por el token de la petición:
        // con sesión de cookie, currentAccessToken() no tiene id
        $actual = $request->bearerToken() ? Sanctum::$personalAccessTokenModel::findToken($request->bearerToken()) : null;
        if ($actual) $usuario->tokens()->where('id', '!=', $actual->id)->delete();

        return response()->json(['success' => true, 'data' => [], 'message' => 'Contraseña cambiada. Cerramos tus sesiones en otros equipos.']);
    }

    public function avatar(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'avatar' => 'required|file|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.required' => 'Elige una imagen.',
            'avatar.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'avatar.max' => 'La foto no puede pasar de 2 MB.',
        ]);

        if ($validar->fails()) {
            return response()->json(['success' => false, 'data' => [], 'message' => $validar->errors()], 422);
        }

        $usuario = $request->user();
        $anterior = $usuario->avatar;
        $ruta = Storage::disk('do_spaces')->put('maximo/empresas/' . $usuario->id_empresa . '/imagen/usuario', $request->file('avatar'), 'public');

        $usuario->update(['avatar' => $ruta, 'updated_by' => $usuario->id]);
        $this->fotoDelNit($usuario, $ruta);
        $this->borrarArchivo($anterior);

        return response()->json(['success' => true, 'data' => $this->datos($usuario->fresh()), 'message' => 'Foto actualizada.']);
    }

    public function quitarAvatar(Request $request)
    {
        $usuario = $request->user();
        $anterior = $usuario->avatar;
        $usuario->update(['avatar' => null, 'updated_by' => $usuario->id]);
        $this->fotoDelNit($usuario, null);
        $this->borrarArchivo($anterior);

        return response()->json(['success' => true, 'data' => $this->datos($usuario->fresh()), 'message' => 'Quitamos tu foto.']);
    }

    /** Como en Perfil: la foto del usuario es también la de su nit en la empresa. */
    private function fotoDelNit(User $usuario, ?string $ruta): void
    {
        try {
            $idNit = UsuarioEmpresa::where('id_empresa', $usuario->id_empresa)->where('id_usuario', $usuario->id)->value('id_nit');
            if ($idNit) Nits::where('id', $idNit)->update(['logo_nit' => $ruta]);
        } catch (\Throwable $e) {
            Log::warning('No se pudo copiar la foto al nit', ['usuario' => $usuario->id, 'error' => $e->getMessage()]);
        }
    }

    private function borrarArchivo(?string $ruta): void
    {
        if (!$ruta || preg_match('#^https?://#', $ruta)) return;
        try {
            Storage::disk('do_spaces')->delete($ruta);
        } catch (\Throwable $e) {
            Log::warning('No se pudo borrar el avatar anterior', ['ruta' => $ruta, 'error' => $e->getMessage()]);
        }
    }

    /** Ruta del bucket a URL; algunas ya vienen completas. */
    private static function url(?string $ruta): ?string
    {
        if (!$ruta || $ruta === 'null') return null;
        return preg_match('#^https?://#', $ruta) ? $ruta : self::BUCKET . ltrim($ruta, '/');
    }

    private static function nombreRol(?string $nombre): string
    {
        return $nombre ? mb_convert_case(mb_strtolower($nombre), MB_CASE_TITLE) : 'Sin rol';
    }

    private function datos(User $usuario): array
    {
        $idEmpresa = (int) $usuario->id_empresa;
        $empresa = $idEmpresa ? Empresa::find($idEmpresa) : null;

        $accesos = UsuarioPermisos::where('id_user', $usuario->id)->with('rol')->get()->keyBy('id_empresa');
        $empresas = Empresa::whereIn('id', $accesos->keys())->where('estado', '!=', 4)->orderBy('razon_social')->get(['id', 'razon_social', 'nombre', 'nit', 'dv']);

        $rolActual = optional($accesos[$idEmpresa] ?? null)->rol;
        $idsPermisos = collect(explode(',', (string) optional($rolActual)->ids_permission))->filter()->map(fn ($id) => (int) $id);
        $menus = $idsPermisos->isEmpty() ? 0 : Permission::whereIn('id', $idsPermisos)->where('name', 'like', '% read')->count();

        $tokens = DB::connection('clientes')->table('personal_access_tokens')
            ->where('tokenable_type', User::class)->where('tokenable_id', $usuario->id);

        $esDios = (int) $usuario->rol_maximo === 1;
        $nombre = trim(($usuario->firstname ?? '') . ' ' . ($usuario->lastname ?? '')) ?: $usuario->username;
        $partes = preg_split('/\s+/', trim(($usuario->firstname ?: $usuario->username) . ' ' . ($usuario->lastname ?? '')));

        return [
            'id' => $usuario->id,
            'nombre' => $nombre,
            'iniciales' => mb_strtoupper(mb_substr($partes[0] ?? '?', 0, 1) . mb_substr($partes[1] ?? '', 0, 1)),
            'firstname' => $usuario->firstname,
            'lastname' => $usuario->lastname,
            'username' => $usuario->username,
            'email' => $usuario->email,
            'email_verificado' => (bool) $usuario->email_verified_at,
            'telefono' => $usuario->telefono,
            'address' => $usuario->address,
            'city' => $usuario->city,
            'avatar' => self::url($usuario->avatar),
            'creado' => optional($usuario->created_at)->toDateTimeString(),
            'actualizado' => optional($usuario->updated_at)->toDateTimeString(),
            'es_dios' => $esDios,
            'rol' => $esDios ? 'Dios de Máximo' : self::nombreRol(optional($rolActual)->nombre),
            'empresa' => $empresa ? [
                'razon_social' => $empresa->razon_social ?: $empresa->nombre,
                'nit' => $empresa->nit ? $empresa->nit . ($empresa->dv !== null && $empresa->dv !== '' ? '-' . $empresa->dv : '') : null,
                'logo' => self::url($empresa->logo),
            ] : null,
            'cifras' => [
                'empresas' => $empresas->count(),
                'menus' => $menus,
                'sesiones' => (clone $tokens)->count(),
                'ultimo_acceso' => (clone $tokens)->max(DB::raw('COALESCE(last_used_at, created_at)')),
            ],
            'empresas' => $empresas->take(8)->map(fn ($e) => [
                'nombre' => $e->razon_social ?: $e->nombre,
                'nit' => $e->nit,
                'rol' => self::nombreRol(optional(optional($accesos[$e->id] ?? null)->rol)->nombre),
                'actual' => (int) $e->id === $idEmpresa,
            ])->values(),
        ];
    }
}

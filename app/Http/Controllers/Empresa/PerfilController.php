<?php

namespace App\Http\Controllers\Empresa;

use DB;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
//MODELS
use App\Models\User;
use App\Models\Sistema\Zonas;
use App\Models\Empresa\Empresa;
use App\Models\Portafolio\Nits;
use App\Models\Sistema\InmuebleNit;

use App\Models\Empresa\UsuarioEmpresa;

class PerfilController extends Controller
{
    protected $messages = null;

    public function __construct()
	{
		$this->messages = [
            'required' => 'El campo :attribute es requerido.',
            'exists' => 'El :attribute es inválido.',
            'numeric' => 'El campo :attribute debe ser un valor numérico.',
            'string' => 'El campo :attribute debe ser texto',
            'array' => 'El campo :attribute debe ser un arreglo.',
            'date' => 'El campo :attribute debe ser una fecha válida.',
        ];
	}

    public function index (Request $request)
    {
        $usuarioEmpresa = UsuarioEmpresa::with('nit', 'rol')
            ->where('id_empresa', $request->user()['id_empresa'])
            ->where('id_usuario', $request->user()['id'])
            ->first();
        
        $data = [
            'usuario_nit' => optional($usuarioEmpresa)->nit,
            'nombre_rol' => optional(optional($usuarioEmpresa)->rol)->nombre ?: 'Usuario'
        ];

        return view('pages.configuracion.perfil.perfil-view', $data);
    }

    public function update (Request $request)
    {
        $usuarioEmpresa = UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
            ->where('id_usuario', $request->user()['id'])
            ->first();

        $nitActual = $usuarioEmpresa && $usuarioEmpresa->id_nit ? Nits::find($usuarioEmpresa->id_nit) : null;
        if (!$nitActual) {
            return response()->json([
                'success'=>	false,
                'data' => [],
                'message'=> 'Tu usuario no está vinculado a un copropietario en esta empresa.'
            ], 422);
        }

        // La contraseña se cambia desde "Mi perfil", que pide la actual.
        $validar = Validator::make($request->all(), [
            'id_tipo_documento' => 'required|integer',
            'numero_documento' => 'required|string|max:30',
            'primer_nombre' => 'nullable|string|max:60',
            'otros_nombres' => 'nullable|string|max:60',
            'primer_apellido' => 'nullable|string|max:60',
            'segundo_apellido' => 'nullable|string|max:60',
            'razon_social' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:120',
            'email_1' => 'nullable|email|max:120',
            'email_2' => 'nullable|email|max:120',
            'telefono_1' => 'nullable|string|max:30',
            'notificaciones_mail' => 'nullable|in:0,1',
            'notificaciones_fisica' => 'nullable|in:0,1',
        ], [
            'id_tipo_documento.required' => 'Elige el tipo de documento.',
            'numero_documento.required' => 'Escribe el número de documento.',
            'email' => 'El correo :attribute no es válido.',
            'max' => 'El campo :attribute es demasiado largo.',
        ], [
            'email' => 'principal',
            'email_1' => 'de notificación 1',
            'email_2' => 'de notificación 2',
        ]);

        if ($validar->fails()) {
            return response()->json([
                'success'=>	false,
                'data' => [],
                'message'=> $validar->errors()
            ], 422);
        }

        if ((string) $nitActual->numero_documento !== (string) $request->get('numero_documento')) {
            $enUso = Nits::where('numero_documento', $request->get('numero_documento'))
                ->where('id', '!=', $nitActual->id)
                ->exists();
            if ($enUso) {
                return response()->json([
                    'success'=>	false,
                    'data' => [],
                    'message'=> 'Ese número de documento ya lo tiene otra persona registrada.'
                ], 422);
            }
        }

        $nitActual->update([
            'id_tipo_documento' => $request->get('id_tipo_documento'),
            'numero_documento' => $request->get('numero_documento'),
            'primer_apellido' => $request->get('primer_apellido'),
            'segundo_apellido' => $request->get('segundo_apellido'),
            'primer_nombre' => $request->get('primer_nombre'),
            'otros_nombres' => $request->get('otros_nombres'),
            'razon_social' => $request->get('razon_social'),
            'email' => $request->get('email'),
            'email_1' => $request->get('email_1'),
            'email_2' => $request->get('email_2'),
            'telefono_1' => $request->get('telefono_1'),
        ]);

        InmuebleNit::where('id_nit', $nitActual->id)
            ->update([
                'enviar_notificaciones_mail' => $request->get('notificaciones_mail') ? 1 : 0,
                'enviar_notificaciones_fisica' => $request->get('notificaciones_fisica') ? 1 : 0,
            ]);

        return response()->json([
            'success'=>	true,
            'data' => ['nombre_completo' => $nitActual->fresh()->nombre_completo],
            'message'=> 'Perfil actualizado con exito!'
        ]);
    }

    public function fondo (Request $request)
    {
        $validar = Validator::make($request->all(), [
            'newFondoSistema' => 'required|file|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'newFondoSistema.required' => 'Elige una imagen.',
            'newFondoSistema.mimes' => 'El fondo debe ser JPG, PNG o WEBP.',
            'newFondoSistema.max' => 'El fondo no puede pasar de 4 MB.',
        ]);

        if ($validar->fails()) {
            return response()->json(['success' => false, 'url' => null, 'message' => $validar->errors()->first()], 422);
        }

        $url = null;
        $file = $request->file('newFondoSistema');
        if ($file) {
            $usuario = User::find(request()->user()->id);

            $nameFile = 'maximo/empresas/'.request()->user()->id_empresa.'/imagen/usuario';
            $url = Storage::disk('do_spaces')->put($nameFile, $file, 'public');

            if ($usuario->fondo_sistema) {
                Storage::disk('do_spaces')->delete($usuario->fondo_sistema);
            }

            $usuario->fondo_sistema = $url;
            $usuario->save();
        }

        return response()->json([
            'success'=>	true,
            'url' => $url,
            'message'=> 'Fondo usuario actualizado con exito!'
        ]);
    }

    public function avatar (Request $request)
    {
        $url = null;
        $file = $request->file('imagen_perfil');
        if ($file) {
            $usuario = User::find(request()->user()->id);

            $nameFile = 'maximo/empresas/'.request()->user()->id_empresa.'/imagen/usuario';
            $url = Storage::disk('do_spaces')->put($nameFile, $file, 'public');

            if ($usuario->avatar) {
                Storage::disk('do_spaces')->delete($usuario->avatar);
            }

            $usuario->avatar = $url;
            $usuario->save();

            $usuarioEmpresa = UsuarioEmpresa::with('nit.tipo_documento', 'nit.ciudad')
                ->where('id_empresa', $request->user()['id_empresa'])
                ->where('id_usuario', $request->user()['id'])
                ->first();

            if ($usuarioEmpresa->id_nit) {
                Nits::where('id', $usuarioEmpresa->id_nit)
                    ->update([
                        'logo_nit' => $url
                    ]);
            }
        }

        return response()->json([
            'success'=>	true,
            'url' => $url,
            'message'=> 'Avatar usuario actualizado con exito!'
        ]);
    }

    public function nit (Request $request)
    {
        $usuarioEmpresa = UsuarioEmpresa::with('nit.tipo_documento', 'nit.ciudad')
            ->where('id_empresa', $request->user()['id_empresa'])
            ->where('id_usuario', $request->user()['id'])
            ->first();

        $notificaciones = null;
        $inmuebles = [];
        if ($usuarioEmpresa && $usuarioEmpresa->nit) {
            $tipos = [0 => 'Propietario', 1 => 'Inquilino', 2 => 'Inmobiliaria', 3 => 'Propietario residente'];
            $inmuebles = InmuebleNit::with('inmueble.zona')
                ->where('id_nit', $usuarioEmpresa->nit->id)
                ->get()
                ->filter(fn ($fila) => $fila->inmueble)
                ->map(fn ($fila) => [
                    'nombre' => $fila->inmueble->nombre,
                    'zona' => optional($fila->inmueble->zona)->nombre,
                    'area' => $fila->inmueble->area,
                    'coeficiente' => $fila->inmueble->coeficiente,
                    'porcentaje' => $fila->porcentaje_administracion,
                    'valor' => $fila->valor_total,
                    'tipo' => $tipos[(int) $fila->tipo] ?? 'Sin tipo',
                ])
                ->values();

            $notificaciones = DB::connection('max')->select("SELECT
                    enviar_notificaciones_mail,
                    enviar_notificaciones_fisica
                FROM
                    inmueble_nits
                    
                WHERE id_nit = ?
                
                GROUP BY id_nit
            ", [$usuarioEmpresa->nit->id]);
    
            $notificaciones = collect($notificaciones);
            $notificaciones = count($notificaciones) ? $notificaciones[0] :  null;
        }

        return response()->json([
            'success'=>	true,
            'data' => optional($usuarioEmpresa)->nit,
            'inmuebles' => $inmuebles,
            'fondo_sistema' => $request->user()->fondo_sistema,
            'notificaciones_mail' => $notificaciones ? $notificaciones->enviar_notificaciones_mail : false,
            'notificaciones_fisica' => $notificaciones ? $notificaciones->enviar_notificaciones_fisica : false,
            'message'=> 'Datos nit consultados con exito!'
        ]);
    }
}
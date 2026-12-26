<?php

namespace App\Http\Controllers\Empresa;

use DB;
use Exception;
use Smalot\PdfParser\Parser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcessProvisionedDatabase;
use Illuminate\Support\Facades\Validator;
use App\Helpers\PortafolioERP\InstaladorEmpresa;
//MODELS
use App\Models\User;
use App\Models\Empresa\Empresa;
use App\Models\Sistema\Entorno;
use App\Models\Empresa\RolesGenerales;
use App\Models\Empresa\UsuarioEmpresa;
use App\Models\Empresa\UsuarioPermisos;


class InstaladorController extends Controller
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

    public function index ()
    {
        return view('pages.administrativo.instalador.instalador-view');
    }

    public function generate (Request $request)
    {
        try {
            $usuario = $request->user();
            $draw = $request->get('draw');
            $start = max((int) $request->get('start', 0), 0);
            $rowperpage = min(max((int) $request->get('length', 20), 1), 100);
            $buscar = trim((string) ($request->input('search.value') ?? $request->get('buscar', '')));
            $estado = $request->get('estado');

            // Solo las columnas que usa la pantalla: los tokens de las bases no salen al navegador
            $base = Empresa::query()
                ->select([
                    'id', 'estado', 'razon_social', 'nombre', 'nit', 'dv', 'correo', 'telefono', 'direccion',
                    'logo', 'numero_unidades', 'valor_suscripcion_mensual', 'id_usuario_owner', 'created_at',
                ])
                ->when($usuario->rol_maximo != 1, function ($query) use ($usuario) {
                    $query->whereIn('id', UsuarioEmpresa::where('id_usuario', $usuario->id)->pluck('id_empresa'));
                });

            // Cifras y conteos por estado: con la búsqueda, antes del filtro de estado
            $conBusqueda = (clone $base)->when($buscar !== '', function ($query) use ($buscar) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $buscar) . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('razon_social', 'like', $like)
                        ->orWhere('nombre', 'like', $like)
                        ->orWhere('nit', 'like', $like)
                        ->orWhere('correo', 'like', $like)
                        ->orWhereHas('usuario', function ($u) use ($like) {
                            $u->where('email', 'like', $like)->orWhere('firstname', 'like', $like);
                        });
                });
            });

            $porEstado = (clone $conBusqueda)->reorder()
                ->select(DB::raw('estado, COUNT(*) AS total, SUM(numero_unidades) AS unidades, SUM(valor_suscripcion_mensual) AS mensualidad'))
                ->groupBy('estado')
                ->get()
                ->keyBy('estado');

            $resumen = [
                'total' => (int) $porEstado->sum('total'),
                'unidades' => (float) $porEstado->sum('unidades'),
                'mensualidad' => (float) $porEstado->sum('mensualidad'),
                'estados' => $porEstado->map(fn ($fila) => (int) $fila->total),
            ];

            $filtradas = (clone $conBusqueda)
                ->when($estado !== null && $estado !== '', fn ($query) => $query->where('estado', (int) $estado));

            $totalFiltradas = (clone $filtradas)->count();

            // La empresa en la que está el usuario va primero
            $empresas = $filtradas->with('usuario:id,firstname,lastname,email')
                ->orderByRaw('id = ? DESC', [(int) $usuario->id_empresa])
                ->orderBy('razon_social')
                ->skip($start)
                ->take($rowperpage)
                ->get()
                ->each(fn ($empresa) => $empresa->actual = $empresa->id == $usuario->id_empresa);

            return response()->json([
                'success'=>	true,
                'draw' => $draw,
                'iTotalRecords' => $resumen['total'],
                'iTotalDisplayRecords' => $totalFiltradas,
                'data' => $empresas,
                'resumen' => $resumen,
                'perPage' => $rowperpage,
                'message'=> 'Empresas generadas con exito!'
            ]);

        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function rut (Request $request)
    {
        $rules = [
            'file_rut_empresa' => 'required|mimes:pdf|max:1024'
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);

		if ($validator->fails()){
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$validator->errors()
            ], 422);
        }

        try {

            $parser = new Parser;
            $pdf = $parser->parseFile($request->file('file_rut_empresa'));
            $pages = $pdf->getPages();

            $data = [
                'dv' => null,
                'nit' => null,
                'email' => null,
                'telefono' => null,
                'direccion' => null,
                'razon_social' => null,
                'nombre_completo' => null,
            ];

            foreach ($pages as $page) {
                
                $text = nl2br($page->getText());
                $text = str_replace(["\n","\t"], " ", $text);
                $dataPage = explode('<br />', $text);
                $nitCompleto = $this->getNitCompleto($dataPage);
                $data['dv'] = substr($nitCompleto, -1);
                $data['nit'] = substr($nitCompleto, 0, -1);
                $data['email'] = $this->getEmail($dataPage);
                $data['telefono'] = $this->getTelefono($dataPage);
                $data['direccion'] = $this->getDireccion($dataPage);
                $data['razon_social'] = $this->getRazonSocial($dataPage);
                $data['nombre_completo'] = $this->getNombreCompleto($dataPage);

                return response()->json([
                    "success" => true,
                    "data" => $data,
                ]);
            }


        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function instalacionEmpresa (Request $request)
    {
        $rules = [
            'imagen_empresa_nueva' => 'nullable|max:1024',
            'razon_social_empresa_nueva' => 'required',
            'nombre_completo_empresa_nueva' => 'required',
            'nit_empresa_nueva' => 'required',
            'email_empresa_nueva' => 'required',
            'numero_unidades' => 'required',
            'valor_unidades' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);

		if ($validator->fails()){
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$validator->errors()
            ], 422);
        }

        try {

            DB::connection('max')->beginTransaction();
            DB::connection('clientes')->beginTransaction();

            $existEmpresa = Empresa::where('nit',$request->get('nit_empresa_nueva'))->first();

            if ($existEmpresa) {
                if ($existEmpresa->estado == 5) {
                    return response()->json([
                        "success"=>false,
                        "errors"=>["La empresa ".$existEmpresa->nombre." con nit ".$existEmpresa->nit." tiene un proceso de pago pendiente. Por favor intenta más tarde"]
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                } else {
                    return response()->json([
                        "success"=>false,
                        "errors"=>["La empresa ".$existEmpresa->nombre." con nit ".$existEmpresa->nit." ya está registrada."]
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
            $existeUsuer = User::where('email', $request->email_empresa_nueva)->first();
            if ($existeUsuer) {
                return response()->json([
                    "success"=>false,
                    "errors"=>["La correo ".$existEmpresa->email_empresa_nueva." ya existe!"]
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            info('Creando empresa: '. $request->razon_social_empresa_nueva. '...');

            $usuarioOwner = User::create([
                'firstname' => $request->nombre_completo_empresa_nueva,
                'username' => $request->email_empresa_nueva,
                'email' => $request->email_empresa_nueva,
                // Nunca el NIT (es público): clave al azar; el dueño pone la suya con «¿Olvidaste tu contraseña?»
                'password' => \Illuminate\Support\Str::random(40),
				'address' => $request->direccion_empresa_nueva,
            ]);

            $numeroUnidades = 0;
            if ($request->get('numero_unidades_edit')) {
                $numeroUnidades = floatval(str_replace(".00", "", $request->get('numero_unidades_edit')));
                $numeroUnidades = floatval(str_replace(",", "", $request->get('numero_unidades_edit')));
            }

            $valorUnidades = 0;
            if ($request->get('valor_unidades_edit')) {
                $valorUnidades = floatval(str_replace(".00", "", $request->get('valor_unidades_edit')));
                $valorUnidades = floatval(str_replace(",", "", $request->get('valor_unidades_edit')));
            }

            $valorSuscriocionMensual = 0;
            if ($valorUnidades && $numeroUnidades) {
                $valorSuscriocionMensual = $numeroUnidades * $valorUnidades;
            }

            $empresa = Empresa::create([
				'servidor' => 'max',
				'nombre' => $request->razon_social_empresa_nueva,
				'tipo_contribuyente' => 1,
				'razon_social' => $request->razon_social_empresa_nueva,
				'nit' => $request->nit_empresa_nueva,
				'direccion' => $request->direccion_empresa_nueva,
				'correo' => $request->email_empresa_nueva,
				'dv' => '',
				'telefono' => $request->telefono_empresa_nueva,
                'id_usuario_owner' => $usuarioOwner->id,
                'valor_suscripcion_mensual' => $valorSuscriocionMensual,
				'estado' => 0
			]);

            $response = (new InstaladorEmpresa($empresa, $usuarioOwner))->send();

            if ($response['status'] > 299) {
                DB::connection('max')->rollback();
                DB::connection('clientes')->rollback();
                info('Error al crear empresa: '. $response['response']->message);
                return response()->json([
                    "success"=>false,
                    'data' => [],
                    "message"=> $response['response']->message
                ], 422);
            }

            $nameDb = $this->generateUniqueNameDb($empresa);
            $empresa->token_db_maximo = 'maximo_'.$nameDb;
            $empresa->token_db_portafolio = 'portafolio_'.$nameDb;
            $empresa->token_api_portafolio = $response['response']->api_key_token;
            $empresa->estado = 1;
            $empresa->hash = Hash::make($empresa->id);

            $file = $request->file('imagen_empresa_edit');
            $avatar = $request->file('new_avatar_empresa');
            if ($file) {
                $empresa->logo = Storage::disk('do_spaces')->put('logos_empresas', $file, 'public');
            } else if ($avatar) {
                $empresa->logo = Storage::disk('do_spaces')->put('logos_empresas', $avatar, 'public');
            }
            
			$empresa->save();

            $this->associateUserToCompany($usuarioOwner, $empresa);

            ProcessProvisionedDatabase::dispatch($empresa);
            info('Empresa'. $request->razon_social.' creada con exito!');

            DB::connection('max')->commit();
            DB::connection('clientes')->commit();

            return response()->json([
                "success" => true,
                'data' => '',
                "message" => 'La instalación se está procesando, verifique en 1 minuto.'
            ], 200);
            
        } catch (Exception $e) {
            DB::connection('max')->rollback();
            DB::connection('clientes')->rollback();
            info('Error al crear empresa: '. $e->getMessage());
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=> $e->getMessage()
            ], 422);
        }
    }

    public function actualizarDatos (Request $request)
    {
        $rules = [
            'imagen_empresa_edit' => 'nullable|max:1024',
            'razon_social_empresa_edit' => 'required',
            'nombre_completo_empresa_edit' => 'required',
            'nit_empresa_edit' => 'required',
            'numero_unidades_edit' => 'required',
            'valor_unidades_edit' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);

		if ($validator->fails()){
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$validator->errors()
            ], 422);
        }

        try {
            DB::connection('clientes')->beginTransaction();
            DB::connection('max')->beginTransaction();

            $numeroUnidades = str_replace(".00", "", $request->get('numero_unidades_edit'));
            $numeroUnidades = str_replace(",", "", $request->get('numero_unidades_edit'));
            $valorUnidades = str_replace(".00", "", $request->get('valor_unidades_edit'));
            $valorUnidades = str_replace(",", "", $request->get('valor_unidades_edit'));

            $empresa = Empresa::where('id', $request->id_empresa_up)
                ->update([
                    'numero_unidades' => $numeroUnidades,
                    'nombre' => $request->nombre_completo_empresa_edit,
                    'razon_social' => $request->razon_social_empresa_edit,
                    'nit' => $request->nit_empresa_edit,
                    'direccion' => $request->direccion_empresa_edit,
                    'correo' => $request->correo_empresa_edit,
                    'telefono' => $request->telefono_empresa_edit,
                    'valor_suscripcion_mensual' => $numeroUnidades * $valorUnidades,
                ]);

            $file = $request->file('imagen_empresa_edit');
            if ($file) {
                $url = Storage::disk('do_spaces')->put('logos_empresas', $file, 'public');
                $empresa = Empresa::where('id', $request->id_empresa_up)
                    ->update([
                        'logo' => $url
                    ]);
            }

            Entorno::where('nombre', 'numero_total_unidades')
                ->update([
                    'valor' => $numeroUnidades
                ]);

            DB::connection('clientes')->commit();
            DB::connection('max')->commit();

            return response()->json([
                "success" => true,
                'data' => '',
                "message" => 'Empresa actualizada con exito.'
            ], 200);
            
        } catch (Exception $e) {
            DB::connection('clientes')->rollback();
            DB::connection('max')->rollback();
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function comboEmpresas(Request $request)
    {
        // Solo id y nombre (nunca las bases ni tokens). Un dios ve todas; los demás, las que administran.
        $empresas = Empresa::select(
            'id', 'nit', 'razon_social', 'nombre',
            \DB::raw("CONCAT(nit, ' - ', razon_social) as text")
        )->when((int) $request->user()->rol_maximo !== 1, fn ($q) => $q->whereIn('id', \App\Models\Empresa\UsuarioEmpresa::where('id_usuario', $request->user()->id)
            ->whereIn('id_rol', [1, 2])
            ->pluck('id_empresa')));

        $buscar = trim((string) ($request->get('search') ?: $request->get('q')));
        if ($buscar !== '') {
            $like = '%' . $buscar . '%';
            $empresas->where(fn ($w) => $w->where('razon_social', 'LIKE', $like)
                ->orWhere('nombre', 'LIKE', $like)
                ->orWhere('nit', 'LIKE', $like));
        }

        return $empresas->paginate(40);
    }

    private function getNitCompleto($dataPage)
    {
        if (array_key_exists(85, $dataPage)) {
            return str_replace(" ","",$dataPage[85]);
        }
        if (array_key_exists(86, $dataPage)) {
            return str_replace(" ","",$dataPage[86]);
        }
        return null;
    }

    private function getDireccion($dataPage)
    {
        if (array_key_exists(94, $dataPage)) {
            return str_replace("  ","",substr($dataPage[94], 1));
        }
        return null;
    }

    private function getEmail($dataPage)
    {
        if (array_key_exists(95, $dataPage)) {
            return str_replace(" ","",$dataPage[95]);
        }
        return null;
    }

    private function getTelefono($dataPage)
    {
        if (array_key_exists(96, $dataPage)) {
            return str_replace(" ","",$dataPage[96]);
        }
        return null;
    }

    private function getRazonSocial($dataPage)
    {
        if (array_key_exists(92, $dataPage)) {
            return str_replace("  ","",substr($dataPage[92], 1));
        }
        return null;
    }

    private function getNombreCompleto($dataPage)
    {
        if (array_key_exists(90, $dataPage)) {
            return str_replace("  ","",substr($dataPage[90], 1));
        }
        return null;
    }

    private function generateUniqueNameDb($empresa)
	{
		$razonSocial = str_replace(" ", "_", strtolower($empresa->razon_social));
		return $razonSocial.'_'.$empresa->nit;
	}

    private function associateUserToCompany($user, $empresa)
	{
        User::where('id', $user->id)->update([
            'id_empresa' => $empresa->id,
            'has_empresa' => $empresa->token_db_maximo,
        ]);

		$usuarioEmpresa = UsuarioEmpresa::where('id_usuario', $user->id)
			->where('id_empresa', $empresa->id)
			->first();

        $usuarioPermisos = UsuarioPermisos::where('id_user', $user->id)
            ->where('id_empresa', $empresa->id)
            ->first();

		if(!$usuarioEmpresa){
			UsuarioEmpresa::create([
				'id_usuario' => $user->id,
				'id_empresa' => $empresa->id,
				'id_rol' => 2, // default: 2
				'estado' => 1, // default: 1 activo
			]);
		}

        if (!$usuarioPermisos) {
            $rolesGenerales = RolesGenerales::where('nombre', 'ADMINISTRADOR')->first();
            UsuarioPermisos::create([
                'id_user' => $user->id,
				'id_empresa' => $empresa->id,
				'id_rol' => 2, // default: 2
                'ids_permission' => $rolesGenerales->ids_permission
            ]);
        }
		return;
	}

}
<?php

namespace App\Http\Controllers\Empresa;

use DB;
use Config;
use Exception;
use App\Mail\GeneralEmail;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Http\Controllers\Traits\BegReCaptchaValidateTrait AS validateReCaptcha;
//MODELS
use App\Models\User;
use App\Models\Portafolio\Nits;
use App\Models\Empresa\EnvioEmail;
use App\Models\Empresa\UsuarioPermisos;
use App\Models\Sistema\TerminosCondiciones;
use App\Models\Sistema\TerminosCondicionesUser;

use Spatie\Permission\Models\Permission;

class ApiController extends Controller
{
    use validateReCaptcha;
    use AuthenticatesUsers;
    protected $maxAttempts = 3; // Amount of bad attempts user can make
	protected $decayMinutes = 1; // Time for which user is going to be blocked in seconds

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

    public function login(Request $request)
    {
        // Con GET la clave viaja en la URL y queda en los logs de nginx y Cloudflare: se anota para saber quién lo usa
        if ($request->isMethod('get')) {
            logger()->warning('api/login por GET (la clave queda en la URL)', ['ip' => $request->ip(), 'agente' => mb_substr((string) $request->userAgent(), 0, 120)]);
        }

        $credenciales1 = ['email' => $request->email, 'password' => $request->password];
        $credenciales2 = ['username' => $request->email, 'password' => $request->password];

        if (Auth::attempt($credenciales1) || Auth::attempt($credenciales2)) {

            $user = Auth::user();

            $token = $user->createToken("api_token")->plainTextToken;
            $user->remember_token = null; // ahí quedaba el token a la vista
            $user->save();

            return response()->json([
                'success'=>	true,
                'access_token' => $token,
                'empresa' => '',
                'token_type' => 'Bearer',
                'message'=> 'Usuario logeado con exito!'
            ], 200);
        }

        return response()->json([
    		'success'=>	false,
    		'data' => '',
    		'message'=> 'Credenciales incorrectas.'
    	], 422);
    }

    public function validateEmail(Request $request)
    {
        if ($this->hasTooManyLoginAttempts($request)) {
			$this->fireLockoutEvent($request);
            return response()->json([
                'success' => false,
                'message' => 'Numero maximo de intentos permitidos, vuelva a intentarlo en 1 minuto'
            ], 401);
		}

        // $captcha_token = $request->get("g-recaptcha-response");

        // if($captcha_token){
		// 	$captcha_response = $this->validateReCaptcha($captcha_token);
		// 	if ($captcha_response->success == false || $captcha_response->score < 0.5||$captcha_response->action != 'validateEmail') {
		// 		return response()->json([
		// 			'success' => false,
		// 			'message' => 'Falló la validación de reCAPTCHA'
		// 		], 401);
		// 	}
		// }else{
		// 	return response()->json([
        //         'success' => false,
		// 		'message' => 'Falló la validación de reCAPTCHA'
		// 	], 401);
		// }

        $rules = [
            'email' => 'required|email'
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);

        if ($validator->fails()){
            $this->incrementLoginAttempts($request);
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$validator->errors()
            ], 422);
        }

        try {

            $usuario = User::where('email', $request->get('email'))
                ->first();

            if (!$usuario) {
                $this->incrementLoginAttempts($request);
                return response()->json([
                    "success"=>false,
                    'data' => '',
                    "message"=>'El email no fue encontrado en nuestra base de datos!'
                ], 422);
            }

            if ($usuario->code_general) {
                $start = new Carbon($usuario->limit_general);
                $end = Carbon::now();
                $diff = (int)$start->diff($end)->format('%H%I%S');
                if ($diff <= 59) {
                    $this->incrementLoginAttempts($request);
                    return response()->json([
                        "success"=>false,
                        'data' => '',
                        "message"=>'El tiempo esperado es menor a 60 segundos!'
                    ], 422);
                }
            }

            $usuario->code_general = $this->generateRandomString(5);
            $limit_general = Carbon::now()->format('Y-m-d H:i:s');
            $limit_general = Carbon::parse($limit_general);
            $limit_general = $limit_general->addHours(1);
            $usuario->limit_general = $limit_general;
            $usuario->save();
            RateLimiter::clear('codigo:'.$usuario->id);

            $nombreUsuario = $usuario->firstname;
            $nombreUsuario.= $usuario->lastname ? ' '.$usuario->lastname : '';

            $envioEmail = EnvioEmail::create([
                'id_empresa' => $usuario->id_empresa,
                'id_nit' => null,
                'email' => $usuario->email,
                'contexto' => 'emails.recover',
                'status' => 'en_cola'
            ]);

            $response = Mail::to($usuario->email)
                ->send(new GeneralEmail('MAXIMOPH', 'emails.recover', [
                    'nombre' => $nombreUsuario,
                    'code_general' => $usuario->code_general
                ]));

            $sgMessageId = $response->getSymfonySentMessage()->getMessageId();

            $envioEmail->sg_message_id = $sgMessageId;
            $envioEmail->save();

            return response()->json([
                "success"=>true,
                "data" => '',
                "message" => '',
            ], 200);

        } catch (Exception $e) {
            $this->incrementLoginAttempts($request);
            return response()->json([
                "success"=>false,
                'data' => $e->getLine(),
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    /** El código que llegó al correo. Tras 5 fallos deja de servir hasta pedir otro o esperar una hora. */
    private function codigoCorrecto(User $usuario, $codigo, bool $revisarVencimiento = false): bool
    {
        $intentos = 'codigo:'.$usuario->id;

        if (RateLimiter::tooManyAttempts($intentos, 5)) {
            return false;
        }

        $correcto = is_scalar($codigo)
            && $usuario->code_general
            && hash_equals((string) $usuario->code_general, strtoupper(trim((string) $codigo)))
            && (!$revisarVencimiento || (new Carbon($usuario->limit_general))->gte(Carbon::now()));

        if (!$correcto) {
            RateLimiter::hit($intentos, 3600);
        }

        return $correcto;
    }

    public function confirmPass(Request $request)
    {
        $rules = [
            'codigo' => 'required',
            'password' => 'required',
            'id_usuario' => 'required|exists:App\Models\User,id',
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

            $user = User::find($request->get('id_usuario'));

            if (!$this->codigoCorrecto($user, $request->get('codigo'))) {
                return response()->json([
                    "success"=>false,
                    'data' => '',
                    "message"=>'El código no es válido!'
                ], 422);
            }

            $user->update([
                'email_verified_at' => Carbon::now(),
                'password' => $request->get('password'),
                'code_general' => ''
            ]);
            
            return response()->json([
                'success'=>	true,
                'data' => '',
                'message'=> ''
            ], 200);
            
        } catch (Exception $e) {
            DB::connection('max')->rollback();
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function validateCode(Request $request)
    {
        $rules = [
            'email' => 'required|email',
            'code_general' => 'required'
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

            $usuario = User::where('email', $request->get('email'))
                ->first();

            if (!$usuario) {
                return response()->json([
                    "success"=>false,
                    'data' => '',
                    "message"=>'El email no fue encontrado en nuestra base de datos!'
                ], 422);
            }

            if (!$usuario->code_general) {
                return response()->json([
                    "success"=>false,
                    'data' => '',
                    "message"=>'El usuario no tiene codigo asignado, volver a enviar el email!'
                ], 422);
            }

            if ($this->codigoCorrecto($usuario, $request->get('code_general'), true)) {
                return response()->json([
                    "success"=>true,
                    'data' => [],
                ], 200);
            }

            return response()->json([
                "success"=>false,
                'data' => '',
                "message"=>'Error al validar código de seguridad!'
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => $e->getLine(),
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function changePassword(Request $request)
    {
        $rules = [
            'email' => 'required|email',
            'code_general' => 'required',
            'new_password' => 'required'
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

            $usuario = User::where('email', $request->get('email'))
                ->first();

            if (!$usuario) {
                return response()->json([
                    "success"=>false,
                    'data' => '',
                    "message"=>'El email no fue encontrado en nuestra base de datos!'
                ], 422);
            }

            if (!$usuario->code_general) {
                return response()->json([
                    "success"=>false,
                    'data' => '',
                    "message"=>'El usuario no tiene codigo asignado, volver a enviar el email!'
                ], 422);
            }

            if ($this->codigoCorrecto($usuario, $request->get('code_general'), true)) {
                $usuario->update([
                    'password' => $request->get('new_password'),
                    'code_general' => ''
                ]);

                return response()->json([
                    "success" => 200,
                    'data' => '',
                    "message" => 'Contraseña actualizada con exito'
                ], 200);
            }

            return response()->json([
                "success"=>false,
                'data' => '',
                "message"=>'El código de seguridad no es válido o ya venció!'
            ], 422);

        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => $e->getLine(),
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function terminosCondiciones(Request $request)
    {
        try {
            DB::connection('max')->beginTransaction();

            $terminosCondiciones = TerminosCondiciones::orderBy('id', 'DESC')->first();
            
            TerminosCondicionesUser::create([
                'user_id' => request()->user()->id,
                'terminos_condiciones_id' => $terminosCondiciones->id
            ]);

            DB::connection('max')->commit();

            return response()->json([
                "success" => 200,
                'data' => '',
                "message" => 'Terminos y condiciones aceptados con exito'
            ], 200);
        } catch (Exception $e) {
            Log::error('Fallo actualizando terminos y condiciones');
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function getUsuario (Request $request)
    {
        $usuario = User::select('id', 'username', 'email')->where('id', $request->get('id'))->first();

        return response()->json([
            "success"=>true,
            "data"=>$usuario
        ], 200);
    }

    private function generateRandomString($length = 20) {
		$characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$charactersLength = strlen($characters);
		$randomString = '';
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[random_int(0, $charactersLength - 1)];
		}
		return $randomString;
	}
}

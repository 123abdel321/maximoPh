<?php

namespace App\Http\Controllers\Empresa;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\Controller;
//HELPERS
use App\Helpers\PortafolioERP\EnlaceEnvios;
use App\Helpers\PortafolioERP\AvisoSuscripcion;
//MODELS
use App\Models\User;
use App\Models\Sistema\Entorno;
use App\Models\Empresa\Empresa;
use App\Models\Empresa\UsuarioEmpresa;

class SuscripcionErpController extends Controller
{
    /** 1 DIOS y 2 ADMINISTRADOR: los propietarios y residentes no ven la deuda de la copropiedad con Portafolio. */
    public const ROLES = [1, 2];

    /**
     * Lo que debe la empresa de Portafolio ERP enlazada a la que está seleccionada.
     * El valor y el enlace los calcula Portafolio ERP: aquí no se cobra nada.
     */
    public function show(Request $request)
    {
        $empresa = self::empresaQuePaga($request->user());

        if (!$empresa) {
            return response()->json(['success' => false, 'data' => null, 'message' => 'No puedes ver la suscripción de esta empresa.'], 403);
        }

        return response()->json(['success' => true, 'data' => $this->aviso($empresa, $request->boolean('refrescar'))]);
    }

    /** GET /envios/comprar: abre la página de Portafolio ERP donde se compran correos y WhatsApp. */
    public function comprarEnvios(Request $request)
    {
        $empresa = self::empresaQuePaga($request->user());
        abort_unless($empresa, 403, 'No puedes comprar envíos para esta empresa.');
        abort_unless($empresa->token_db_portafolio && $empresa->token_api_portafolio, 403, 'Esta empresa no está enlazada con Portafolio ERP.');

        $tokenEco = Entorno::where('nombre', 'eco_login')->value('valor');
        abort_unless($tokenEco, 403, 'Primero activa las notificaciones de esta empresa.');

        try {
            $respuesta = (new EnlaceEnvios($empresa->token_db_portafolio, $tokenEco))->send($empresa->id);
        } catch (\Throwable $e) {
            $respuesta = ['status' => 0, 'response' => (object) ['message' => $e->getMessage()]];
        }

        if ($respuesta['status'] !== 200 || empty($respuesta['response']->data['url'])) {
            Log::warning('No se pudo abrir la compra de envíos', ['empresa' => $empresa->id, 'status' => $respuesta['status'], 'error' => $respuesta['response']->message ?? null]);
            abort(403, $respuesta['status'] === 422 ? $respuesta['response']->message : 'No pudimos abrir la compra de envíos. Intenta de nuevo en unos minutos.');
        }

        return redirect()->away($respuesta['response']->data['url']);
    }

    /** La empresa seleccionada, si este usuario es de los que pagan por ella. */
    public static function empresaQuePaga(User $usuario): ?Empresa
    {
        $empresa = Empresa::where('token_db_maximo', $usuario->has_empresa)->first();
        $puede = $empresa && UsuarioEmpresa::where('id_empresa', $empresa->id)
            ->where('id_usuario', $usuario->id)
            ->whereIn('id_rol', self::ROLES)
            ->exists();

        return $puede ? $empresa : null;
    }

    private function aviso(Empresa $empresa, bool $refrescar): ?array
    {
        if (!$empresa->token_db_portafolio || !$empresa->token_api_portafolio) {
            return null;
        }

        $llave = "suscripcion_erp_{$empresa->id}";
        if (!$refrescar && ($guardado = Cache::get($llave))) {
            return $guardado['aviso'];
        }

        $aviso = null;
        try {
            $respuesta = (new AvisoSuscripcion($empresa->token_db_portafolio))->send($empresa->id);
            if ($respuesta['status'] !== 200) {
                throw new \RuntimeException('HTTP ' . $respuesta['status'] . ': ' . json_encode($respuesta['response']->message ?? null));
            }
            $aviso = $respuesta['response']->data ?? null;
        } catch (\Throwable $e) {
            // Un aviso nunca puede estorbar la entrada. Se guarda igual para no esperar a Portafolio en cada carga
            Log::warning('No se pudo consultar la suscripción en Portafolio ERP', ['empresa' => $empresa->id, 'error' => $e->getMessage()]);
        }
        Cache::put($llave, ['aviso' => $aviso], now()->addMinutes($aviso ? 10 : 2));

        return $aviso;
    }
}

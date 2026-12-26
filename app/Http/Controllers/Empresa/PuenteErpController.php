<?php

namespace App\Http\Controllers\Empresa;

use Illuminate\Http\Request;
use App\Http\Controllers\Traits\SoloLoPropio;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
//MODELS
use App\Models\User;
use App\Models\Empresa\Empresa;
use App\Models\Portafolio\ConRecibos;

/**
 * Lo que las pantallas piden a Portafolio ERP pasa por aquí.
 * La llave de la empresa en Portafolio es de administrador: nunca debe llegar al navegador.
 */
class PuenteErpController extends Controller
{
    use SoloLoPropio;

    private const URL = 'https://app.portafolioerp.com/api/';

    /** Para buscar terceros: todas las pantallas del personal que tienen ese buscador. */
    private const TERCEROS = [
        'cedulas_nits read', 'inmueble read', 'concepto_facturacion read', 'cuotas_multas read', 'recibo read',
        'pagotransferencia read', 'cartera read', 'estadisticas read', 'impuestos_iva read', 'usuarios read',
        'entorno read', 'email read', 'notificaciones read', 'familia terceros', 'porteria eventos', 'pqrsf responder',
        'documentogeneral read',
    ];

    /** Lo único que se puede pedir, y con qué permiso (basta uno; vacío = cualquier usuario de la empresa). */
    private const RUTAS = [
        'GET ciudades' => [],
        'GET nit/combo-tipo-documento' => [],
        'GET nit/combo-nit' => self::TERCEROS,
        'GET nit' => ['cedulas_nits read'],
        'POST nit' => ['cedulas_nits create'],
        'PUT nit' => ['cedulas_nits update'],
        'DELETE nit' => ['cedulas_nits delete'],
        'GET vendedores/combo' => ['cedulas_nits read'],
        'GET plan-cuenta/combo-cuenta' => ['entorno read', 'documentogeneral read'],
        'GET forma-pago/combo-forma-pago' => ['entorno read', 'recibo read'],
        'GET centro-costos/combo-centro-costo' => ['zona read', 'impuestos_iva read', 'documentogeneral read'],
        'GET comprobantes/combo-comprobante' => ['recibo read', 'documentogeneral read'],
        'GET consecutivo' => ['recibo read', 'documentogeneral read'],
        'GET existe-factura' => ['recibo read', 'documentogeneral read'],
        'GET extracto-anticipos' => ['recibo read'],
        'GET recibos' => ['recibo read'],
        'POST recibos' => ['recibo read'],
        'POST recibos-movimiento' => ['recibo read'],
        // Captura de documentos generales
        'GET documentos' => ['documentogeneral read'],
        'POST documentos' => ['documentogeneral read'],
        'GET documentos-facturas-pendientes' => ['documentogeneral read'],
        'GET documentos-resumen-comprobante' => ['documentogeneral read'],
        'GET extracto' => ['cartera read'],
        'GET cartera' => ['cartera read'],
        'GET cartera-show' => ['cartera read'],
        'GET cartera-find' => ['cartera read'],
        'GET recibos-comprobante' => ['pagotransferencia read'],
        'POST recibos-comprobante' => ['pagotransferencia read'],
        'PUT recibos-comprobante' => ['pagotransferencia read'],
        'DELETE recibos-comprobante' => ['pagotransferencia read'],
    ];

    public function reenviar(Request $request, string $ruta)
    {
        $usuario = $request->user();
        $peticion = $request->method() . ' ' . $ruta;

        if (!array_key_exists($peticion, self::RUTAS)) {
            return $this->error('Esta consulta no está permitida.', 404);
        }

        $cuerpo = $request->getContent();
        if (self::RUTAS[$peticion] && !$usuario->canAny(self::RUTAS[$peticion])) {
            // Sin permiso sobre los pagos de todos, cada quien maneja solo sus propios comprobantes
            if ($ruta !== 'recibos-comprobante' || $request->isMethod('GET') || !$usuario->can('estado_cuenta read')) {
                return $this->error('No tienes permiso para esta acción.', 403);
            }
            $propio = $this->comprobantePropio($request, $usuario);
            if (is_string($propio)) {
                return $this->error($propio, 422);
            }
            $cuerpo = json_encode($propio);
        }

        $empresa = Empresa::where('token_db_maximo', $usuario->has_empresa)->first();
        if (!$empresa->token_api_portafolio) {
            return $this->error('La empresa no está enlazada con Portafolio ERP.', 422);
        }

        [$cuerpo, $consulta] = $this->sinEditarGrabados($request, $usuario, $peticion, $cuerpo);
        $respuesta = $this->enviar($request, $ruta, $cuerpo, $empresa, $consulta);

        // Un consecutivo ya usado abre ese documento: sin el permiso de editar no se entrega
        if ($peticion === 'GET documentos' && !$usuario->can('documentogeneral update')) {
            $datos = json_decode($respuesta->getContent(), true);
            if (!empty($datos['data'])) {
                return $this->error('Ese consecutivo ya está grabado y no tienes permiso para editar documentos. Usa el consecutivo que propone el sistema.', 200);
            }
        }

        return $respuesta;
    }

    /**
     * La llave de Portafolio puede editar cualquier recibo o documento ya grabado. Sin el permiso de Máximo
     * se le quita a la petición lo que abre o reemplaza uno grabado: lo que queda es una captura nueva.
     * [cuerpo, query string]
     */
    private function sinEditarGrabados(Request $request, User $usuario, string $peticion, string $cuerpo): array
    {
        $consulta = $request->server('QUERY_STRING');
        $puedeRecibos = $usuario->can('recibo update');

        if ($peticion === 'GET recibos' && !$puedeRecibos) {
            // consecutivo e id_recibo solo sirven para abrir un recibo grabado
            $consulta = http_build_query($request->except(['id_recibo', 'consecutivo']));
        }

        $campos = match (true) {
            in_array($peticion, ['POST recibos', 'POST recibos-movimiento']) && !$puedeRecibos => ['id_recibo' => null],
            $peticion === 'POST documentos' && !$usuario->can('documentogeneral update') => ['editing_documento' => '0'],
            default => [],
        };
        if ($campos) {
            $datos = json_decode($cuerpo, true);
            if (is_array($datos)) $cuerpo = json_encode(array_merge($datos, $campos));
        }

        return [$cuerpo, $consulta];
    }

    private function enviar(Request $request, string $ruta, string $cuerpo, Empresa $empresa, ?string $consulta = null)
    {
        // Los parámetros viajan tal cual llegaron: DataTables y los buscadores dependen de su forma exacta
        $consulta ??= $request->server('QUERY_STRING');
        $url = self::URL . $ruta . ($consulta ? '?' . $consulta : '');

        try {
            $pendiente = Http::withHeaders([
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
                'Authorization' => $empresa->token_api_portafolio,
            ] + \App\Helpers\PortafolioERP\OrigenMaximo::cabeceras()) // quién lo hace, para "Usuarios en vivo" del ERP
                ->connectTimeout(10)->timeout(120);

            if (!$request->isMethod('GET')) {
                $pendiente->withBody($cuerpo, 'application/json');
            }
            $respuesta = $pendiente->send($request->method(), $url);
        } catch (\Throwable $e) {
            Log::error('No hubo respuesta de Portafolio ERP', ['empresa' => $empresa->id, 'ruta' => $ruta, 'error' => $e->getMessage()]);

            return $this->error('Portafolio ERP no respondió. Intenta de nuevo en un momento.', 502);
        }

        // Un 401 de Portafolio es por la llave de la empresa, no por la sesión de quien está usando la página
        if ($respuesta->status() === 401) {
            Log::error('Portafolio ERP no aceptó la llave de la empresa', ['empresa' => $empresa->id, 'ruta' => $ruta]);

            return $this->error('Portafolio ERP no aceptó la conexión de esta empresa.', 502);
        }

        return response($respuesta->body(), $respuesta->status())
            ->header('Content-Type', $respuesta->header('Content-Type') ?: 'application/json');
    }

    /**
     * Arma el comprobante solo con lo que un propietario puede decidir. El tercero sale de su usuario, y nunca
     * se aceptan `estado` ni `valor_pago`: con ellos Portafolio da el pago por recibido y lo contabiliza.
     */
    private function comprobantePropio(Request $request, User $usuario): array|string
    {
        $nit = $this->nitPropio($usuario);
        if (!$nit) {
            return 'Nit asociado no se encuentra en nuestra base de datos';
        }

        if (!$request->isMethod('POST')) {
            $esSuyo = is_numeric($request->input('id')) && ConRecibos::where('id', $request->input('id'))
                ->where('id_nit', $nit->id)
                ->where('estado', 2)
                ->whereNull('request_id') // los de la pasarela los resuelve la pasarela
                ->exists();
            if (!$esSuyo) {
                return 'Este comprobante no se puede modificar.';
            }
            if ($request->isMethod('DELETE')) {
                return ['id' => (int) $request->input('id')];
            }
        }

        $valor = $request->input('valor_comprobante');
        if (!is_numeric($valor) || $valor <= 0) {
            return 'Debes indicar el valor del comprobante.';
        }
        $imagen = $request->input('comprobante');
        if ($imagen && !(is_string($imagen) && preg_match('#^data:image/(jpe?g|png|gif|webp);base64,#', $imagen))) {
            return 'El comprobante debe ser una imagen.';
        }

        $datos = ['fecha_pago' => $request->input('fecha_pago'), 'valor_comprobante' => $valor, 'comprobante' => $imagen];
        if ($request->isMethod('PUT')) {
            return ['id' => (int) $request->input('id')] + $datos;
        }

        return $datos + [
            'id_nit' => $nit->id,
            'numero_documento' => $nit->numero_documento,
            'id_comprobante' => $request->input('id_comprobante'),
            'id_cuenta_ingreso' => $request->input('id_cuenta_ingreso'),
            'id_forma_pago_comprobante' => $request->input('id_forma_pago_comprobante'),
        ];
    }

    /**
     * Enlace al PDF público de un recibo en Portafolio ERP (recibos-print). Va firmado con la clave de la
     * entrada directa (ERP_SSO_SECRET = MAXIMO_SSO_SECRET del ERP): sin firma, cualquiera que supiera el nombre
     * de la base podía bajar todos los recibos cambiando el número.
     */
    public function enlaceRecibo(Request $request)
    {
        $usuario = $request->user();
        if (!$usuario->canAny(['recibo read', 'estado_cuenta read', 'pagotransferencia read'])) {
            return $this->error('No tienes permiso para ver recibos.', 403);
        }

        $id = (int) $request->get('id');
        $empresa = Empresa::where('token_db_maximo', $usuario->has_empresa)->first();
        $secreto = (string) config('services.erp_sso.secreto');
        if ($id <= 0 || !$empresa || !$empresa->token_db_portafolio || $secreto === '') {
            return $this->error('No se pudo preparar el recibo.', 422);
        }

        return response()->json(['success' => true, 'url' => 'recibos-print?' . http_build_query([
            'token_db' => base64_encode($empresa->token_db_portafolio),
            'id' => $id,
            'firma' => hash_hmac('sha256', $empresa->token_db_portafolio . '|' . $id, $secreto),
        ])]);
    }

    private function error(string $mensaje, int $estado)
    {
        return response()->json(['success' => false, 'data' => [], 'message' => $mensaje], $estado);
    }
}

<?php

namespace App\Http\Controllers\Sistema;

use DB;
use Carbon\Carbon;
use App\Helpers\Extracto;
use App\Helpers\Documento;
use Illuminate\Http\Request;
use App\Http\Controllers\Traits\SoloLoPropio;
use App\Jobs\ProcessValidarPago;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Helpers\PlacetoPay\PaymentRequest;
//MODELS
use App\Models\Portafolio\Nits;
use App\Models\Portafolio\ConRecibos;
use App\Models\Portafolio\PlanCuentas;
use App\Models\Portafolio\Comprobantes;
use App\Models\Portafolio\CentroCostos;
use App\Models\Portafolio\FacFormasPago;
use App\Models\Portafolio\ConReciboPagos;
use App\Models\Portafolio\ConReciboDetalles;
use App\Models\Portafolio\DocumentosGeneral;

use App\Models\Empresa\Empresa;
use App\Models\Sistema\Entorno;
use App\Models\Sistema\Facturacion;
use App\Models\Empresa\UsuarioEmpresa;

class EstadoCuentaController extends Controller
{
    use SoloLoPropio;


    public $messages;
    public $redondeoProntoPago;

    public function __construct(Request $request)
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
    
    public function index(Request $request)
    {
        $nit = null;

        $usuario_empresa = UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
            ->where('id_usuario', $request->user()['id'])
            ->first();

        if ($usuario_empresa && $usuario_empresa->id_nit) {
            $nit = Nits::where('id', $usuario_empresa->id_nit)->first();
        }

        if (!$nit) {
            $nit = Nits::where('email', request()->user()->email)->first();
        }

        $entorno = Entorno::whereIn('nombre', ['placetopay_login', 'placetopay_trankey', 'placetopay_url', 'placetopay_forma_pago'])->get();

		$placetopayUrl = '';
		$placetopayLogin = '';
		$placetopayTrankey = '';
		$placetopayFormaPago = '';

		if (count($entorno)) {
			$placetopayUrl = $entorno->firstWhere('nombre', 'placetopay_url');
			$placetopayUrl = $placetopayUrl ? $placetopayUrl->valor : '';

            $placetopayLogin = $entorno->firstWhere('nombre', 'placetopay_login');
			$placetopayLogin = $placetopayLogin ? $placetopayLogin->valor : '';

			$placetopayTrankey = $entorno->firstWhere('nombre', 'placetopay_trankey');
			$placetopayTrankey = $placetopayTrankey && $placetopayTrankey->valor ? $placetopayTrankey->valor : '';

            $placetopayFormaPago = $entorno->firstWhere('nombre', 'placetopay_forma_pago');
			$placetopayFormaPago = $placetopayFormaPago && $placetopayFormaPago->valor ? $placetopayFormaPago->valor : '';
		}

        $cuentas = Entorno::whereIn('nombre', ['id_comprobante_recibos_caja', 'id_cuenta_ingreso', 'id_forma_pago_comprobante'])->get();

        if (count($cuentas)) {
            $id_comprobante = $cuentas->firstWhere('nombre', 'id_comprobante_recibos_caja');
			$id_comprobante = $id_comprobante ? $id_comprobante->valor : '';

            $id_cuenta_ingreso = $cuentas->firstWhere('nombre', 'id_cuenta_ingreso');
			$id_cuenta_ingreso = $id_cuenta_ingreso ? $id_cuenta_ingreso->valor : '';

            $id_forma_pago_comprobante = $cuentas->firstWhere('nombre', 'id_forma_pago_comprobante');
			$id_forma_pago_comprobante = $id_forma_pago_comprobante ? $id_forma_pago_comprobante->valor : '';
        }

        $pasarelaPagos = false;

        if ($placetopayUrl && $placetopayLogin && $placetopayTrankey && $placetopayFormaPago) {
            $pasarelaPagos = true;
        }
        
        $data = [
            'id_nit' => $nit?->id ?? '',
            'numero_documento' => $nit?->numero_documento ?? '',
            'pasarela_pagos' => $pasarelaPagos,
            'id_comprobante' => $id_comprobante,
            'id_cuenta_ingreso' => $id_cuenta_ingreso,
            'id_forma_pago_comprobante' => $id_forma_pago_comprobante,
            'usuario_empresa' => UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
                ->where('id_usuario', $request->user()['id'])
                ->first()
        ];

        return view('pages.administrativo.estado_cuenta.estado_cuenta-view', $data);
    }

    public function generate(Request $request)
    {
        try {

            $nit = null;

            $usuario_empresa = UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
                ->where('id_usuario', $request->user()['id'])
                ->first();

            if ($usuario_empresa && $usuario_empresa->id_nit) {
                $nit = Nits::where('id', $usuario_empresa->id_nit)->first();
            }

            if (!$nit) {
                $nit = Nits::where('email', request()->user()->email)->first();
            }

            if (!$nit) {
                return response()->json([
                    "success"=>false,
                    'data' => [],
                    "message"=>'Nit no existente'
                ], 422);
            }

            $response = (new Extracto(//TRAER CUENTAS POR COBRAR
                $nit->id,
                [3,7]
            ))->actual()->get();

            $responseCXP = (new Extracto(//TRAER CUENTAS POR PAGAR
                $nit->id,
                [4,8]
            ))->anticipos()->get();

            $cuentasXPData = null;
            if (count($responseCXP)) {
                $totalValor = 0;
                foreach ($responseCXP as $data) {
                    $data = (object)$data;
                    $totalValor+= ($data->debito - $data->credito);
                }
                $cuentasXPData = (object)[
                    'concepto' => 'SALDO A FAVOR',
                    'fecha_manual' => '',
                    'documento_referencia' => '',
                    'tipo_cuenta' => 'cxp',
                    'total_facturas' => '',
                    'total_abono' => '',
                    'saldo' => $totalValor * -1,
                ];
            }

            if (!count($response)) {
                $dataNone = [(object)[
                    'concepto' => 'SIN CUENTAS POR PAGAR',
                    'fecha_manual' => '',
                    'documento_referencia' => '',
                    'tipo_cuenta' => '',
                    'total_facturas' => '',
                    'total_abono' => '',
                    'saldo' => '0',
                ]];

                if ($cuentasXPData) array_push($dataNone, $cuentasXPData);

                return response()->json([
                    'success'=>	true,
                    'data' => $dataNone,
                    'message'=> 'Estado de cuenta generado con exito!'
                ]);
            }

            $extractos = [];
            $count_facturas = 0;
            $total_facturas = 0;
            $total_abono = 0;
            $saldo = 0;

            foreach ($response as $data) {
                $data = (object)$data;
                $count_facturas++;
                $total_facturas+= $data->total_facturas;
                $total_abono+= $data->total_abono;
                $data->tipo_cuenta = 'cxc';
                $saldo+= $data->saldo;
                array_push($extractos, $data);
            }

            if ($cuentasXPData) array_push($extractos, $cuentasXPData);

            array_push($extractos, (object)[
                'concepto' => 'TOTALES',
                'fecha_manual' => '',
                'documento_referencia' => $count_facturas,
                'total_facturas' => $total_facturas,
                'tipo_cuenta' => '',
                'total_abono' => $total_abono,
                'saldo' => $saldo,
            ]);

            return response()->json([
                'success'=>	true,
                'data' => $extractos,
                'message'=> 'Estado de cuenta generado con exito!'
            ]);

        } catch (Exception $e) {

            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function totales(Request $request)
    {
        try {
            $data = [
                'total_cuentas_pagar' => 0,
                'total_cuentas_cobrar' => 0,
                'total_cuentas_cobro' => 0,
                'total_descuento' => 0,
                'total_pagos' => 0
            ];

            $this->redondeoProntoPago = Entorno::where('nombre', 'redondeo_pronto_pago')->first();
            $this->redondeoProntoPago = $this->redondeoProntoPago ? floatval($this->redondeoProntoPago->valor) : 0;
    
            $nit = null;

            $usuario_empresa = UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
                ->where('id_usuario', $request->user()['id'])
                ->first();

            if ($usuario_empresa && $usuario_empresa->id_nit) {
                $nit = Nits::where('id', $usuario_empresa->id_nit)->first();
            }

            if (!$nit) {
                $nit = Nits::where('email', request()->user()->email)->first();
            }
            
            if (!$nit) {
                return response()->json([
                    "success"=>false,
                    'data' => [],
                    "message"=>'Nit asociado no se encuentra en nuestra base de datos'
                ], 422);
            }

            $inicioMes = Carbon::now()->startOfMonth()->format('Y-m-d');
            $hoy = Carbon::now()->format('Y-m-d');
            $facturasMesDescuento = $this->getFacturaMes($nit->id, $inicioMes, $hoy);
            
            $data['total_descuento'] = $facturasMesDescuento ? $facturasMesDescuento->descuento : 0;
    
            $extractos = (new Extracto(//TRAER CUENTAS POR COBRAR
                $nit->id,
                [3,7]
            ))->actual()->get();

            $id_cuenta_anticipos = Entorno::where('nombre', 'id_cuenta_anticipos')->first();
            $id_cuenta_anticipos = $id_cuenta_anticipos ? $id_cuenta_anticipos->valor : null;
            
            $cuentasXP = (new Extracto(//TRAER CUENTAS POR PAGAR
                $nit->id,
                [4,8],
                null,
                null,
                $id_cuenta_anticipos
            ))->actual()->get();

            foreach ($extractos as $extracto) {
                $extracto = (object)$extracto;
                $data['total_cuentas_pagar']+= $extracto->saldo;
            }

            foreach ($cuentasXP as $cxp) {
                $cxp = (object)$cxp;
                $data['total_cuentas_cobrar']+= ($cxp->debito - $cxp->credito);
            }

            $data['total_pagos'] = ConRecibos::where('id_nit', $nit->id)->count();
            $data['total_cuentas_cobro'] = Facturacion::where('id_nit', $nit->id)->count();
            $data['total_cuentas_cobrar'] = $data['total_cuentas_cobrar'] * -1;

            if (!$data['total_cuentas_pagar']) {
                $data['total_descuento'] = 0;
            }
    
            return response()->json([
                'success'=>	true,
                'data' => $data
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function pagos(Request $request)
    {
        try {

            $nit = null;

            $usuario_empresa = UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
                ->where('id_usuario', $request->user()['id'])
                ->first();

            if ($usuario_empresa && $usuario_empresa->id_nit) {
                $nit = Nits::where('id', $usuario_empresa->id_nit)->first();
            }

            if (!$nit) {
                $nit = Nits::where('email', request()->user()->email)->first();
            }
    
            if (!$nit) {
                return response()->json([
                    "success"=>false,
                    'data' => [],
                    "message"=>'Nit no existente'
                ], 422);
            }

            $recibos = ConRecibos::where('id_nit', $nit->id)
                ->when($request->get('estado') == 0 || $request->get('estado'), function ($query) use($request) {
                    if ($request->get('estado') != '') {
                        $query->where('estado', $request->get('estado'));
                    }
                })
                ->when($request->get('fecha_desde') && $request->get('fecha_hasta'), function ($query) use($request) {
                    $query->whereBetween('fecha_manual', [$request->get('fecha_desde'), $request->get('fecha_hasta')]);
                })
                ->with('pagos.forma_pago')
                ->get()
                ->toArray();

            $pagosData = [];
            $totalAbonado = 0;

            foreach ($recibos as $recibo) {
                $recibo = (object)$recibo;
                $totalAbonado+= $recibo->total_abono;
                $recibo->total = false;
                $pagosData[] = $recibo;
            }

            $pagosData[] = (object)[
                'id' => '',
                'fecha_manual' => 'TOTALES',
                'total_abono' => $totalAbonado,
                'observacion' => '',
                'estado' => 4,
                'pagos' => [],
                'total' => true
            ];

            return response()->json([
                'success'=>	true,
                'data' => $pagosData
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function facturas(Request $request)
    {
        try {

            $nit = null;

            $usuario_empresa = UsuarioEmpresa::where('id_empresa', $request->user()['id_empresa'])
                ->where('id_usuario', $request->user()['id'])
                ->first();

            if ($usuario_empresa && $usuario_empresa->id_nit) {
                $nit = Nits::where('id', $usuario_empresa->id_nit)->first();
            }

            if (!$nit) {
                $nit = Nits::where('email', request()->user()->email)->first();
            }

            if (!$nit) {
                return response()->json([
                    "success"=>false,
                    'data' => [],
                    "message"=>'Nit no existente'
                ], 422);
            }

            $facturas = Facturacion::where('id_nit', $nit->id)
                ->with('detalle')
                ->when($request->get('fecha_desde') && $request->get('fecha_hasta'), function ($query) use($request) {
                    $query->whereBetween('fecha_manual', [$request->get('fecha_desde'), $request->get('fecha_hasta')]);
                })
                ->orderBy('id', 'DESC')
                ->get()
                ->toArray();

            $facturasData = [];
            
            foreach ($facturas as $factura) {
                $factura = (object)$factura;
                $facturasData[] = (object)[
                    'id' => $factura->id,
                    'id_nit' => $factura->id_nit,
                    'documento_referencia' => 'TOTAL FACTURA '.$factura->fecha_manual,
                    'valor' => $factura->valor,
                    'fecha_manual' => $factura->fecha_manual,
                    'concepto' => '',
                    'total' => true
                ];
                foreach ($factura->detalle as $detalle) {
                    $detalle = (object)$detalle;
                    $facturasData[] = (object)[
                        'id' => $detalle->id,
                        'id_nit' => $factura->id_nit,
                        'documento_referencia' => $detalle->documento_referencia,
                        'valor' => $detalle->valor,
                        'fecha_manual' => $detalle->fecha_manual,
                        'concepto' => $detalle->concepto,
                        // Cruce de anticipos: saldo a favor que se descontó en esta cuenta de cobro
                        'naturaleza_opuesta' => (bool) ($detalle->naturaleza_opuesta ?? false),
                        'total' => false
                    ];
                }
            }

            return response()->json([
                'success'=>	true,
                'data' => $facturasData
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    public function pasarela(Request $request)
    {
        if (!$request->user()->can('pagotransferencia read') && $request->get('id_nit') != $this->nitPropio($request->user())?->id) {
            return $this->sinAcceso();
        }

        $comprobanteRecibo = Comprobantes::where('id', $request->get('id_comprobante'))->first();
        $this->fechaManual = request()->user()->can('recibo fecha') ? $request->get('fecha_pago', null) : Carbon::now();
        if(!$comprobanteRecibo) {
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=> ['Comprobante recibo' => ['El Comprobante del recibo es incorrecto!']]
            ], 422);
        }

        $rules = [
            'id_nit' => 'required|exists:sam.nits,id',
            'id_comprobante' => 'required|exists:sam.comprobantes,id',
            'numero_documento' => 'required|exists:sam.nits,numero_documento',
            'fecha_pago' => 'nullable',
            'valor_comprobante' => 'nullable',
            'valor_pago' => 'nullable',
            'comprobante' => 'nullable',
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
            DB::connection('sam')->beginTransaction();
            
            $placetopay_forma_pago = Entorno::where('nombre', 'placetopay_forma_pago')->first();
            $placetopay_forma_pago = $placetopay_forma_pago ? $placetopay_forma_pago->valor : 2;
            $formaPago = $this->findFormaPago($placetopay_forma_pago);
            
            //AGREGAR MOVIMIENTO PAGO
            if (!$formaPago) {
                DB::connection('sam')->rollback();
                return response()->json([
                    "success"=>false,
                    'data' => [],
                    "message"=>'La forma de pago con el id: '.$placetopay_forma_pago.' No existe!'
                ], 422);
            }
            
            //CREAR FACTURA RECIBO
            $nit = $this->findNit($request->get('id_nit'));

            $recibo = ConRecibos::create([
                'id_nit' => $request->get('id_nit'),
                'id_comprobante' => $request->get('id_comprobante'),
                'fecha_manual' => $request->get('fecha_pago'),
                'consecutivo' => 0,
                'total_abono' => $request->get('valor_pago'),
                'total_anticipo' => 0,
                'observacion' => 'PASARELA DE PAGOS',
                'estado' => 2,
                'created_by' => request()->user()->id,
                'updated_by' => request()->user()->id
            ]);

            //GUARDAR FORMA DE PAGO
            $pagoRecibo = ConReciboPagos::create([
                'id_recibo' => $recibo->id,
                'id_forma_pago' => $formaPago->id,
                'valor' => $request->get('valor_pago'),
                'saldo' => 0,
                'created_by' => request()->user()->id,
                'updated_by' => request()->user()->id
            ]);

            $response = (new PaymentRequest(
                $recibo->id,
                request()->user()->id_empresa,
                $request->ip(),
                $request->userAgent()
            ))->send();

            if ($response->status < 300) {

                $recibo->request_id = $response->response->requestId;
                $recibo->save();
                
                DB::connection('sam')->commit();

                return response()->json([
                    "success"=>true,
                    'data' => [],
                    'link' => $response->response->processUrl,
                    "message"=>'Link portal de pago'
                ], 200);
            }

            if ($response->status == 503) {
                DB::connection('sam')->rollback();
                return response()->json([
                    "success"=> false,
                    'data' => [],
                    "message"=> 'El servicio no está disponible en este momento. Por favor, inténtelo más tarde.'
                ], 422);
            }
            
            Log::error('EstadoCuentaController', [
                'message' => $response,
            ]);

            DB::connection('sam')->rollback();
            
            return response()->json([
                "success"=> false,
                'data' => [],
                "message"=> $response->response->status['message']
            ], 422);
            
        } catch (Exception $e) {

			DB::connection('sam')->rollback();
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }

    private function getFacturaMes($id_nit, $inicioMes, $fechaManual)
    {
        $fechaManual = Carbon::parse($fechaManual)->format("Y-m-d");

        $facturas = DB::connection('max')->select("SELECT
                FA.id AS id_factura,
                FD.id AS id_factura_detalle,
                FD.fecha_manual,
                FA.pronto_pago AS has_pronto_pago,
                FD.id_concepto_facturacion,
                FD.id_cuenta_por_cobrar,
                CF.id_cuenta_gasto,
                CF.pronto_pago_morosos AS pronto_pago_morosos,
                FD.documento_referencia,
                0 AS aprobado,
                SUM(FD.valor) AS subtotal,

                -- Calcula si aplica descuento (compara HOY contra la fecha real de la factura)
                CASE
                    WHEN DATEDIFF('{$fechaManual}', FD.fecha_manual) >= 0
                        AND DATEDIFF('{$fechaManual}', FD.fecha_manual) < CF.dias_pronto_pago
                    THEN
                        CASE
                            WHEN CF.valor_fijo_pronto_pago IS NOT NULL AND CF.valor_fijo_pronto_pago > 0
                                THEN CF.valor_fijo_pronto_pago
                            ELSE ROUND(SUM(FD.valor) * (CF.porcentaje_pronto_pago / 100), 0)
                        END
                    ELSE 0
                END AS descuento,

                -- Calcula valor total
                CASE
                    WHEN DATEDIFF('{$fechaManual}', FD.fecha_manual) >= 0
                        AND DATEDIFF('{$fechaManual}', FD.fecha_manual) < CF.dias_pronto_pago
                    THEN
                        SUM(FD.valor) - (
                            CASE
                                WHEN CF.valor_fijo_pronto_pago IS NOT NULL AND CF.valor_fijo_pronto_pago > 0
                                    THEN CF.valor_fijo_pronto_pago
                                ELSE (SUM(FD.valor) * (CF.porcentaje_pronto_pago / 100))
                            END
                        )
                    ELSE SUM(FD.valor)
                END AS valor_total

            FROM
                facturacion_detalles FD

            LEFT JOIN facturacions FA ON FD.id_factura = FA.id
            LEFT JOIN concepto_facturacions CF ON FD.id_concepto_facturacion = CF.id

            WHERE FD.id_nit = $id_nit
                AND FD.fecha_manual = '{$inicioMes}'
                AND FD.id_concepto_facturacion IS NOT NULL
                AND FD.naturaleza_opuesta = 0

            GROUP BY FD.id_cuenta_por_cobrar
        ");

        $facturas = collect($facturas);

        if (!count($facturas)) return false;

        $data = (object)[
            'id_factura' => $facturas[0]->id_factura,
            'has_pronto_pago' => $facturas[0]->has_pronto_pago,
            'subtotal' => 0,
            'descuento' => 0,
            'valor_total' => 0,
            'detalle' => []
        ];

        foreach ($facturas as $factura) {
            $fechaFormateada = date('Y-m', strtotime($factura->fecha_manual));
            $tieneProntoPago = $this->tieneProntoPago($id_nit, $factura->id_cuenta_gasto, $fechaFormateada);

            if ($tieneProntoPago) {
                $factura->descuento = 0;
            }

            $data->subtotal += $factura->subtotal;
            $data->descuento += $factura->descuento;
            $data->valor_total += $factura->valor_total;
            $data->detalle[$factura->id_cuenta_por_cobrar] = $factura;
        }

        if ($this->redondeoProntoPago) {
            $data->descuento = $this->roundNumber($data->descuento, $this->redondeoProntoPago);
        }

        return $data;
    }

    private function tieneProntoPago($id_nit, $id_cuenta_gasto, $fechaManual)
    {
        return DocumentosGeneral::where('id_nit', $id_nit)
            ->where('id_cuenta', $id_cuenta_gasto)
            ->where('fecha_manual', 'LIKE', $fechaManual.'%')
            ->exists();
    }

    private function findFormaPagoCuenta ($idCuenta)
    {
        return FacFormasPago::where('id_cuenta', $idCuenta)
            ->with(
                'cuenta.tipos_cuenta'
            )
            ->first();
    }

    private function findFormaPago ($id_forma_pago)
    {
        return FacFormasPago::where('id', $id_forma_pago)
            ->with(
                'cuenta.tipos_cuenta'
            )
            ->first();
    }

    private function findNit ($id_nit)
    {
        return Nits::whereId($id_nit)
            ->select(
                '*',
                DB::raw("CASE
                    WHEN id IS NOT NULL AND razon_social IS NOT NULL AND razon_social != '' THEN razon_social
                    WHEN id IS NOT NULL AND (razon_social IS NULL OR razon_social = '') THEN CONCAT_WS(' ', primer_nombre, otros_nombres, primer_apellido, segundo_apellido)
                    ELSE NULL
                END AS nombre_nit")
            )
            ->first();
    }

    private function roundNumber($number, $redondeo = null)
    {        
        // Caso 1: Si el valor de redondeo es 0, elimina todos los decimales (redondea a entero)
        if ($redondeo == 0) {
            return (int) round($number); // Cast a int para eliminar decimales
        }
        // Caso 2: Si el valor de redondeo es mayor que 0, aplica el redondeo específico
        elseif ($redondeo > 0) {
            return round($number / $redondeo) * $redondeo;
        }
        // Caso 3: Si no hay configuración, retorna el número sin cambios
        else {
            return $number;
        }
    }
}
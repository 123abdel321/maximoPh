<?php

namespace App\Http\Controllers\Sistema;

use DB;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
//MODELS
use Carbon\Carbon;
use App\Models\Sistema\Entorno;
use App\Models\Empresa\Empresa;
use App\Models\Sistema\TerminosCondiciones;
use App\Models\Sistema\ConceptoFacturacion;

class EntornoController extends Controller
{

    public function index(Request $request)
    {
        $data = [
            'variables_entorno' => Entorno::with(
                'concepto_facturacion', 'nit', 'formas_pago', 'cuenta'
            )->get()
        ];
        
        return view('pages.configuracion.entorno.entorno-view', $data);
    }

    public function update (Request $request)
    {
        try {
            DB::connection('max')->beginTransaction();

            $variablesEntorno = [
                'id_comprobante_ventas',
                'id_comprobante_gastos',
                'id_comprobante_recibos_caja',
                'id_comprobante_pagos',
                'id_cuenta_intereses',
                'id_cuenta_ingreso_intereses',
                'id_cuenta_descuento',
                'id_cuenta_ingreso_recibos_caja',
                'id_cuenta_egreso_pagos',
                'id_cuenta_ingreso_pasarela',
                'id_concepto_pago_none',
                'id_nit_por_defecto',
                'area_total_m2',
                'numero_total_unidades',
                'valor_total_presupuesto_year_actual',
                'validacion_estricta',
                'causacion_mensual_rapida',
                'dia_limite_pago_sin_interes',
                'dia_limite_descuento_pronto_pago',
                'porcentaje_descuento_pronto_pago',
                'porcentaje_intereses_mora',
                'editar_valor_admon_inmueble',
                'editar_coheficiente_admon_inmueble',
                'periodo_facturacion',
                'redondeo_intereses',
                'redondeo_pronto_pago',
                'factura_texto1',
                'factura_texto2',
                'dias_pronto_pago',
                'descuento_pago_parcial',
                'recausar_meses',
                'validar_fecha_entrega_causacion',
                'detallar_facturas',
                'colegios_maximo',
                'documento_referencia_agrupado',
                'referencia_paz_salvo',
                'desing_factura_pdf',
                'factura_pdf_letra',
                'placetopay_url',
                'placetopay_login',
                'placetopay_trankey',
                'placetopay_forma_pago',
                'id_forma_pago_comprobante',
                'terminos_condiciones',
                'aceptar_terminos',
                'firma_digital',
                'qr_facturas',
                'nombre_administrador',
                'id_cuenta_ingreso',
                'id_cuenta_anticipos',
                'id_cuenta_descuento_pronto_pago',
                'id_cuenta_cobrar_pronto_pago'
            ];

            foreach ($variablesEntorno as $variable) {
                if ($variable == 'firma_digital') {
                    if ($request->get('firma_digital')) {
                        $base64Image = $request->get('firma_digital');
                        // 1. Extraer el tipo de imagen y decodificar
                        preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type);
                        $data = substr($base64Image, strpos($base64Image, ',') + 1);
    
                        $imageType = $type[1];
                        $data = base64_decode($data);
                        // 2. Generar un nombre único para la imagen
                        $finalPath = 'maximo/empresas/'.request()->user()->id_empresa.'/imagenes/'.uniqid().'.'.$imageType;
                        // 3. Guardar la imagen en DigitalOcean Spaces
                        Storage::disk('do_spaces')->put($finalPath, $data, 'public');
                        // 4. obtener la URL
                        $url = Storage::disk('do_spaces')->url($finalPath);
                        Entorno::updateOrCreate(
                            [ 'nombre' => $variable ],
                            [ 'valor' =>  $url ]
                        );
                    }
                    continue;
                }
                if ($variable == 'qr_facturas') {
                    if ($request->get('qr_facturas')) {
                        $base64Image = $request->get('qr_facturas');
                        // 1. Extraer el tipo de imagen y decodificar
                        preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type);
                        $data = substr($base64Image, strpos($base64Image, ',') + 1);
    
                        $imageType = $type[1];
                        $data = base64_decode($data);
                        // 2. Generar un nombre único para la imagen
                        $finalPath = 'maximo/empresas/'.request()->user()->id_empresa.'/imagenes/'.uniqid().'.'.$imageType;
                        // 3. Guardar la imagen en DigitalOcean Spaces
                        Storage::disk('do_spaces')->put($finalPath, $data, 'public');
                        // 4. obtener la URL
                        $url = Storage::disk('do_spaces')->url($finalPath);
                        Entorno::updateOrCreate(
                            [ 'nombre' => $variable ],
                            [ 'valor' =>  $url ]
                        );
                    }
                    continue;
                }
                if ($request->get($variable) || $request->get($variable) == '0') {
                    Entorno::updateOrCreate(
                        [ 'nombre' => $variable ],
                        [ 'valor' => $request->get($variable) ]
                    );
                }
                if ($variable == 'dias_pronto_pago') {
                    ConceptoFacturacion::whereNotNull('id')
                        ->update(['dias_pronto_pago' => $request->get($variable)]);
                }
                if ($variable == 'terminos_condiciones') {
                    $existe = TerminosCondiciones::where('content', $request->get($variable))->count();
                    if (!$existe) {
                        TerminosCondiciones::create([
                            'content' => $request->get($variable),
                            'created_by' => request()->user()->id,
                            'updated_by' => request()->user()->id
                        ]);
                    }
                }
            }

            DB::connection('max')->commit();

            return response()->json([
                'success'=>	true,
                'data' => [],
                'message'=> 'Entorno actualizado con exito!'
            ]);
                
        } catch (Exception $e) {
            DB::connection('max')->rollback();
            return response()->json([
                "success"=>false,
                'data' => [],
                "message"=>$e->getMessage()
            ], 422);
        }
    }
    /** Diseños y tamaños que se pueden elegir en Entorno > Cuenta de cobro. */
    const DISENOS_PDF = ["facturacion.facturaciones", "facturacion.facturaciones_v2"];
    const LETRAS_PDF = ["1", "1.15", "1.3", "1.45"];

    /**
     * Cuenta de cobro de ejemplo para ver el diseño y el tamaño de letra antes de guardar.
     * Usa los datos reales de la copropiedad; el propietario y los valores son inventados.
     */
    public function ejemploPdf(Request $request)
    {
        $diseno = in_array($request->get("diseno"), self::DISENOS_PDF, true)
            ? $request->get("diseno")
            : (Entorno::where("nombre", "desing_factura_pdf")->value("valor") ?: "facturacion.facturaciones");
        $letra = in_array((string) $request->get("letra"), self::LETRAS_PDF, true) ? (float) $request->get("letra") : 1.15;

        $empresa = Empresa::where("token_db_maximo", $request->user()["has_empresa"])->first();
        $texto1 = $request->has("texto1") ? (string) $request->get("texto1") : (string) Entorno::where("nombre", "factura_texto1")->value("valor");
        $texto2 = $request->has("texto2") ? (string) $request->get("texto2") : (string) Entorno::where("nombre", "factura_texto2")->value("valor");
        $dias = (int) (Entorno::where("nombre", "dias_pronto_pago")->value("valor") ?: 10);

        $hoy = Carbon::now();
        $inicioMes = $hoy->copy()->startOfMonth();
        $referencia = $inicioMes->format("Y-m");
        $cuentas = [
            (object) ["concepto" => "ADMINISTRACIÓN", "documento_referencia" => $referencia, "saldo_anterior" => 0, "total_facturas" => 285000, "total_abono" => 0, "saldo_final" => 285000],
            (object) ["concepto" => "FONDO DE IMPREVISTOS", "documento_referencia" => $referencia, "saldo_anterior" => 0, "total_facturas" => 15000, "total_abono" => 0, "saldo_final" => 15000],
            (object) ["concepto" => "PARQUEADERO", "documento_referencia" => $referencia, "saldo_anterior" => 0, "total_facturas" => 40000, "total_abono" => 0, "saldo_final" => 40000],
        ];
        $meses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

        $data = [
            "empresa" => $empresa,
            "nit" => (object) [
                "nombre_nit" => "PROPIETARIO DE EJEMPLO",
                "telefono" => "300 000 0000",
                "email" => "propietario@ejemplo.com",
                "direccion" => "Torre 1 Apto 101",
                "tipo_documento" => "CC",
                "numero_documento" => "1.000.000.000",
                "ciudad" => "",
                "apartamentos" => "T1-101",
            ],
            "cuentas" => $cuentas,
            "totales" => (object) [
                "saldo_anterior" => 0,
                "total_facturas" => 340000,
                "total_abono" => 0,
                "total_anticipos" => 0,
                "anticipos_disponibles" => 0,
                "descuento" => 17000,
                "consecutivo" => "0001",
                "fecha_manual" => $inicioMes->format("Y-m-d"),
                "fecha_plazo" => $inicioMes->copy()->endOfMonth()->format("Y-m-d"),
                "fecha_texto" => $meses[$inicioMes->month - 1] . " - " . $inicioMes->year,
                "saldo_final" => 340000,
            ],
            "texto_1" => $texto1,
            "texto_2" => $texto2,
            "pronto_pago" => true,
            // "descuento" es el total con descuento, como lo arma FacturacionPdf
            "descuentos" => [
                $hoy->format("Ym") . $dias => [
                    "fecha_limite" => $inicioMes->copy()->day(min($dias, $inicioMes->daysInMonth))->format("Y-m-d"),
                    "descuento" => 323000,
                ],
            ],
            "qrFactura" => Entorno::where("nombre", "qr_facturas")->value("valor"),
            "escala_letra" => $letra,
            "fecha_pdf" => $hoy->format("Y-m-d H:i:s"),
            "usuario" => $request->user()->username,
        ];

        return app("dompdf.wrapper")
            ->loadView("pdf." . $diseno, $data)
            ->setPaper("A4", "landscape")
            ->stream("cuenta_de_cobro_ejemplo.pdf");
    }
}
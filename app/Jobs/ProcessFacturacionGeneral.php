<?php

namespace App\Jobs;

use DB;
use Config;
use Exception;
use Carbon\Carbon;
use App\Helpers\helpers;
use App\Helpers\Extracto;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use App\Events\PrivateMessageEvent;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Helpers\PortafolioERP\FacturacionERP;
use App\Helpers\PortafolioERP\EliminarFactura;
//MODELS
use App\Models\Sistema\Entorno;
use App\Models\Empresa\Empresa;
use App\Models\Sistema\Inmueble;
use App\Models\Sistema\InmuebleNit;
use App\Models\Sistema\Facturacion;
use App\Models\Sistema\CuotasMultas;
use App\Models\Sistema\FacturacionDetalle;
use App\Models\Sistema\ConceptoFacturacion;

use App\Models\Portafolio\Nits;
use App\Models\Portafolio\PlanCuentas;
use App\Models\Portafolio\CentroCostos;
use App\Models\Portafolio\DocumentosGeneral;

class ProcessFacturacionGeneral implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800;
    public $tries = 1;
    // public $queue = 'facturacion';

    public $id_usuario = null;
    public $empresa = null;
	public $id_empresa = null;
    public $id_cuenta_intereses = null;
    public $id_cuenta_anticipos = null;
    public $id_cuenta_ingreso_intereses = null;
    public $id_cuenta_descuento_pronto_pago = null;
    public $porcentaje_intereses_mora = null;
    public $id_comprobante_ventas = null;
    public $id_comprobante_notas = null;
    public $periodo_facturacion = null;
    public $id_cuenta_ingreso = null;
    public $id_centro_costos = null;
    public $documento_referencia_agrupado = 0;
    public $inicioMes = null;
    public $finMes = null;
    public $total_facturados = null;
    public $dataGeneral = null;
    public $redondeoIntereses = null;
    public $redondeoProntoPago = null;
    public $countIntereses = 0;
    public $saldoBase = 0;
    public $facturas = [];
    public $notificacionesGeneradas = 0;
    public $totalNotificaciones = 0;
    public $prontoPago = false;
    public $descuentoParcial = false;
    public $extractosAgrupados = [];
    public $descuentosProntoPago = null;

    /**
     * Create a new job instance.
	 * 
	 * @return void
     */
    public function __construct($id_usuario, $id_empresa)
    {
        $this->id_usuario = $id_usuario;
        $this->id_empresa = $id_empresa;
        $this->empresa = Empresa::find($id_empresa);
        $this->id_centro_costos = CentroCostos::first()->id;
        $this->id_cuenta_ingreso = Entorno::where('nombre', 'id_cuenta_ingreso')->first()->valor;
        $this->periodo_facturacion = Entorno::where('nombre', 'periodo_facturacion')->first()->valor;
        $this->id_cuenta_intereses = Entorno::where('nombre', 'id_cuenta_intereses')->first()->valor;
        $this->id_cuenta_anticipos = Entorno::where('nombre', 'id_cuenta_anticipos')->first()->valor;
        $this->id_comprobante_ventas = Entorno::where('nombre', 'id_comprobante_ventas')->first()->valor;
        $this->id_comprobante_notas = Entorno::where('nombre', 'id_comprobante_notas')->first()->valor;
        $this->id_cuenta_ingreso_intereses = Entorno::where('nombre', 'id_cuenta_ingreso_intereses')->first()->valor;
        $this->porcentaje_intereses_mora = Entorno::where('nombre', 'porcentaje_intereses_mora')->first()->valor;
        $this->inicioMes = date('Y-m', strtotime($this->periodo_facturacion));
        $this->finMes = date('Y-m-t', strtotime($this->periodo_facturacion));
        $this->redondeoIntereses = Entorno::where('nombre', 'redondeo_intereses')->first();
        $this->redondeoIntereses = $this->redondeoIntereses ? floatval($this->redondeoIntereses->valor) : 0;
        $this->redondeoProntoPago = Entorno::where('nombre', 'redondeo_pronto_pago')->first();
        $this->redondeoProntoPago = $this->redondeoProntoPago ? floatval($this->redondeoProntoPago->valor) : 0;
        $this->id_cuenta_descuento_pronto_pago = Entorno::where('nombre', 'id_cuenta_descuento_pronto_pago')->first();
        $this->id_cuenta_descuento_pronto_pago = $this->id_cuenta_descuento_pronto_pago ? $this->id_cuenta_descuento_pronto_pago->valor : 0;
        $this->id_cuenta_cobrar_pronto_pago = Entorno::where('nombre', 'id_cuenta_cobrar_pronto_pago')->first();
        $this->id_cuenta_cobrar_pronto_pago = $this->id_cuenta_cobrar_pronto_pago ? $this->id_cuenta_cobrar_pronto_pago->valor : 0;
        $this->descuentoParcial = Entorno::where('nombre', 'descuento_pago_parcial')->first();
        $this->descuentoParcial = $this->descuentoParcial ? $this->descuentoParcial->valor : 0;
        $this->documento_referencia_agrupado = Entorno::where('nombre', 'documento_referencia_agrupado')->first();
        $this->documento_referencia_agrupado = $this->documento_referencia_agrupado ? $this->documento_referencia_agrupado->valor : 0;
        $this->total_facturados = 0;
        $this->dataGeneral = [
            'valor' => 0,
            'valor_anticipos' => 0,
            'count_intereses' => 0,
            'inmuebles' => [],
            'extras' => [
                'intereses' => (object)[
                    'items' => 0,
                    'id_concepto_facturacion' => 'intereses',
                    'valor_causado' => 0
                ]]
        ];
    }

    /**
     * Execute the job.
	 * 
	 * @return string
     */
    public function handle()
    {
        copyDBConnection('max', 'max');
        setDBInConnection('max', $this->empresa->token_db_maximo);

        copyDBConnection('sam', 'sam');
        setDBInConnection('sam', $this->empresa->token_db_portafolio);

        try {
            
            $query = $this->getInmueblesNitsQuery();
            $query->unionAll($this->getCuotasMultasNitsQuery(date('Y-m', strtotime($this->periodo_facturacion))));

            DB::connection('max')
                ->table(DB::raw("({$query->toSql()}) AS nits"))
                ->mergeBindings($query)
                ->select(
                    'id_nit'
                )
                ->groupByRaw('id_nit')
                ->orderByRaw('id_nit')
                ->chunk(233, function ($nits) {
                    $nits->each(function ($nit) {
                        $this->countIntereses = 0;
                        
                        $inmueblesFacturar = $this->inmueblesNitFacturar($nit->id_nit, $this->periodo_facturacion.'-01');
                        $cuotasMultasFacturarCxC = $this->extrasNitFacturarCxC($nit->id_nit, $this->periodo_facturacion);
                        $cuotasMultasFacturarCxP = $this->extrasNitFacturarCxP($nit->id_nit, $this->periodo_facturacion);

                        $factura = Facturacion::create([//CABEZA DE FACTURA
                            'id_comprobante' => $this->id_comprobante_ventas,
                            'id_nit' => $nit->id_nit,
                            'fecha_manual' => $this->inicioMes.'-01',
                            'token_factura' => $this->generateTokenDocumento(),
                            'valor' => 0,
                            'created_by' => $this->id_usuario,
                            'updated_by' => $this->id_usuario,
                        ]);
                        
                        $valoresExtra = 0;
                        $valoresAdmon = 0;
                        $totalInmuebles = 0;
                        $totalCuotasCxC = 0;
                        $totalCuotasCxP = 0;
                        $valoresIntereses = 0;

                        //COBRAR INTERESES
                        $extractos = (new Extracto(//TRAER CUENTAS POR COBRAR
                            $factura->id_nit,
                            [3],
                            null,
                            $this->periodo_facturacion
                        ))->actual()->get();

                        //AGRUPAMOS 
                        $this->extractosAgrupados = [];
                        foreach ($extractos as $extracto) {
                            $extracto = (object)$extracto;
                            if ($extracto->saldo > 0) {
                                if (!$this->cobrarIntereses($extracto->id_cuenta)) continue;
                                $this->countIntereses++;
                                if (array_key_exists($extracto->id_cuenta, $this->extractosAgrupados)) {
                                    $this->extractosAgrupados[$extracto->id_cuenta]->total_abono+= $extracto->total_abono;
                                    $this->extractosAgrupados[$extracto->id_cuenta]->total_facturas+= $extracto->total_facturas;
                                    $this->extractosAgrupados[$extracto->id_cuenta]->saldo+= $extracto->saldo;
                                } else {
                                    $conceptoFacturacion = ConceptoFacturacion::where('id_cuenta_cobrar', $extracto->id_cuenta)->first();

                                    $fechaDeuda = Carbon::parse($extracto->fecha_manual);
                                    $fechaBase = Carbon::parse($this->inicioMes.'-01');
                                    $diasCobrarIntereses = $conceptoFacturacion->dias_generar_intereses;

                                    $diasTranscurridos = $fechaDeuda->diffInDays($fechaBase);

                                    $aplicaInteres = is_null($diasCobrarIntereses) 
                                        || $diasTranscurridos >= $diasCobrarIntereses;

                                    if (!$aplicaInteres) continue; 

                                    $this->extractosAgrupados[$extracto->id_cuenta] = (object)[
                                        'id_nit' => $extracto->id_nit,
                                        'concepto' => $extracto->concepto,
                                        'total_abono' => $extracto->total_abono,
                                        'total_facturas' => $extracto->total_facturas,
                                        'documento_referencia' => $extracto->documento_referencia,
                                        'saldo' => $extracto->saldo,
                                        'fecha_manual' => $extracto->fecha_manual,
                                        'dias_generar_intereses' => $conceptoFacturacion->dias_generar_intereses,
                                        'valor_fijo_intereses' => $conceptoFacturacion->valor_fijo_intereses
                                    ];
                                }
                            }
                        }

                        $primerInmueble = count($inmueblesFacturar) ? $inmueblesFacturar[0] : false;
                        [$valores, $detalleFacturasInteres] = $this->generarFacturaInmuebleIntereses($factura, $primerInmueble);
                        $valoresIntereses+= $valores;

                        if ($valoresIntereses) {
                            $this->dataGeneral['extras']['intereses']->items+= 1;
                            $this->dataGeneral['extras']['intereses']->valor_causado+= $valoresIntereses;
                        };
                        
                        //TRAER ANTICIPOS
                        $anticiposNit = $this->totalAnticipos($factura->id_nit, $this->id_empresa);
                        $anticiposDisponibles = $anticiposNit;

                        //RECORREMOS CUOTAS Y MULTAS CXP
                        foreach ($cuotasMultasFacturarCxP as $cuotaMultaFactura) {

                            if (count($cuotasMultasFacturarCxP) > 1) $totalCuotasCxP++;

                            if (array_key_exists($cuotaMultaFactura->id_concepto_facturacion, $this->dataGeneral['extras'])) {
                                $this->dataGeneral['extras'][$cuotaMultaFactura->id_concepto_facturacion]->items+= 1;
                                $this->dataGeneral['extras'][$cuotaMultaFactura->id_concepto_facturacion]->valor_causado+= $cuotaMultaFactura->valor_total;
                            } else {
                                $this->dataGeneral['extras'][$cuotaMultaFactura->id_concepto_facturacion] = (object)[
                                    'items' => 1,
                                    'id_concepto_facturacion' => $cuotaMultaFactura->id_concepto_facturacion,
                                    'valor_causado' => $cuotaMultaFactura->valor_total
                                ];
                            }
                            $valoresExtra+= $cuotaMultaFactura->valor_total;
                            $anticiposDisponibles+= $cuotaMultaFactura->valor_total;
                            $documentoReferencia = $this->generarFacturaCuotaMulta($factura, $cuotaMultaFactura, $totalCuotasCxP);

                            $this->facturas[] = (object)[
                                'documento_referencia' => $documentoReferencia,
                                'saldo' => floatval($cuotaMultaFactura->valor_total)
                            ];
                        }

                        $this->prontoPago = $this->calcularTotalDeuda($inmueblesFacturar, $cuotasMultasFacturarCxC, $anticiposDisponibles, $valoresIntereses);
                        
                        if ($anticiposDisponibles > 0 && $valoresIntereses) {
                            $anticiposDisponibles = $this->generarCruceIntereses($factura, $detalleFacturasInteres, $anticiposDisponibles);
                        }
                        
                        //RECORREMOS CUOTAS Y MULTAS CXC
                        foreach ($cuotasMultasFacturarCxC as $cuotaMultaFactura) {
                            if (count($cuotasMultasFacturarCxC) > 1) $totalCuotasCxC++;

                            if (array_key_exists($cuotaMultaFactura->id_concepto_facturacion, $this->dataGeneral['extras'])) {
                                $this->dataGeneral['extras'][$cuotaMultaFactura->id_concepto_facturacion]->items+= 1;
                                $this->dataGeneral['extras'][$cuotaMultaFactura->id_concepto_facturacion]->valor_causado+= $cuotaMultaFactura->valor_total;
                            } else {
                                $this->dataGeneral['extras'][$cuotaMultaFactura->id_concepto_facturacion] = (object)[
                                    'items' => 1,
                                    'id_concepto_facturacion' => $cuotaMultaFactura->id_concepto_facturacion,
                                    'valor_causado' => $cuotaMultaFactura->valor_total
                                ];
                            }
                            $valoresExtra+= $cuotaMultaFactura->valor_total;
                            $documentoReferencia = $this->generarFacturaCuotaMulta($factura, $cuotaMultaFactura, $totalCuotasCxC);

                            if ($anticiposDisponibles > 0) {
                                $anticiposDisponibles = $this->generarFacturaAnticipos($factura, $cuotaMultaFactura, 0, $anticiposDisponibles, $documentoReferencia, true);
                            }
                        }
                        
                        //RECORREMOS INMUEBLES DEL NIT
                        foreach ($inmueblesFacturar as $inmuebleFactura) {
                            
                            if (count($inmueblesFacturar) > 1) $totalInmuebles++;
                            if (array_key_exists($inmuebleFactura->id_concepto_facturacion, $this->dataGeneral['inmuebles'])) {
                                $this->dataGeneral['inmuebles'][$inmuebleFactura->id_concepto_facturacion]->items+= 1;
                                $this->dataGeneral['inmuebles'][$inmuebleFactura->id_concepto_facturacion]->valor_causado+= $inmuebleFactura->valor_total;
                                
                            } else {
                                $this->dataGeneral['inmuebles'][$inmuebleFactura->id_concepto_facturacion] = (object)[
                                    'items' => 1,
                                    'id_concepto_facturacion' => $inmuebleFactura->id_concepto_facturacion,
                                    'valor_causado' => $inmuebleFactura->valor_total
                                ];
                            }
                            
                            $valoresAdmon+= $inmuebleFactura->valor_total;
                            $documentoReferencia = $this->generarFacturaInmueble($factura, $inmuebleFactura, $totalInmuebles);

                            if ($anticiposDisponibles > 0) {
                                $anticiposDisponibles = $this->generarFacturaAnticipos($factura, $inmuebleFactura, $totalInmuebles, $anticiposDisponibles, $documentoReferencia);
                            }
                        }

                        //EL DESCUENTO RESTANTE LO AGREGAMOS A LOS ANTICIPOS
                        if ($this->prontoPago && $this->descuentosProntoPago->total > 0) {

                            $cuentaAnticipo = PlanCuentas::find($this->id_cuenta_anticipos);

                            $facturaDetalle = FacturacionDetalle::create([
                                'id_factura' => $factura->id,
                                'id_nit' => $factura->id_nit,
                                'id_concepto_facturacion' => null,
                                'id_cuenta_por_cobrar' => $this->id_cuenta_anticipos,
                                'id_cuenta_ingreso' => $this->descuentosProntoPago->id_cuenta_gasto,
                                'id_comprobante' => $this->id_comprobante_notas,
                                'id_centro_costos' => $this->id_centro_costos,
                                'fecha_manual' => $this->inicioMes.'-01',
                                'documento_referencia' => $this->inicioMes.'-01',
                                'valor' => $this->descuentosProntoPago->total,
                                'concepto' => 'ANTICIPO AGREGADO DESDE EL FACTURADOR',
                                'naturaleza_opuesta' => false,
                                'created_by' => $this->id_usuario,
                                'updated_by' => $this->id_usuario,
                            ]);
                        }
                        
                        $factura->valor = ($valoresExtra + $valoresAdmon + $valoresIntereses);
                        $factura->valor_admon = $valoresAdmon;
                        $factura->valor_intereses = $valoresIntereses;
                        $factura->count_intereses = $this->countIntereses;
                        $factura->saldo_base = $this->saldoBase;
                        $factura->valor_anticipos = $anticiposNit - $anticiposDisponibles;
                        $factura->valor_cuotas_multas = $valoresExtra;
                        $factura->count_cuotas_multas = count($cuotasMultasFacturarCxC);
                        $factura->save();

                        $this->saldoBase = 0;
                    });
            });

            event(new PrivateMessageEvent("facturacion-rapida-{$this->empresa->token_db_maximo}_{$this->id_usuario}", [
                'tipo' => 'exito',
                'dataGeneral' => $this->dataGeneral,
                'success' =>  true,
                'action' => 3
            ]));

		} catch (Exception $exception) {

			Log::error('ProcessFacturacionGeneral al enviar facturación a PortafolioERP', [
                'message' => $exception->getMessage(),
                'line' => $exception->getLine()
            ]);

            event(new PrivateMessageEvent("facturacion-rapida-{$this->empresa->token_db_maximo}_{$this->id_usuario}", [
                'tipo' => 'error',
                'success' => false,
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'action' => 5
            ]));

            throw $exception;
		}
    }

    private function generarFacturaInmuebleIntereses(Facturacion $factura, $inmuebleFactura)
    {   
        if (!$this->id_cuenta_intereses) return; //VALIDAMOS QUE TENGA CONFIGURADA CUENTA DE INTERESES
        if (!count($this->extractosAgrupados)) return; //VALIDAMOS QUE TENGA CUENTAS POR COBRAR

        $numeroTotalIntereses = 0;
        $valorTotalIntereses = 0;
        $detalleIntereses = [];

        foreach ($this->extractosAgrupados as $extracto) {
            
            $saldo = $extracto->saldo;
            $this->saldoBase += $saldo;
            $numeroTotalIntereses++;
                 
            if (floatval($extracto->valor_fijo_intereses) > 0) {
                $valorTotal = floatval($extracto->valor_fijo_intereses);
            } else {
                $valorTotal = $saldo * ($this->porcentaje_intereses_mora / 100);
                $valorTotal = $this->roundNumber($valorTotal, $this->redondeoIntereses);
            }

            $valorTotalIntereses += $valorTotal;
               
            //DEFINIR CONCEPTO DE INTERESES
            $concepto = $extracto->concepto;
            $validateConcepto = explode('INTERESES ', $concepto );
            if (count($validateConcepto) > 1) $concepto = explode(' -', $validateConcepto[1])[0];

            $data = [
                'id_factura' => $factura->id,
                'id_nit' => $factura->id_nit,
                'id_concepto_facturacion' => null,
                'id_cuenta_por_cobrar' => $this->id_cuenta_intereses,
                'id_cuenta_ingreso' => $this->id_cuenta_ingreso_intereses,
                'id_comprobante' => $this->id_comprobante_ventas,
                'id_centro_costos' => $inmuebleFactura?->id_centro_costos ?: $this->id_centro_costos,
                'fecha_manual' => $this->inicioMes.'-01',
                'documento_referencia' => $extracto->documento_referencia.'_'.$numeroTotalIntereses,
                'valor' => round($valorTotal),
                'concepto' => 'INTERESES - '.$this->inicioMes.'-01'.' - %'.$this->porcentaje_intereses_mora.' - BASE: '.number_format($saldo),
                'naturaleza_opuesta' => false,
                'created_by' => $this->id_usuario,
                'updated_by' => $this->id_usuario,
            ];

            $facturaDetalle = FacturacionDetalle::create($data);
            array_push($detalleIntereses, $data);

            FacturacionDetalle::where('concepto', $extracto->concepto)
                ->where('id_nit', $extracto->id_nit)
                ->where('fecha_manual', $this->inicioMes.'-01')
                ->update([
                    'saldo' => $saldo
                ]);
        }

        return [$valorTotalIntereses, $detalleIntereses];
    }

    private function generarFacturaInmueble(Facturacion $factura, $inmuebleFactura, $totalInmuebles)
    {
        $documentoReferenciaNumeroInmuebles = $this->generarDocumentoReferencia($inmuebleFactura, $totalInmuebles);
        $coeficiente = $inmuebleFactura->coeficiente ? 'Coef: '.number_format($inmuebleFactura->coeficiente, 2, '.', '') : null;

        $facturaDetalle = FacturacionDetalle::create([
            'id_factura' => $factura->id,
            'id_nit' => $inmuebleFactura->id_nit,
            'id_concepto_facturacion' => $inmuebleFactura->id_concepto_facturacion,
            'id_cuenta_por_cobrar' => $inmuebleFactura->id_cuenta_cobrar,
            'id_cuenta_ingreso' => $inmuebleFactura->id_cuenta_ingreso,
            'id_comprobante' => $this->id_comprobante_ventas,
            'id_centro_costos' => $inmuebleFactura?->id_centro_costos ?: $this->id_centro_costos,
            'fecha_manual' => $this->inicioMes.'-01',
            'documento_referencia' => $documentoReferenciaNumeroInmuebles,
            'valor' => round($inmuebleFactura->valor_total),
            'concepto' => "{$inmuebleFactura->nombre_concepto} {$inmuebleFactura->nombre_zona} {$inmuebleFactura->nombre} {$coeficiente}",
            'naturaleza_opuesta' => false,
            'created_by' => $this->id_usuario,
            'updated_by' => $this->id_usuario,
            
        ]);
        return $documentoReferenciaNumeroInmuebles;
    }

    private function generarFacturaAnticipos(Facturacion $factura, $inmuebleFactura, $totalInmuebles, $totalAnticipos, $documentoReferencia, $isCuotaMulta = false)
    {
        $totalAnticipar = 0;
        $totalDescuento = 0;

        if ($totalAnticipos >= $inmuebleFactura->valor_total) {
            $totalAnticipar = $inmuebleFactura->valor_total;
            $totalAnticipos-= $inmuebleFactura->valor_total;
        } else {
            $totalAnticipar = $totalAnticipos;
            $totalAnticipos = 0;
        }

        //CALCULAR VALOR DE DESCUENTO PRONTO PAGO
        if ($this->prontoPago //ES VALIDO PARA PRONTO PAGO
            && $this->descuentosProntoPago->total > 0
            && $inmuebleFactura->pronto_pago
            && $inmuebleFactura->porcentaje_pronto_pago) { // TENEMOS DESCUENTOS DISPONIBLES PARA USAR

            $totalDescuento = $inmuebleFactura->valor_total > $this->descuentosProntoPago->total ? $this->descuentosProntoPago->total : $inmuebleFactura->valor_total;
            $totalAnticipar = $totalAnticipar - $totalDescuento < 0 ? 0 : $totalAnticipar - $totalDescuento;
        }

        //AGREGAR PRONTO PAGO
        if ($totalDescuento
            && $inmuebleFactura->pronto_pago //EL INMUEBLE TIENE DESCUENTO
            && !$this->tieneProntoPago($inmuebleFactura->id_nit)) {
            
            $concepto = 'PRONTO PAGO '.$inmuebleFactura->porcentaje_pronto_pago.'% BASE '. number_format($this->descuentosProntoPago->base).' '.$inmuebleFactura->nombre_concepto.' '.$inmuebleFactura->nombre;
            if (floatval($inmuebleFactura->valor_fijo_pronto_pago) > 0) {
                $concepto = 'PRONTO PAGO VALOR FIJO '.$inmuebleFactura->nombre_concepto.' '.$inmuebleFactura->nombre;
            }

            //AGREGAR CUENTA DE GASTO UNA UNICA VEZ
            if (!$this->descuentosProntoPago->usado) {
                $this->descuentosProntoPago->usado = true;

                $facturaDetalle = FacturacionDetalle::create([
                    'id_factura' => $factura->id,
                    'id_nit' => $inmuebleFactura->id_nit,
                    'id_concepto_facturacion' => null,
                    'id_cuenta_por_cobrar' => $inmuebleFactura->id_cuenta_gasto,
                    'id_cuenta_ingreso' => null,
                    'id_comprobante' => $this->id_comprobante_notas,
                    'id_centro_costos' => $inmuebleFactura?->id_centro_costos ?: $this->id_centro_costos,
                    'fecha_manual' => $this->inicioMes.'-01',
                    'documento_referencia' => $documentoReferencia,
                    'valor' => $this->descuentosProntoPago->total,
                    'concepto' => $concepto,
                    'naturaleza_opuesta' => true,
                    'created_by' => $this->id_usuario,
                    'updated_by' => $this->id_usuario,
                ]);
            }

            //CRUZAR PRONTO PAGO
            $facturaDetalle = FacturacionDetalle::create([
                'id_factura' => $factura->id,
                'id_nit' => $inmuebleFactura->id_nit,
                'id_concepto_facturacion' => null,
                'id_cuenta_por_cobrar' => null,
                'id_cuenta_ingreso' => $inmuebleFactura->id_cuenta_cobrar,
                'id_comprobante' => $this->id_comprobante_notas,
                'id_centro_costos' => $inmuebleFactura?->id_centro_costos ?: $this->id_centro_costos,
                'fecha_manual' => $this->inicioMes.'-01',
                'documento_referencia' => $documentoReferencia,
                'valor' => $totalDescuento,
                'concepto' => $concepto,
                'naturaleza_opuesta' => true,
                'created_by' => $this->id_usuario,
                'updated_by' => $this->id_usuario,
            ]);
            $this->descuentosProntoPago->total-= $totalDescuento;
        }

        $documentoReferenciaNumeroInmuebles = $totalInmuebles ? '_'.$totalInmuebles : '';

        foreach ($this->facturas as $key => $facturacxp) {

            if ($totalAnticipar <= 0) continue;
            $totalCruce = $totalAnticipar >= $facturacxp->saldo ? $facturacxp->saldo : $totalAnticipar;

            $facturaDetalle = FacturacionDetalle::create([
                'id_factura' => $factura->id,
                'id_nit' => $inmuebleFactura->id_nit,
                'id_concepto_facturacion' => null,
                'id_cuenta_por_cobrar' => $this->id_cuenta_anticipos,
                'id_cuenta_ingreso' => $inmuebleFactura->id_cuenta_cobrar,
                'id_comprobante' => $this->id_comprobante_notas,
                'id_centro_costos' => $this->id_centro_costos,
                'fecha_manual' => $this->inicioMes.'-01',
                'documento_referencia' => $documentoReferencia,
                'documento_referencia_anticipo' => $facturacxp->documento_referencia,
                'valor' => round($totalCruce),
                'concepto' => 'CRUCE ANTICIPOS '.$inmuebleFactura->nombre_concepto.' '.$inmuebleFactura->nombre,
                'naturaleza_opuesta' => true,
                'created_by' => $this->id_usuario,
                'updated_by' => $this->id_usuario,
            ]);
            $totalAnticipar-= $totalCruce;
            $this->facturas[$key]->saldo-= $totalCruce;
        }

        foreach ($this->facturas as $key => $facturacxp) {
            if ($facturacxp->saldo <= 0) unset($this->facturas[$key]);
        }

        return $totalAnticipos;
    }

    private function tieneProntoPago($id_nit)
    {
        return DocumentosGeneral::where('id_nit', $id_nit)
            ->where('id_cuenta', $this->id_cuenta_descuento_pronto_pago)
            ->where('fecha_manual', 'LIKE', $this->inicioMes.'%')
            ->exists();
    }

    private function generarCruceIntereses (Facturacion $factura, $detalleFacturas, $totalAnticipos)
    {
        foreach ($detalleFacturas as $detalleFactura) {
            if ($totalAnticipos <= 0) continue;
            $detalleFactura = (object)$detalleFactura;
            $totalAnticipar = 0;
            if ($totalAnticipos >= $detalleFactura->valor) {
                $totalAnticipar = $detalleFactura->valor;
                $totalAnticipos-= $detalleFactura->valor;
            } else {
                $totalAnticipar = $totalAnticipos;
                $totalAnticipos = 0;
            }
            
            foreach ($this->facturas as $key => $facturacxp) {
                if ($totalAnticipar <= 0) continue;

                $totalCruce = $totalAnticipar >= $facturacxp->saldo ? $facturacxp->saldo : $totalAnticipar;
                
                $facturaDetalle = FacturacionDetalle::create([
                    'id_factura' => $factura->id,
                    'id_nit' => $detalleFactura->id_nit,
                    'id_concepto_facturacion' => null,
                    'id_cuenta_por_cobrar' => $this->id_cuenta_anticipos,
                    'id_cuenta_ingreso' => $detalleFactura->id_cuenta_por_cobrar,
                    'id_comprobante' => $this->id_comprobante_notas,
                    'id_centro_costos' => $this->id_centro_costos,
                    'fecha_manual' => $this->inicioMes.'-01',
                    'documento_referencia' => $detalleFactura->documento_referencia,
                    'documento_referencia_anticipo' => $facturacxp->documento_referencia,
                    'valor' => round($totalCruce),
                    'concepto' => 'CRUCE ANTICIPOS '.$detalleFactura->concepto,
                    'naturaleza_opuesta' => true,
                    'created_by' => $this->id_usuario,
                    'updated_by' => $this->id_usuario,
                ]);
                $totalAnticipar-= $totalCruce;
                $this->facturas[$key]->saldo-= $totalCruce;
            }
    
            foreach ($this->facturas as $key => $facturacxp) {
                if ($facturacxp->saldo <= 0) unset($this->facturas[$key]);
            }
        }
        return $totalAnticipos;
    }

    private function getInmueblesNitsQuery()
    {
        return DB::connection('max')->table('inmueble_nits AS IN')
            ->select(
                'IN.id_nit'
            )
            // ->where('IN.id_nit', 1)
            ->whereRaw('CAST(valor_total AS DECIMAL) > 0');
    }

    private function getCuotasMultasNitsQuery($fecha_facturar)
    {
        return DB::connection('max')->table('cuotas_multas AS CM')
            ->select(
                'CM.id_nit'
            )
            // ->where('CM.id_nit', 1)
            ->where("CM.fecha_inicio", '<=', $fecha_facturar)
            ->where("CM.fecha_fin", '>=', $fecha_facturar);
    }

    private function generateTokenDocumento()
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < 64; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }

        return $randomString;
    }

    private function generarFacturaCuotaMulta(Facturacion $factura, $cuotaMultaFactura, $totalCuota)
    {
        $documentoReferenciaCuotaMulta = $this->generarDocumentoReferenciaCuotaMulta($cuotaMultaFactura->id_inmueble, $totalCuota);

        $facturaDetalle = FacturacionDetalle::create([
            'id_factura' => $factura->id,
            'id_nit' => $cuotaMultaFactura->id_nit,
            'id_concepto_facturacion' => $cuotaMultaFactura->id_concepto_facturacion,
            'id_cuenta_por_cobrar' => $cuotaMultaFactura->id_cuenta_cobrar,
            'id_cuenta_ingreso' => $cuotaMultaFactura->id_cuenta_ingreso,
            'id_comprobante' => $this->id_comprobante_ventas,
            'id_centro_costos' => $cuotaMultaFactura?->id_centro_costos ?: $this->id_centro_costos,
            'fecha_manual' => $this->inicioMes.'-01',
            'documento_referencia' => $documentoReferenciaCuotaMulta,
            'valor' => round($cuotaMultaFactura->valor_total),
            'concepto' => $cuotaMultaFactura->nombre_concepto.' '.$cuotaMultaFactura->observacion,
            'naturaleza_opuesta' => false,
            'created_by' => $this->id_usuario,
            'updated_by' => $this->id_usuario,
        ]);
        return $documentoReferenciaCuotaMulta;
    }

    private function totalAnticipos($id_nit, $id_empresa)
    {
        $extractos = (new Extracto(//TRAER CUENTAS POR COBRAR
            $id_nit,
            [4,8]
        ))->actual()->get();

        // Siempre se limpia: si no, un nit sin anticipos cruzaba los del nit anterior
        $this->facturas = [];
        if (!count($extractos)) return 0;

        $totalAnticipos = 0;
        
        foreach ($extractos as $extracto) {
            $extracto = (object)$extracto;
            $this->facturas[] = (object)[
                'documento_referencia' => $extracto->documento_referencia,
                'saldo' => floatval($extracto->saldo)
            ];
            $totalAnticipos+= floatval($extracto->saldo);
        }

        return $totalAnticipos;
    }

    private function notificarTotalFacturado()
    {
        $this->notificacionesGeneradas++;
        event(new PrivateMessageEvent("facturacion-rapida-{$this->empresa->token_db_maximo}_{$this->id_usuario}", [
            'tipo' => 'exito',
            'dataGeneral' => $this->dataGeneral,
            'porcentaje' => ($this->notificacionesGeneradas / $this->totalNotificaciones) * 100,
            'autoclose' => false
        ]));
        $this->total_facturados = 0;
        $this->dataGeneral = [
            'valor' => 0,
            'valor_anticipos' => 0,
            'count_intereses' => 0,
            'inmuebles' => [],
            'extras' => []
        ];
    }

    private function cobrarIntereses ($id_cuenta)
    {
        $existecuenta = ConceptoFacturacion::where('id_cuenta_cobrar', $id_cuenta)
            ->where('intereses', 1);

        return $existecuenta->count() ? true : false;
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

    private function inmueblesNitFacturar($id_nit, $periodo_facturacion)
    {
        $validar_fecha_entrega_causacion = Entorno::where('nombre', 'validar_fecha_entrega_causacion')->first();
        $validar_fecha_entrega_causacion = $validar_fecha_entrega_causacion ? intval($validar_fecha_entrega_causacion->valor) : 0;

        return DB::connection('max')->table('inmueble_nits')->select(
                'inmueble_nits.id_nit',
                'inmueble_nits.id_inmueble',
                'inmueble_nits.valor_total',
                'INM.nombre',
                'INM.id_concepto_facturacion',
                'INM.coeficiente',
                'CFA.nombre_concepto',
                'CFA.id_nit_cuenta_ingreso',
                'CFA.id_cuenta_cobrar',
                'CFA.id_cuenta_ingreso',
                'CFA.id_cuenta_interes',
                'CFA.intereses',
                'CFA.pronto_pago',
                'CFA.pronto_pago_morosos',
                'CFA.id_cuenta_gasto',
                'CFA.id_cuenta_anticipo',
                'CFA.porcentaje_pronto_pago',
                'CFA.dias_generar_intereses',
                'CFA.valor_fijo_intereses',
                'CFA.valor_fijo_pronto_pago',
                'ZO.id_centro_costos',
                'ZO.nombre AS nombre_zona',
                'ZO.nombre AS nombre_zona',
                DB::raw("CONCAT(INM.nombre, '-', ZO.nombre) as documento_referencia_group")
            )
            ->leftJoin('inmuebles AS INM', 'inmueble_nits.id_inmueble', 'INM.id')
            ->leftJoin('zonas AS ZO', 'INM.id_zona', 'ZO.id')
            ->leftJoin('concepto_facturacions AS CFA', 'INM.id_concepto_facturacion', 'CFA.id')
            ->where('inmueble_nits.id_nit', $id_nit)
            ->when($validar_fecha_entrega_causacion ? true : false, function ($query) use ($periodo_facturacion) {
				$query->where(function ($subQuery) use ($periodo_facturacion) {
                    $subQuery->where('INM.fecha_entrega', '<', $periodo_facturacion)
                             ->orWhereNull('INM.fecha_entrega');
                });
			}) 
            ->get()->toArray();
    }

    private function extrasNitFacturarCxC($id_nit, $periodo_facturacion)
    {
        $fecha_facturar = date('Y-m', strtotime($periodo_facturacion));
        $data = CuotasMultas::with('nit', 'concepto.cuenta_ingreso.tipos_cuenta', 'inmueble.zona')
            ->where('id_nit', $id_nit)
            ->where("fecha_inicio", '<=', $fecha_facturar)
            ->where("fecha_fin", '>=', $fecha_facturar)
            ->get();

        $dataArray = [];

        foreach ($data as $cuotaMulta) {
            // Verificar que la relación 'concepto' exista
            if (!$cuotaMulta->relationLoaded('concepto') || !$cuotaMulta->concepto) {
                continue;
            }

            $concepto = $cuotaMulta->concepto;
            $inmueble = $cuotaMulta->inmueble;
            $zona = $inmueble ? $inmueble->zona : null;

            $idNit = $concepto->id_nit_cuenta_ingreso ?: $cuotaMulta->id_nit;

            // Obtener tipo de cuenta de la relación cuenta_ingreso -> tipos_cuenta
            $tipoCuenta = 3; // valor por defecto
            if ($concepto->cuenta_ingreso && $concepto->cuenta_ingreso->tipos_cuenta->isNotEmpty()) {
                $tipoCuenta = $concepto->cuenta_ingreso->tipos_cuenta->first()->id_tipo_cuenta;
            }

            if ($tipoCuenta != 4 && $tipoCuenta != 8) {
                $dataArray[] = (object)[
                    'id_nit'                  => $idNit,
                    'id_inmueble'             => $cuotaMulta->id_inmueble,
                    'valor_total'             => $cuotaMulta->valor_total,
                    'observacion'             => $cuotaMulta->observacion,
                    'id_concepto_facturacion' => $concepto->id,
                    'nombre'                  => $inmueble ? $inmueble->nombre : '',
                    'nombre_concepto'         => $concepto->nombre_concepto,
                    'id_cuenta_cobrar'        => $concepto->id_cuenta_cobrar,
                    'id_cuenta_ingreso'       => $concepto->id_cuenta_ingreso,
                    'id_cuenta_interes'       => $concepto->id_cuenta_interes,
                    'id_cuenta_gasto'         => $concepto->id_cuenta_gasto,
                    'id_cuenta_anticipo'      => $concepto->id_cuenta_anticipo,
                    'porcentaje_pronto_pago'  => $concepto->porcentaje_pronto_pago,
                    'pronto_pago'             => $concepto->pronto_pago,
                    'pronto_pago_morosos'     => $concepto->pronto_pago_morosos,
                    'intereses'               => $concepto->intereses,
                    'id_centro_costos'        => $zona ? $zona->id_centro_costos : $this->id_centro_costos,
                    'valor_fijo_intereses'    => $concepto->valor_fijo_intereses,
                    'valor_fijo_pronto_pago'  => $concepto->valor_fijo_pronto_pago,
                    'dias_generar_intereses'  => $concepto->dias_generar_intereses,
                ];
            }
        }

        return $dataArray;
    }

    private function extrasNitFacturarCxP($id_nit, $periodo_facturacion)
    {
        $fecha_facturar = date('Y-m', strtotime($periodo_facturacion));
        
        $data = CuotasMultas::with('nit', 'concepto.cuenta_ingreso.tipos_cuenta', 'inmueble.zona')
            ->where('id_nit', $id_nit)
            ->where("fecha_inicio", '<=', $fecha_facturar)
            ->where("fecha_fin", '>=', $fecha_facturar)
            ->get();

        $dataArray = [];

        foreach ($data as $cuotaMulta) {
            // Verificar que la relación 'concepto' exista y no sea nula
            if (!$cuotaMulta->relationLoaded('concepto') || !$cuotaMulta->concepto) {
                continue;
            }

            $concepto = $cuotaMulta->concepto;
            $inmueble = $cuotaMulta->inmueble;
            $zona = $inmueble ? $inmueble->zona : null;

            // Obtener tipo de cuenta de manera segura
            $tipoCuenta = 3; // valor por defecto
            if ($concepto->cuenta_ingreso && $concepto->cuenta_ingreso->tipos_cuenta && $concepto->cuenta_ingreso->tipos_cuenta->isNotEmpty()) {
                $tipoCuenta = $concepto->cuenta_ingreso->tipos_cuenta->first()->id_tipo_cuenta;
            }

            $idNit = $concepto->id_nit_cuenta_ingreso ?: $cuotaMulta->id_nit;

            // Solo para cuentas por pagar (tipo 4 o 8)
            if ($tipoCuenta == 4 || $tipoCuenta == 8) {
                $dataArray[] = (object)[
                    'id_nit'                  => $idNit,
                    'id_inmueble'             => $cuotaMulta->id_inmueble,
                    'valor_total'             => $cuotaMulta->valor_total,
                    'observacion'             => $cuotaMulta->observacion,
                    'id_concepto_facturacion' => $concepto->id,
                    'nombre'                  => $inmueble ? $inmueble->nombre : '',
                    'nombre_concepto'         => $concepto->nombre_concepto,
                    'id_cuenta_cobrar'        => $concepto->id_cuenta_cobrar,
                    'id_cuenta_ingreso'       => $concepto->id_cuenta_ingreso,
                    'id_cuenta_interes'       => $concepto->id_cuenta_interes,
                    'id_cuenta_gasto'         => $concepto->id_cuenta_gasto,
                    'id_cuenta_anticipo'      => $concepto->id_cuenta_anticipo,
                    'porcentaje_pronto_pago'  => $concepto->porcentaje_pronto_pago,
                    'pronto_pago'             => $concepto->pronto_pago,
                    'pronto_pago_morosos'     => $concepto->pronto_pago_morosos,
                    'intereses'               => $concepto->intereses,
                    'valor_fijo_intereses'    => $concepto->valor_fijo_intereses,
                    'valor_fijo_pronto_pago'  => $concepto->valor_fijo_pronto_pago,
                    'dias_generar_intereses'  => $concepto->dias_generar_intereses,
                    'id_centro_costos'        => $zona ? $zona->id_centro_costos : $this->id_centro_costos,
                ];
            }
        }

        return $dataArray;
    }

    private function calcularTotalDeuda($inmueblesFacturar, $cuotasMultasFacturarCxC, $anticiposDisponibles, $valoresIntereses)
    {
        $deudaTotal = 0;
        $this->descuentosProntoPago = (object)[
            'total' => 0,
            'base' => 0,
            'usado' => false,
            'id_cuenta_gasto' => null,
            'detalle' => []
        ];
        
        // Calcular descuentos sin redondears
        foreach ($inmueblesFacturar as $inmueble) {

            $descuento = ($inmueble->pronto_pago || $inmueble->pronto_pago_morosos) && $inmueble->porcentaje_pronto_pago ?
                $inmueble->valor_total * ($inmueble->porcentaje_pronto_pago / 100) :
                0;

            if (floatval($inmueble->valor_fijo_pronto_pago) > 0) $descuento = $inmueble->valor_fijo_pronto_pago;

            $this->descuentosProntoPago->detalle[$inmueble->id_inmueble] = $descuento;
            $this->descuentosProntoPago->base += $inmueble->valor_total;
            $this->descuentosProntoPago->id_cuenta_gasto = $inmueble->id_cuenta_gasto;
            $deudaTotal += $inmueble->valor_total;
        }
        
        foreach ($cuotasMultasFacturarCxC as $multas) {
            $descuento = ($multas->pronto_pago || $multas->pronto_pago_morosos) && $multas->porcentaje_pronto_pago ?
                $multas->valor_total * ($multas->porcentaje_pronto_pago / 100) :
                0;

            if (floatval($multas->valor_fijo_pronto_pago) > 0) $descuento = $multas->valor_fijo_pronto_pago;

            $index = "m{$multas->id_concepto_facturacion}";
            $this->descuentosProntoPago->base += $multas->valor_total;

            // Asegurar que la clave existe antes de sumar
            if (isset($this->descuentosProntoPago->detalle[$index])) {
                $this->descuentosProntoPago->detalle[$index] += $descuento;
            } else {
                $this->descuentosProntoPago->detalle[$index] = $descuento;
            }
            
            $deudaTotal += $multas->valor_total;
        }
        
        // Calcular total sin redondear
        $totalSinRedondear = array_sum($this->descuentosProntoPago->detalle);
        
        // Aplicar redondeo y distribuir la diferencia
        $totalRedondeado = $this->roundNumber($totalSinRedondear, $this->redondeoProntoPago);
        $diferencia = $totalRedondeado - $totalSinRedondear;
        
        // Distribuir la diferencia proporcionalmente entre los items
        if (abs($diferencia) > 0.0001) { // Usar tolerancia para floats
            $this->distribuirDiferencia($diferencia, $totalSinRedondear);
        }
        
        $this->descuentosProntoPago->total = $totalRedondeado;
        $deudaTotal -= $this->descuentosProntoPago->total;
        
        if (!$this->descuentoParcial && $anticiposDisponibles >= $deudaTotal) return true;
        if ($this->descuentoParcial) return true;
        return false;
    }

    private function distribuirDiferencia($diferencia, $totalSinRedondear)
    {
        $numItems = count($this->descuentosProntoPago->detalle);
        $ajusteAcumulado = 0;
        $itemsAjustados = 0;
        
        // Ordenar por valor para distribuir mejor (opcional)
        arsort($this->descuentosProntoPago->detalle);
        
        foreach ($this->descuentosProntoPago->detalle as $id => $valor) {
            $itemsAjustados++;
            
            // Calcular ajuste proporcional
            $proporcion = $valor / $totalSinRedondear;
            $ajusteProporcional = $diferencia * $proporcion;
            
            // Para el último item, ajustar la diferencia acumulada
            if ($itemsAjustados === $numItems) {
                $ajuste = $diferencia - $ajusteAcumulado;
            } else {
                $ajuste = $this->roundNumber($ajusteProporcional, $this->redondeoProntoPago);
                $ajusteAcumulado += $ajuste;
            }
            
            $this->descuentosProntoPago->detalle[$id] += $ajuste;
            $this->descuentosProntoPago->detalle[$id] = $this->roundNumber(
                $this->descuentosProntoPago->detalle[$id], 
                $this->redondeoProntoPago
            );
        }
        
        // Verificar que la suma sea exacta
        $sumaDetalles = array_sum($this->descuentosProntoPago->detalle);
        $this->descuentosProntoPago->total = $sumaDetalles;
    }

    private function generarDocumentoReferencia($inmuebleFactura, $totalInmuebles)
    {
        if ($this->documento_referencia_agrupado == '1') {
            return $inmuebleFactura->documento_referencia_group;
        }
        if ($this->documento_referencia_agrupado == '2') {
            return $inmuebleFactura->nombre.$inmuebleFactura->nombre_zona.'-'.$this->inicioMes;
        }
        if ($this->documento_referencia_agrupado == '3') {
            return $inmuebleFactura->nombre_zona.$inmuebleFactura->nombre.'-'.$this->inicioMes;
        }
        $countItems = $totalInmuebles ? '_'.$totalInmuebles : '';
        return $this->inicioMes.$countItems;
    }

    private function generarDocumentoReferenciaCuotaMulta($id_inmueble, $totalInmuebles)
    {
        $inmuebleFactura = Inmueble::with('zona')->where('id', $id_inmueble)->first();

        if ($this->documento_referencia_agrupado == '1') {
            return "{$inmuebleFactura->nombre}-{$inmuebleFactura->zona->nombre}";
        }
        if ($this->documento_referencia_agrupado == '2') {
            return "{$inmuebleFactura->nombre}{$inmuebleFactura->zona->nombre}-{$this->inicioMes}";
        }
        if ($this->documento_referencia_agrupado == '3') {
            return "{$inmuebleFactura->zona->nombre}{$inmuebleFactura->nombre}-{$this->inicioMes}";
        }
        $countItems = $totalInmuebles ? "_{$totalInmuebles}" : "";
        return $this->inicioMes.$countItems;
    }

	public function failed($exception)
	{
		Log::error('ProcessFacturacionGeneral al enviar facturación a PortafolioERP', [
            'message' => $exception->getMessage(),
            'line' => $exception->getLine()
        ]);

        event(new PrivateMessageEvent("facturacion-rapida-{$this->empresa->token_db_maximo}_{$this->id_usuario}", [
            'tipo' => 'error',
            'success' => false,
            'message' => $exception->getMessage(),
            'line' => $exception->getLine(),
            'action' => 5
        ]));
	}
}

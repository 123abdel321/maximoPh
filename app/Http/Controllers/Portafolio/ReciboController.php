<?php

namespace App\Http\Controllers\Portafolio;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
//MODELS
use App\Models\Empresa\Empresa;
use App\Models\Portafolio\Comprobantes;

class ReciboController extends Controller
{
    /** La captura es la misma de Portafolio ERP: lo que pide pasa por PuenteErpController. */
    public function index (Request $request)
    {
        $empresa = Empresa::where('token_db_maximo', $request->user()->has_empresa)->first();

        $data = [
            'comprobantes' => Comprobantes::where('tipo_comprobante', Comprobantes::TIPO_INGRESOS)->get(),
            // Para abrir el PDF público del recibo en Portafolio (recibos-print lo recibe en base64)
            'tokenDb' => $empresa && $empresa->token_db_portafolio ? base64_encode($empresa->token_db_portafolio) : '',
        ];

        return view('pages.operaciones.recibo.recibo-view', $data);
    }

    public function indexPagos ()
    {
        return view('pages.operaciones.pago_transferencia.pago_transferencia-view');
    }
}

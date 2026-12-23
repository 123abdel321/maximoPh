<?php

namespace App\Http\Controllers\Portafolio;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
//MODELS
use App\Models\Portafolio\CentroCostos;

/**
 * Captura de documentos generales: la misma pantalla de Portafolio ERP.
 * Aquí solo se arma la vista; cargar, buscar y grabar pasa por PuenteErpController.
 */
class CapturaDocumentoController extends Controller
{
    public function index ()
    {
        $entorno = DB::connection('sam')->table('variables_entornos')
            ->whereIn('nombre', ['capturar_documento_descuadrado', 'fecha_ultimo_cierre'])
            ->pluck('valor', 'nombre');

        $data = [
            'cecos' => CentroCostos::get(['id', 'codigo', 'nombre']),
            'capturarDocumentosDescuadrados' => $entorno['capturar_documento_descuadrado'] ?? false,
            // La misma fecha con la que Portafolio rechaza el documento
            'fechaCierre' => $entorno['fecha_ultimo_cierre'] ?? null,
        ];

        return view('pages.operaciones.documento_general.documento_general-view', $data);
    }
}

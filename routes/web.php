<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
//SISTEMA
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\ResetPassword;
use App\Http\Controllers\ChangePassword;
use App\Http\Controllers\Sistema\PasarelaController;
//PORTAFOLIO
use App\Http\Controllers\Portafolio\NitController;
use App\Http\Controllers\Portafolio\ReciboController;
use App\Http\Controllers\Portafolio\CapturaDocumentoController;
use App\Http\Controllers\Portafolio\CarteraController;
//TABLAS
use App\Http\Controllers\Sistema\ZonasController;
use App\Http\Controllers\Sistema\InmuebleController;
use App\Http\Controllers\Sistema\InmuebleNitController;
use App\Http\Controllers\Sistema\ConceptoFacturacionController;
//OPERACIONES
use App\Http\Controllers\Sistema\FacturacionController;
use App\Http\Controllers\Sistema\Facturacion2Controller;
use App\Http\Controllers\Sistema\CuotasMultasController;
//ADMINISTRATIVO
use App\Http\Controllers\Sistema\PqrsfController;
use App\Http\Controllers\Sistema\FamiliaController;
use App\Http\Controllers\Sistema\PorteriaController;
use App\Http\Controllers\Sistema\NovedadesController;
use App\Http\Controllers\Empresa\InstaladorController;
use App\Http\Controllers\Sistema\EstadoCuentaController;
use App\Http\Controllers\Sistema\PorteriaEventoController;
//CONFIGURACION
use App\Http\Controllers\Sistema\RolesController;
use App\Http\Controllers\Empresa\PerfilController;
use App\Http\Controllers\Sistema\EntornoController;
use App\Http\Controllers\Empresa\UsuariosController;
//IMPORTADOR
use App\Http\Controllers\Sistema\ImportadorInmuebles;
use App\Http\Controllers\Sistema\ImportadorCuotasMultas;
use App\Http\Controllers\Sistema\ImportadorRecibosController;
//INFORMES
use App\Http\Controllers\Sistema\ImpuestosIvaController;
use App\Http\Controllers\Informes\EstadisticasController;
//TAREAS
use App\Http\Controllers\Sistema\TurnosController;
use App\Http\Controllers\Sistema\ProyectosController;
//ARCHIVOS GENERALES
use App\Http\Controllers\Sistema\ArchivosCacheController;
//PAZ Y SALVO
use App\Http\Controllers\Sistema\PazSalvoController;
//EMAIL
use App\Http\Controllers\Sistema\EmailController;
//NOTIFICACIONES
use App\Http\Controllers\Empresa\EcoController;

use App\Mail\GeneralEmail;
use Illuminate\Support\Facades\Mail;

//MODELOS
use App\Models\Portafolio\Nits;
// use App\Models\Sistema\Porteria;
use App\Models\Sistema\InmuebleNit;
// use App\Models\Empresa\UsuarioEmpresa;

//ANOTHERS
use App\Helpers\WhatsApp\SendWhatApp;
use App\Services\TwilioWhatsAppService;
// use App\Mail\GeneralEmail;
// use Illuminate\Support\Facades\Mail;

use App\Helpers\WhatsApp\SendTwilioWhatsApp;
use Twilio\Rest\Client;

Route::get('/', function (Request $request) {
	return view('pages.landing-page');
});

Route::get('/politica-privacidad', function (Request $request) {
	return view('pages.politica-privacidad');
	return view('politica-privacidad');
});

Auth::routes();

Route::get('/login', [LoginController::class, 'show'])->name('login')->middleware('guest');
Route::get('/register', [LoginController::class, 'show'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware(['guest', 'throttle:10,1']);
Route::get('/welcome', [LoginController::class, 'welcome'])->middleware('guest');
Route::post('logout', [LoginController::class, 'logout'])->name('logout');
// Entrada directa desde Portafolio ERP (pase firmado de un solo uso)
Route::get('/entrar-erp', [\App\Http\Controllers\EntradaErpController::class, 'mostrar']);
Route::post('/entrar-erp', [\App\Http\Controllers\EntradaErpController::class, 'entrar'])->middleware('throttle:10,1');
Route::get('/paz-y-salvo-publico', [PazSalvoController::class, 'showPdfPublico']);

Route::group(['middleware' => ['auth:sanctum']], function () {

	Route::group(['middleware' => ['clientconnectionweb']], function () {

		Route::get('/change-inmuebles/{id_nit}/{code}', function (Request $request, $id_nit, $code) {
			$nit = Nits::where('id',$id_nit)->first();
			if ($code != 'acartaca') {
				abort(404);
			}
			if ($nit) {
				$inmueblesNit = InmuebleNit::where('id_nit', $id_nit)
					->with('inmueble')
					->get();
					
				foreach ($inmueblesNit as $key => $inmuebleNit) {
					$nombreInmueble = $inmuebleNit->inmueble->nombre;
					$nitConDocumentoIgual = Nits::where('numero_documento', $nombreInmueble)->first();

					if ($nitConDocumentoIgual) {
						$inmuebleNit->id_nit = $nitConDocumentoIgual->id;
						$inmuebleNit->save();
					}
				}
			}
			return 'actualizado con exito!';
		})->middleware('permission:inmueble update');
		//PAZ Y SALVO
		Route::get('/paz-y-salvo', [PazSalvoController::class, 'showPdfPersonal']);
		Route::get('/paz-y-salvo-nit', [PazSalvoController::class, 'showPdfNit'])->middleware('permission:facturaciones read');
		//INICIO
		Route::get('/home', [HomeController::class, 'index'])->name('home');
		Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard');
		Route::post('/home/favorito', [HomeController::class, 'favorito'])->name('home.favorito');
		//TABLAS
		Route::get('/nit', [NitController::class, 'index'])->middleware('permission:cedulas_nits read');
		Route::get('/zona', [ZonasController::class, 'index'])->middleware('permission:zona read');
		Route::get('/inmueble', [InmuebleController::class, 'index'])->middleware('permission:inmueble read');
		Route::get('/conceptofacturacion', [ConceptoFacturacionController::class, 'index'])->middleware('permission:concepto_facturacion read');
		//OPERACIONES
		Route::get('/recibo', [ReciboController::class, 'index'])->middleware('permission:recibo read');
		Route::get('/documentogeneral', [CapturaDocumentoController::class, 'index'])->middleware('permission:documentogeneral read');
		Route::get('/pagotransferencia', [ReciboController::class, 'indexPagos'])->middleware('permission:pagotransferencia read');
		Route::get('/facturacion', [FacturacionController::class, 'index'])->middleware('permission:facturacion read');
		Route::get('/facturacion2', [Facturacion2Controller::class, 'index'])->middleware('permission:facturacion read');
		Route::get('/facturacion-pdf', [FacturacionController::class, 'index'])->middleware('permission:facturacion read');
		Route::get('/facturacion-show-pdf', [FacturacionController::class, 'showPdf']);
		Route::get('/facturacion-multiple', [FacturacionController::class, 'showMultiplePdf'])->middleware('permission:facturaciones read');
		Route::get('/cuotasmultas', [CuotasMultasController::class, 'index'])->middleware('permission:cuotas_multas read');
		//ADMINISTRATIVO
		Route::post('/loadrut', [InstaladorController::class, 'rut'])->middleware('permission:instalacion_empresa read');
		Route::get('/instalacionempresa', [InstaladorController::class, 'index'])->middleware('permission:instalacion_empresa read');
		Route::post('/instalacionempresa', [InstaladorController::class, 'instalacionEmpresa'])->middleware('can:instalacion_empresa create');
		Route::post('/actualizarempresa', [InstaladorController::class, 'actualizarDatos'])->middleware('can:instalacion_empresa read');
		Route::get('/estadocuenta', [EstadoCuentaController::class, 'index']);
		//PERFIL
		Route::get('/perfil', [PerfilController::class, 'index']);
		Route::post('/perfil-fondo', [PerfilController::class, 'fondo']);
		Route::post('/perfil-avatar', [PerfilController::class, 'avatar']);
		//PORTERIA
		Route::get('/porteria', [PorteriaController::class, 'index']);
		Route::post('/porteria', [PorteriaController::class, 'create'])->middleware('permission:porteria create|porteria eventos');
		Route::post('/porteriaevento', [PorteriaEventoController::class, 'create'])->middleware('permission:porteria eventos');
		//FAMILIA
		Route::get('/familia', [FamiliaController::class, 'index']);
		Route::post('/familia', [FamiliaController::class, 'create'])->middleware('permission:familia create|familia update|familia terceros');
		//NOVEDADES
		Route::get('/novedades', [NovedadesController::class, 'index'])->middleware('permission:novedades read');
		//PQRSF
		Route::get('/pqrsf', [PqrsfController::class, 'index']);
		Route::post('/pqrsf', [PqrsfController::class, 'create']);
		Route::post('/pqrsf-mensaje/{id}', [PqrsfController::class, 'createMensaje']);
		//IMPORTADOR PAGOS
		Route::controller(ImportadorRecibosController::class)->group(function () {
            Route::get('/importrecibos', 'index')->middleware('permission:import_recibos read');
            Route::get('/importrecibos-exportar', 'exportar')->middleware('permission:import_recibos read');
            Route::post('/importrecibos-importar', 'importar')->middleware('permission:import_recibos read');
        });
		//IMPORTADOR CUOTAS EXTRAS
		Route::get('/importcuotas', [ImportadorCuotasMultas::class, 'index'])->middleware('permission:import_cuotas read');
		Route::get('/importcuotas-exportar', [ImportadorCuotasMultas::class, 'exportar'])->middleware('permission:import_cuotas read');
		Route::post('/importcuotas-importar', [ImportadorCuotasMultas::class, 'importar'])->middleware('permission:import_cuotas read');
		//IMPORTAR INMUEBLES
		Route::get('/importinmuebles', [ImportadorInmuebles::class, 'index'])->middleware('permission:import_inmuebles read');
		Route::get('/importinmuebles-exportar', [ImportadorInmuebles::class, 'exportar'])->middleware('permission:import_inmuebles read');
		Route::post('/importinmuebles-importar', [ImportadorInmuebles::class, 'importar'])->middleware('permission:import_inmuebles read');
		//CONFIGURACION
		Route::get('/entorno', [EntornoController::class, 'index'])->middleware('permission:entorno read');
		Route::get('/entorno-ejemplo-pdf', [EntornoController::class, 'ejemploPdf'])->middleware('permission:entorno read');
		Route::get('/usuarios', [UsuariosController::class, 'index'])->middleware('permission:usuarios read');
		Route::get('/roles', [RolesController::class, 'index'])->middleware('permission:roles read');
		//DIOSES
		Route::get('/respaldos', [\App\Http\Controllers\Sistema\RespaldosController::class, 'index'])->middleware('permission:respaldos read');
		//INFORMES
		Route::get('/cartera', [CarteraController::class, 'index'])->middleware('permission:cartera read');
		Route::get('/facturaciones', [FacturacionController::class, 'indexPdf'])->middleware('permission:facturaciones read');
		Route::get('/impuestosiva', [ImpuestosIvaController::class, 'index'])->middleware('permission:impuestos_iva read');
		Route::get('/estadisticas', [EstadisticasController::class, 'index'])->middleware('permission:estadisticas read');
		//TAREAS
		Route::get('/proyectos', [ProyectosController::class, 'index'])->middleware('permission:proyectos read');
		// TURNO
		Route::get('/turnos', [TurnosController::class, 'index']);
		Route::post('/turnos', [TurnosController::class, 'create'])->middleware('permission:turnos create');
		Route::get('/turnos-event', [TurnosController::class, 'read']);
		Route::post('/turnos-mensaje/{id}', [TurnosController::class, 'createMensaje']);
		Route::post('/turnos-evento', [TurnosController::class, 'createEvento']);
		// PASARELA
		Route::get('/close-payment/{code}', [PasarelaController::class, 'close']);
		// ARCHIVOS CACHE
		Route::post('/archivos-cache', [ArchivosCacheController::class, 'store']);
		Route::delete('/archivos-cache', [ArchivosCacheController::class, 'delete']);
		//EMAIL
		Route::get('/email', [EmailController::class, 'index'])->middleware('permission:email read');
		//NOTIFICACIONES
		Route::get('/notificaciones', [EcoController::class, 'index'])->middleware('permission:notificaciones read');
		// La pagan los mismos roles que ven la suscripción: lo revisa el controlador
		Route::get('/envios/comprar', [\App\Http\Controllers\Empresa\SuscripcionErpController::class, 'comprarEnvios']);
		
	});
	
});
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
//EMPRESA
use App\Http\Controllers\Empresa\EcoController;
use App\Http\Controllers\Empresa\SuscripcionErpController;
use App\Http\Controllers\Empresa\PuenteErpController;
use App\Http\Controllers\Empresa\ApiController;
use App\Http\Controllers\Empresa\PerfilController;
use App\Http\Controllers\Empresa\UsuariosController;
use App\Http\Controllers\Empresa\InstaladorController;
//PORTAFOLIO
use App\Http\Controllers\Portafolio\NitController;
use App\Http\Controllers\Portafolio\RecioController;
use App\Http\Controllers\Portafolio\PlanCuentaController;

//SISTEMA
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Sistema\PqrsfController;
use App\Http\Controllers\Sistema\ZonasController;
use App\Http\Controllers\Sistema\RolesController;
use App\Http\Controllers\Sistema\EntornoController;
use App\Http\Controllers\Sistema\FamiliaController;
use App\Http\Controllers\Sistema\PasarelaController;
use App\Http\Controllers\Sistema\InmuebleController;
use App\Http\Controllers\Sistema\PorteriaController;
use App\Http\Controllers\Sistema\NovedadesController;
use App\Http\Controllers\Sistema\VisitantesController;
use App\Http\Controllers\Sistema\InmuebleNitController;
use App\Http\Controllers\Sistema\FacturacionController;
use App\Http\Controllers\Sistema\ImpuestosIvaController;
use App\Http\Controllers\Sistema\CuotasMultasController;
use App\Http\Controllers\Sistema\EstadoCuentaController;
use App\Http\Controllers\Informes\EstadisticasController;
use App\Http\Controllers\Sistema\PorteriaEventoController;
use App\Http\Controllers\Sistema\NotificacionesController;
use App\Http\Controllers\Sistema\ConceptoFacturacionController;
//ARCHIVOS GENERALES
use App\Http\Controllers\Sistema\ArchivosCacheController;
//IMPORTADOR
use App\Http\Controllers\Sistema\ImportadorInmuebles;
use App\Http\Controllers\Sistema\ImportadorCuotasMultas;
use App\Http\Controllers\Sistema\ImportadorRecibosController;
//TAREAS
use App\Http\Controllers\Sistema\TurnosController;
use App\Http\Controllers\Sistema\ProyectosController;
//PLACE TO PAY
use App\Http\Controllers\PlacetoPayNotificationController;
//SEND GRID
use App\Http\Controllers\SendGridWebhookController;
use App\Http\Controllers\WhatsappWebhookController;
//EMAIL
use App\Http\Controllers\Sistema\EmailController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/placetopay/notification', [PlacetoPayNotificationController::class, 'handle']);
Route::post('/sendgrid/notification', [SendGridWebhookController::class, 'handle']);
Route::post('/mailgun/notification', [SendGridWebhookController::class, 'handle']);
Route::post('/whatsapp/status_callback', [WhatsappWebhookController::class, 'handle']);

Route::controller(VisitantesController::class)->group(function () {
    Route::post('visitante', 'create');
});

Route::controller(ApiController::class)->group(function () {
    Route::get('login', 'login');
    Route::get('register', 'register');
    Route::get('usuario-accion', 'getUsuario');
    Route::post('confirm-pass', 'confirmPass');
    Route::post('validate-code', 'validateCode');
    Route::post('create-empresa', 'createEmpresa');
    Route::post('validate-email', 'validateEmail');
    Route::post('change-password', 'changePassword');
    
    Route::get('/', function (Request $request) {
        return response()->json('MaximoPH API');
    });
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group(['middleware' => ['auth:sanctum']], function() {

    //SUSCRIPCIÓN DE PORTAFOLIO ERP
    Route::get('suscripcion-erp', [SuscripcionErpController::class, 'show']);

    Route::group(['middleware' => ['clientconnection']], function() {
        //CONSULTAS A PORTAFOLIO ERP
        Route::match(['get', 'post', 'put', 'delete'], 'erp/{ruta}', [PuenteErpController::class, 'reenviar'])->where('ruta', '[a-z\-/]+');
        //ACEPTAR TERMINOS & CONDICIONES
        
        Route::controller(ApiController::class)->group(function () {
            Route::post('terminos-condiciones', 'terminosCondiciones');
        });
        Route::controller(LoginController::class)->group(function () {
            Route::post('select-empresa', 'selectEmpresa');
            Route::post('login-portafolioerp', 'loginPortafolioERP');
        });
        //CONCEPTO FACTURACION
        Route::controller(ConceptoFacturacionController::class)->group(function () {
            Route::get('concepto-facturacion', 'read');
            Route::post('concepto-facturacion', 'create');
            Route::put('concepto-facturacion', 'update');
            Route::delete('concepto-facturacion', 'delete');
            Route::get('concepto-facturacion-combo', 'combo');
        });
        //ZONAS
        Route::controller(ZonasController::class)->group(function () {
            Route::get('zona', 'read');
            Route::post('zona', 'create');
            Route::put('zona', 'update');
            Route::delete('zona', 'delete');
            Route::get('zona-combo', 'combo');
        });
        //INMUEBLES
        Route::controller(InmuebleController::class)->group(function () {
            Route::get('inmueble', 'read');
            Route::post('inmueble', 'create');
            Route::put('inmueble', 'update');
            Route::delete('inmueble', 'delete');
            Route::get('inmueble-combo', 'combo');
            Route::get('inmueble-combo-normal', 'comboInmueble');
            Route::get('inmueble-total', 'totales');
            Route::post('inmueble-excel', 'excel');
        });
        //INMUEBLES NITS
        Route::controller(InmuebleNitController::class)->group(function () {
            Route::get('inmueble-nit', 'read');
            Route::post('inmueble-nit', 'create');
            Route::put('inmueble-nit', 'update');
            Route::delete('inmueble-nit', 'delete');
        });
        //FACTURACION
        Route::controller(FacturacionController::class)->group(function () {
            Route::get('facturacion', 'read');
            Route::get('facturaciones', 'readPdf');
            Route::post('facturacion', 'generar');
            Route::get('facturacion-preview', 'totales');
            Route::get('facturacion-proceso', 'readDetalle');
            Route::post('facturacion-confirmar', 'confirmar');
            Route::post('facturacion-general', 'generarGeneral');
            Route::post('facturacion-general-delete', 'generarGeneralDelete');
            Route::post('facturacion-general-causar', 'generarGeneralCausar');
            Route::post('facturacion-individual', 'generarIndividual');
            Route::post('facturacion-multiple', 'showMultiplePdf');
            Route::post('facturacion-asyncrona', 'generarAsyncrona');
            Route::get('periodo-facturacion-combo', 'comboPeriodos');

            Route::get('facturacion-email', 'email');
            Route::get('facturacion-whatsapp', 'whatsapp');
        });
        //IMPUESTOS IVA
        Route::controller(ImpuestosIvaController::class)->group(function () {
            Route::get('impuestosiva', 'read');
        });
        
        //CUOTAS EXTRA & MULTAS
        Route::controller(CuotasMultasController::class)->group(function () {
            Route::get('cuotasmultas', 'read');
            Route::post('cuotasmultas', 'create');
            Route::put('cuotasmultas', 'update');
            Route::delete('cuotasmultas', 'delete');
            Route::get('cuotasmultas-total', 'totales');
            Route::delete('cuotasmultas-delete', 'deleteMasivo');
            Route::get('cuotasmultas-concepto', 'comboConcepto');
        });
        //ESTADISTICAS
        Route::controller(EstadisticasController::class)->group(function () {
            Route::get('estadisticas', 'generate');
            Route::get('estadisticas-show', 'show');
            Route::post('estadisticas-excel', 'excel');

        });
        Route::controller(ReciboController::class)->group(function () {
            Route::get('recibo', 'read');
        });
        //PQRSF
        Route::controller(PqrsfController::class)->group(function () {
            Route::get('pqrsf', 'read');
            Route::post('pqrsf', 'create');
            Route::get('pqrsf-find', 'find');
            Route::post('pqrsf-tiempo', 'tiempo');
            Route::post('pqrsf-estado', 'updateEstado');
            Route::put('pqrsf-destinatario', 'updateDestinatario');
            Route::post('pqrsf-email', 'sendEmail');
        });
        //ENTORNO
        Route::controller(EntornoController::class)->group(function () {
            Route::put('entorno', 'update');
        });
        //PERFILES
        Route::controller(PerfilController::class)->group(function () {
            Route::get('perfil', 'nit');
            Route::put('perfil', 'update');
            Route::post('perfil', 'fondo');
        });
        //PLAN CUENTAS
        Route::controller(PlanCuentaController::class)->group(function () {
            Route::get('plan-cuenta/combo-cuenta', 'comboCuenta');
        });
        //PLAN CUENTAS
        Route::controller(PlanCuentaController::class)->group(function () {
            Route::get('plan-cuenta/combo-cuenta', 'comboCuenta');
        });
        //PORTERIA
        Route::controller(PorteriaController::class)->group(function () {
            Route::get('porteria', 'read');
            Route::post('porteria', 'create');
            Route::put('porteria', 'update');
            Route::delete('porteria', 'delete');
            Route::get('porteria-find', 'find');
            Route::get('porteria-combo', 'combo');
        });
        //NOVEDADES
        Route::controller(NovedadesController::class)->group(function () {
            Route::get('novedades', 'read');
            Route::post('novedades', 'create');
            Route::put('novedades', 'update');
            Route::delete('novedades', 'delete');
        });
        //FAMILIA
        Route::controller(FamiliaController::class)->group(function () {
            Route::get('familia', 'read');
            Route::delete('familia', 'delete');
            Route::get('familia-find', 'find');
            Route::get('familia-combo', 'combo');
        });
        //PORTERIA EVENTOS
        Route::controller(PorteriaEventoController::class)->group(function () {
            Route::get('porteriaevento', 'read');
            Route::post('porteriaevento', 'create');
            Route::put('porteriaevento', 'update');
            Route::get('porteriaevento-find', 'find');
        });
        //ESTADO CUENTA
        Route::controller(EstadoCuentaController::class)->group(function () {
            Route::get('estadocuenta', 'generate');
            Route::get('estadocuenta-total', 'totales');
            Route::get('estadocuenta-pagos', 'pagos');
            Route::get('estadocuenta-facturas', 'facturas');
            Route::post('estadocuenta-pasarela', 'pasarela');
        });
        //USUARIOS
        Route::controller(UsuariosController::class)->group(function () {
            Route::get('usuarios', 'generate')->middleware('can:usuarios read');
            Route::post('usuarios', 'create')->middleware('can:usuarios create');
            Route::put('usuarios', 'update')->middleware('can:usuarios update');
            Route::delete('usuarios', 'delete')->middleware('can:usuarios delete');
            Route::post('usuarios-sync', 'sync')->middleware('can:usuarios read');
            Route::post('usuarios-welcome', 'welcome')->middleware('can:usuarios read');
            Route::post('usuarios-welcome-multiple', 'welcomeMultiple')->middleware('can:usuarios read');
            Route::get('usuarios/combo', 'combo');
            Route::get('generate-empresa', 'generateEmpresas')->middleware('can:usuarios read');
            Route::post('usuario-empresa', 'createEmpresas')->middleware('can:usuarios read');
            Route::delete('usuario-empresa', 'deleteEmpresas')->middleware('can:usuarios read');
            
        });
        //IMPORTADOR PAGOS
        Route::controller(ImportadorRecibosController::class)->group(function () {
            Route::get('recibos-cache-import', 'generate');
            Route::post('recibos-cache-actualizar', 'cargar');
            Route::get('recibos-totales-import', 'totales');
        });
        //IMPORTADOR CUOTAS & MULTAS
        Route::controller(ImportadorCuotasMultas::class)->group(function () {
            Route::get('cuotas-cache-import', 'generate');
            Route::post('cuotas-cargar-import', 'cargar');
            Route::get('cuotas-totales-import', 'totales');
        });
        //IMPORTADOR DE INMUEBLES
        Route::controller(ImportadorInmuebles::class)->group(function () {
            Route::get('inmuebles-cache-import', 'generate');
            Route::post('inmuebles-cargar-import', 'cargar');
            Route::get('inmuebles-totales-import', 'totales');
        });
        //EMPRESA
        Route::controller(InstaladorController::class)->group(function () {
            Route::get('empresas', 'generate')->middleware('can:instalacion_empresa read');
            Route::get('empresas-combo', 'comboEmpresas')->middleware('can:usuarios read');
        });
        //NOTIFICACIONES
        Route::controller(NotificacionesController::class)->group(function () {
            Route::get('notificacion', 'find');
            Route::get('notificaciones', 'read');
            Route::put('notificaciones', 'update');
        });
        //TAREAS
        Route::controller(ProyectosController::class)->group(function () {
            Route::get('proyectos', 'read');
            Route::post('proyectos', 'create');
            Route::put('proyectos', 'update');
            Route::delete('proyectos', 'delete');
            Route::get('proyectos-combo', 'combo');
        });
        Route::controller(TurnosController::class)->group(function () {
            Route::get('turnos', 'find');
            Route::post('turnos', 'create');
            Route::put('turnos', 'update');
            Route::delete('turnos', 'delete');
            Route::get('turnos-table', 'table');
            Route::post('turnos-estado', 'updateEstado');
        });
        // ROLES
        Route::controller(RolesController::class)->group(function () {
            Route::get('roles', 'read')->middleware('can:roles read');
            Route::put('roles', 'update')->middleware('can:roles update');
            Route::post('roles', 'create')->middleware('can:roles create');
            Route::delete('roles', 'delete')->middleware('can:roles delete');
            Route::get('roles-combo', 'combo');
        });        
        //PASARELA
        Route::controller(PasarelaController::class)->group(function () {
            Route::post('status', 'status');
            Route::post('pasarela', 'create');            
        });
        //ARCHIVOS GENERALES
        Route::controller(ArchivosCacheController::class)->group(function () {
            Route::delete('archivo-general', 'deleteFile');           
        });
        //EMAIL
        
        Route::controller(EmailController::class)->group(function () {
            Route::get('email', 'read');
            Route::post('email-send', 'send');
            Route::get('email-detalle', 'readDetalle');
        });

        //NOTIFICACIONES
        Route::controller(EcoController::class)->group(function () {
            Route::post('eco-register', 'register');
            Route::post('whatsapp-send', 'sendWhatsapp');
        });
        
        
    });
});
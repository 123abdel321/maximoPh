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
use App\Http\Controllers\Sistema\Facturacion2Controller;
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
    Route::post('visitante', 'create')->middleware('throttle:30,1');
});

// Públicas: entrar y recuperar la clave, con límite de intentos por IP.
// Ya no hay registro de usuarios ni creación de empresas sin sesión: un script las usó el 2026-12-25
// para crear empresas gratis (Máximo + Portafolio ERP) sin correo verificado ni pago.
Route::controller(ApiController::class)->middleware('throttle:10,1')->group(function () {
    // POST: la clave va en el cuerpo. GET queda un tiempo por si alguna app vieja lo usa (se anota en el log)
    Route::match(['get', 'post'], 'login', 'login');
    Route::post('confirm-pass', 'confirmPass');
    Route::post('validate-code', 'validateCode');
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

    Route::get('usuario-accion', [ApiController::class, 'getUsuario']);

    //SUSCRIPCIÓN DE PORTAFOLIO ERP
    Route::get('suscripcion-erp', [SuscripcionErpController::class, 'show']);

    //DIOSES > RESPALDOS (el controlador además exige ser dios)
    Route::controller(\App\Http\Controllers\Sistema\RespaldosController::class)->middleware('permission:respaldos read')->group(function () {
        Route::get('respaldos', 'datos');
        Route::post('respaldos', 'respaldar')->middleware('throttle:6,1');
        Route::get('respaldos/{id}/descargar', 'descargar')->whereNumber('id')->middleware('throttle:20,1');
    });

    Route::group(['middleware' => ['clientconnection']], function() {
        //CONSULTAS A PORTAFOLIO ERP
        Route::get('erp-recibo-enlace', [PuenteErpController::class, 'enlaceRecibo'])->middleware('throttle:60,1');
        Route::match(['get', 'post', 'put', 'delete'], 'erp/{ruta}', [PuenteErpController::class, 'reenviar'])->where('ruta', '[a-z\-/]+');
        //ACEPTAR TERMINOS & CONDICIONES
        
        Route::controller(ApiController::class)->group(function () {
            Route::post('terminos-condiciones', 'terminosCondiciones');
        });
        Route::controller(LoginController::class)->group(function () {
            Route::post('select-empresa', 'selectEmpresa');
            Route::get('mis-empresas', 'misEmpresas');
            Route::post('login-portafolioerp', 'loginPortafolioERP');
        });
        //CONCEPTO FACTURACION
        Route::controller(ConceptoFacturacionController::class)->group(function () {
            Route::get('concepto-facturacion', 'read')->middleware('permission:concepto_facturacion read');
            Route::post('concepto-facturacion', 'create')->middleware('permission:concepto_facturacion create');
            Route::put('concepto-facturacion', 'update')->middleware('permission:concepto_facturacion update');
            Route::delete('concepto-facturacion', 'delete')->middleware('permission:concepto_facturacion delete');
            Route::get('concepto-facturacion-combo', 'combo');
        });
        //ZONAS
        Route::controller(ZonasController::class)->group(function () {
            Route::get('zona', 'read')->middleware('permission:zona read');
            Route::post('zona', 'create')->middleware('permission:zona create');
            Route::put('zona', 'update')->middleware('permission:zona update');
            Route::delete('zona', 'delete')->middleware('permission:zona delete');
            Route::get('zona-combo', 'combo');
        });
        //INMUEBLES
        Route::controller(InmuebleController::class)->group(function () {
            Route::get('inmueble', 'read')->middleware('permission:inmueble read');
            Route::post('inmueble', 'create')->middleware('permission:inmueble create');
            Route::put('inmueble', 'update')->middleware('permission:inmueble update');
            Route::delete('inmueble', 'delete')->middleware('permission:inmueble delete');
            Route::get('inmueble-combo', 'combo')->middleware('permission:cedulas_nits read|inmueble read|concepto_facturacion read|cuotas_multas read|recibo read|pagotransferencia read|cartera read|estadisticas read|impuestos_iva read|facturaciones read|usuarios read|entorno read|email read|notificaciones read|familia terceros|porteria eventos|pqrsf responder');
            Route::get('inmueble-combo-normal', 'comboInmueble')->middleware('permission:cedulas_nits read|inmueble read|concepto_facturacion read|cuotas_multas read|recibo read|pagotransferencia read|cartera read|estadisticas read|impuestos_iva read|facturaciones read|usuarios read|entorno read|email read|notificaciones read|familia terceros|porteria eventos|pqrsf responder');
            Route::get('inmueble-total', 'totales')->middleware('permission:inmueble read|facturacion read');
            Route::post('inmueble-excel', 'excel')->middleware('permission:inmueble read');
        });
        //INMUEBLES NITS
        Route::controller(InmuebleNitController::class)->group(function () {
            Route::get('inmueble-nit', 'read')->middleware('permission:inmueble read');
            Route::post('inmueble-nit', 'create')->middleware('permission:inmueble create|inmueble update');
            Route::put('inmueble-nit', 'update')->middleware('permission:inmueble create|inmueble update');
            Route::delete('inmueble-nit', 'delete')->middleware('permission:inmueble update|inmueble delete');
        });
        //FACTURACION
        Route::controller(FacturacionController::class)->group(function () {
            Route::get('facturacion', 'read')->middleware('permission:facturacion read');
            Route::get('facturaciones', 'readPdf')->middleware('permission:facturaciones read');
            Route::post('facturacion', 'generar')->middleware('permission:facturacion create');
            Route::get('facturacion-preview', 'totales')->middleware('permission:facturacion read');
            Route::get('facturacion-proceso', 'readDetalle')->middleware('permission:facturacion read');
            Route::post('facturacion-confirmar', 'confirmar')->middleware('permission:facturacion create');
            Route::post('facturacion-general', 'generarGeneral')->middleware('permission:facturacion create');
            Route::post('facturacion-general-delete', 'generarGeneralDelete')->middleware('permission:facturacion create');
            Route::post('facturacion-general-causar', 'generarGeneralCausar')->middleware('permission:facturacion create');
            Route::post('facturacion-individual', 'generarIndividual')->middleware('permission:facturacion create');
            Route::post('facturacion-multiple', 'showMultiplePdf')->middleware('permission:facturaciones read');
            Route::post('facturacion-asyncrona', 'generarAsyncrona')->middleware('permission:facturacion create');
            Route::get('periodo-facturacion-combo', 'comboPeriodos')->middleware('permission:facturaciones read|facturacion read');

            Route::get('facturacion-email', 'email')->middleware('permission:facturaciones email');
            Route::get('facturacion-whatsapp', 'whatsapp')->middleware('permission:facturaciones whatsapp');
        });
        //FACTURACIÓN 2.0
        Route::controller(Facturacion2Controller::class)->group(function () {
            Route::get('facturacion2-preliquidacion', 'preliquidacion')->middleware('permission:facturacion read');
            Route::post('facturacion2-generar', 'generar')->middleware('permission:facturacion create');
            Route::post('facturacion2-confirmar', 'confirmar')->middleware('permission:facturacion create');
        });
        //IMPUESTOS IVA
        Route::controller(ImpuestosIvaController::class)->group(function () {
            Route::get('impuestosiva', 'read')->middleware('permission:impuestos_iva read');
        });
        
        //CUOTAS EXTRA & MULTAS
        Route::controller(CuotasMultasController::class)->group(function () {
            Route::get('cuotasmultas', 'read')->middleware('permission:cuotas_multas read');
            Route::post('cuotasmultas', 'create')->middleware('permission:cuotas_multas create');
            Route::put('cuotasmultas', 'update')->middleware('permission:cuotas_multas update');
            Route::delete('cuotasmultas', 'delete')->middleware('permission:cuotas_multas delete');
            Route::get('cuotasmultas-total', 'totales')->middleware('permission:cuotas_multas read');
            Route::delete('cuotasmultas-delete', 'deleteMasivo')->middleware('permission:cuotas_multas create|cuotas_multas delete');
            Route::get('cuotasmultas-concepto', 'comboConcepto')->middleware('permission:cuotas_multas read');
        });
        //ESTADISTICAS
        Route::controller(EstadisticasController::class)->group(function () {
            Route::get('estadisticas', 'generate')->middleware('permission:estadisticas read');
            Route::get('estadisticas-show', 'show')->middleware('permission:estadisticas read');
            Route::post('estadisticas-excel', 'excel')->middleware('permission:estadisticas read');

        });
        Route::controller(ReciboController::class)->group(function () {
            Route::get('recibo', 'read')->middleware('permission:recibo read');
        });
        //PQRSF
        Route::controller(PqrsfController::class)->group(function () {
            Route::get('pqrsf', 'read');
            Route::post('pqrsf', 'create');
            Route::get('pqrsf-find', 'find');
            Route::post('pqrsf-tiempo', 'tiempo');
            Route::post('pqrsf-estado', 'updateEstado');
            Route::put('pqrsf-destinatario', 'updateDestinatario')->middleware('permission:pqrsf responder');
            Route::post('pqrsf-email', 'sendEmail')->middleware('permission:pqrsf responder');
        });
        //ENTORNO
        Route::controller(EntornoController::class)->group(function () {
            Route::put('entorno', 'update')->middleware('permission:entorno read');
        });
        //PERFILES
        Route::controller(PerfilController::class)->group(function () {
            Route::get('perfil', 'nit');
            Route::put('perfil', 'update');
            Route::post('perfil', 'fondo');
        });
        //MI PERFIL (panel del menú del avatar)
        Route::controller(\App\Http\Controllers\Empresa\MiPerfilController::class)->group(function () {
            Route::get('mi-perfil', 'show');
            Route::put('mi-perfil', 'update')->middleware('throttle:20,1');
            Route::put('mi-perfil/clave', 'clave')->middleware('throttle:6,1,clave');
            Route::post('mi-perfil/avatar', 'avatar')->middleware('throttle:10,1,avatar');
            Route::delete('mi-perfil/avatar', 'quitarAvatar');
        });
        //PLAN CUENTAS
        Route::controller(PlanCuentaController::class)->group(function () {
            Route::get('plan-cuenta/combo-cuenta', 'comboCuenta')->middleware('permission:cartera read|impuestos_iva read|concepto_facturacion read|entorno read|recibo read');
        });
        //PLAN CUENTAS
        Route::controller(PlanCuentaController::class)->group(function () {
            Route::get('plan-cuenta/combo-cuenta', 'comboCuenta')->middleware('permission:cartera read|impuestos_iva read|concepto_facturacion read|entorno read|recibo read');
        });
        //PORTERIA
        Route::controller(PorteriaController::class)->group(function () {
            Route::get('porteria', 'read');
            Route::post('porteria', 'create')->middleware('permission:porteria create|porteria eventos');
            Route::put('porteria', 'update')->middleware('permission:porteria update');
            Route::delete('porteria', 'delete')->middleware('permission:porteria delete');
            Route::get('porteria-find', 'find');
            Route::get('porteria-combo', 'combo')->middleware('permission:porteria eventos|novedades read');
        });
        //NOVEDADES
        Route::controller(NovedadesController::class)->group(function () {
            Route::get('novedades', 'read')->middleware('permission:novedades read');
            Route::post('novedades', 'create')->middleware('permission:novedades create');
            Route::put('novedades', 'update')->middleware('permission:novedades update');
            Route::delete('novedades', 'delete')->middleware('permission:novedades delete');
        });
        //FAMILIA
        Route::controller(FamiliaController::class)->group(function () {
            Route::get('familia', 'read');
            Route::delete('familia', 'delete')->middleware('permission:familia delete');
            Route::get('familia-find', 'find');
            Route::get('familia-combo', 'combo')->middleware('permission:familia terceros');
        });
        //PORTERIA EVENTOS
        Route::controller(PorteriaEventoController::class)->group(function () {
            Route::get('porteriaevento', 'read');
            Route::post('porteriaevento', 'create')->middleware('permission:porteria eventos');
            Route::put('porteriaevento', 'update')->middleware('permission:porteria eventos');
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
            Route::get('usuarios/combo', 'combo')->middleware('permission:turnos create|turnos update|proyectos read|pqrsf responder');
            Route::get('generate-empresa', 'generateEmpresas')->middleware('can:usuarios read');
            Route::post('usuario-empresa', 'createEmpresas')->middleware('can:usuarios read');
            Route::delete('usuario-empresa', 'deleteEmpresas')->middleware('can:usuarios read');
            
        });
        //IMPORTADOR PAGOS
        Route::controller(ImportadorRecibosController::class)->group(function () {
            Route::get('recibos-cache-import', 'generate')->middleware('permission:import_recibos read');
            Route::post('recibos-cache-actualizar', 'cargar')->middleware('permission:import_recibos read');
            Route::get('recibos-totales-import', 'totales')->middleware('permission:import_recibos read');
        });
        //IMPORTADOR CUOTAS & MULTAS
        Route::controller(ImportadorCuotasMultas::class)->group(function () {
            Route::get('cuotas-cache-import', 'generate')->middleware('permission:import_cuotas read');
            Route::post('cuotas-cargar-import', 'cargar')->middleware('permission:import_cuotas read');
            Route::get('cuotas-totales-import', 'totales')->middleware('permission:import_cuotas read');
        });
        //IMPORTADOR DE INMUEBLES
        Route::controller(ImportadorInmuebles::class)->group(function () {
            Route::get('inmuebles-cache-import', 'generate')->middleware('permission:import_inmuebles read');
            Route::post('inmuebles-cargar-import', 'cargar')->middleware('permission:import_inmuebles read');
            Route::get('inmuebles-totales-import', 'totales')->middleware('permission:import_inmuebles read');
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
            Route::get('proyectos', 'read')->middleware('permission:proyectos read');
            Route::post('proyectos', 'create')->middleware('permission:proyectos create');
            Route::put('proyectos', 'update')->middleware('permission:proyectos update');
            Route::delete('proyectos', 'delete')->middleware('permission:proyectos delete');
            Route::get('proyectos-combo', 'combo');
        });
        Route::controller(TurnosController::class)->group(function () {
            Route::get('turnos', 'find');
            Route::post('turnos', 'create')->middleware('permission:turnos create');
            Route::put('turnos', 'update')->middleware('permission:turnos update');
            Route::delete('turnos', 'delete')->middleware('permission:turnos delete');
            Route::get('turnos-table', 'table');
            Route::post('turnos-estado', 'updateEstado');
        });
        // ROLES
        Route::controller(RolesController::class)->group(function () {
            Route::get('roles', 'read')->middleware('can:roles read');
            Route::put('roles', 'update')->middleware('can:roles update');
            Route::post('roles', 'create')->middleware('can:roles create');
            Route::delete('roles', 'delete')->middleware('can:roles delete');
            Route::get('roles-combo', 'combo')->middleware('permission:usuarios read');
        });        
        //PASARELA
        Route::controller(PasarelaController::class)->group(function () {
            Route::post('status', 'status')->middleware('permission:recibo read');
            Route::post('pasarela', 'create')->middleware('permission:recibo read');            
        });
        //ARCHIVOS GENERALES
        Route::controller(ArchivosCacheController::class)->group(function () {
            Route::delete('archivo-general', 'deleteFile');           
        });
        //EMAIL
        
        Route::controller(EmailController::class)->group(function () {
            Route::get('email', 'read')->middleware('permission:email read');
            Route::post('email-send', 'send')->middleware('permission:notificaciones email');
            Route::get('email-detalle', 'readDetalle')->middleware('permission:email read');
        });

        //NOTIFICACIONES
        Route::controller(EcoController::class)->group(function () {
            Route::post('eco-register', 'register')->middleware('permission:entorno read');
            Route::post('whatsapp-send', 'sendWhatsapp')->middleware('permission:notificaciones whatsapp');
            Route::get('notificaciones-destinatarios', 'destinatarios')->middleware('permission:notificaciones email|notificaciones whatsapp');
        });
        
        
    });
});
<?php

namespace App\Jobs;

use DB;
use Exception;
use App\Mail\GeneralEmail;
use Illuminate\Bus\Queueable;
use App\Jobs\SendSingleEmail;
use Illuminate\Support\Facades\Log;
use App\Events\PrivateMessageEvent;
use Illuminate\Support\Facades\Mail;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
//HELPER
use App\Helpers\Eco\SendEcoWhatsApp;
use App\Jobs\Concerns\CuentaEnviosEco;
//MODELS
use App\Models\Sistema\Zonas;
use App\Models\Portafolio\Nits;
use App\Models\Empresa\Empresa;
use App\Models\Sistema\Entorno;
use App\Models\Empresa\EnvioEmail;
use App\Models\Sistema\InmuebleNit;

class ProcessEnvioGeneralWhatsapp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, CuentaEnviosEco;

    public $tries = 1;
    public $plantilla;
    public $archivos = null;
    public $timeout = 300;
    public $empresa = null;
    public $request = null;
    public $ecoToken = null;
    public $id_empresa = null;
    public $id_usuario = null;
    public $maxExceptions = 3;
    public $backoff = [60, 120];
    public $emailsPerMinute = 20;

    private $templateVariableMap = [
        'general_multimedia' => [
            '1' => 'empresa',
            '2' => 'mensaje',
            '3' => 'archivo_url_completa'
        ],

        'general_media' => [
            '1' => 'nombre',
            '2' => 'empresa',
            '3' => 'mensaje',
            '4' => 'archivo_url_completa'
        ],
        
        'general_text' => [
            '1' => 'nombre',
            '2' => 'empresa',
            '3' => 'mensaje'
        ],
    ];

    public function __construct($request, $id_empresa, $id_usuario, $archivos = [])
    {
        $this->request = $request;
        $this->id_empresa = $id_empresa;
        $this->id_usuario = $id_usuario;
        $this->empresa = Empresa::find($id_empresa);

        if (count($archivos)) {
            $this->archivos = $archivos[0]['url'];
        }

        $this->plantilla = $this->request['plantilla'];        
    }

    public function handle()
    {
        try {
            copyDBConnection('max', 'max');
            setDBInConnection('max', $this->empresa->token_db_maximo);

            copyDBConnection('sam', 'sam');
            setDBInConnection('sam', $this->empresa->token_db_portafolio);

            $this->ecoToken = Entorno::where('nombre', 'eco_login')->first();
            $this->ecoToken = $this->ecoToken?->valor ?? null;

            // Solo copropietarios y residentes: nits con inmueble o con cuota extra / multa
            // (en la zona elegida, si hay). Con algún celular en telefono_1 o telefono_2.
            $query = Nits::on('sam')
                ->whereIntegerInRaw('id', \App\Helpers\NitsFacturables::ids(!empty($this->request['id_zona']) ? (int) $this->request['id_zona'] : null))
                ->where(function ($q) {
                    $q->where('telefono_1', '!=', '')->orWhere('telefono_2', '!=', '');
                });

            // Filtrar por NIT específico
            if (!empty($this->request['id_nit'])) {
                $query->where('id', $this->request['id_nit']);
            }

            // Obtener los Nits
            $nits = $query->get();

            // Procesar números adicionales separados por coma
            $numerosAdicionales = [];
            if (!empty($this->request['numeros'])) {
                // Solo separar por coma y limpiar espacios
                $numerosAdicionales = array_map('trim', explode(',', $this->request['numeros']));
                
                // Si quieres eliminar números vacíos (por si hay comas extras)
                $numerosAdicionales = array_filter($numerosAdicionales);
                
                // Re-indexar el array
                $numerosAdicionales = array_values($numerosAdicionales);
            }

            $whatsappIndex = 0;

            // Prueba: un WhatsApp por copropietario, con sus datos, pero todos al celular de quien prueba
            $prueba = $this->prueba();
            if ($prueba) {
                foreach ($nits as $nit) {
                    if ($whatsappIndex >= $prueba['cantidad'] || $this->sinSaldoEco) break;

                    $inmuebleNit = DB::connection('max')->table('inmueble_nits AS IN')->where('IN.id_nit', $nit->id)->first();
                    if ($inmuebleNit && !$inmuebleNit->enviar_notificaciones_mail) continue;

                    if ($this->enviarWhatsappIndividual($prueba['destino'], $nit, true)) $whatsappIndex++;
                }
                $nits = [];
                $numerosAdicionales = [];
            }

            // Primero enviar a los Nits
            foreach ($nits as $index => $nit) {

                $inmuebleNit = DB::connection('max')
                    ->table('inmueble_nits AS IN')
                    ->where('IN.id_nit', $nit->id)
                    ->first();
                
                if ($inmuebleNit && !$inmuebleNit->enviar_notificaciones_mail) continue;

                $whatsappToSend = array_filter([
                    $nit->telefono_1 ?: null,
                    ($nit->telefono_2 && $nit->telefono_2 != $nit->telefono_1) ? $nit->telefono_2 : null
                ]);

                foreach ($whatsappToSend as $whatsapp) {
                    if ($this->enviarWhatsappIndividual($whatsapp, $nit)) $whatsappIndex++;
                    if ($this->sinSaldoEco) break 2;
                }
            }

            // Enviar a whatsapp adicionales
            foreach ($numerosAdicionales as $index => $whatsapp) {
                if ($this->sinSaldoEco) break;
                $aceptado = $this->enviarWhatsappIndividual($whatsapp, (object)[
                    'primer_nombre' => 'Usuario Maximo PH',
                    'id_nit' => null
                ]);
                if ($aceptado) $whatsappIndex++;
            }

            $urlEventoNotificacion = $this->empresa->token_db_maximo.'_'.$this->id_usuario;
            event(new PrivateMessageEvent('facturacion-email-'.$urlEventoNotificacion, $this->avisoEco($whatsappIndex) + ['prueba' => $prueba['destino'] ?? null]));

        } catch (Exception $exception) {
            Log::error('ProcessEnvioGeneralEmail Error', [
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'request' => $this->request
            ]);

            throw $exception;
        }
    }

    private function buildTemplateParameters($nit)
    {
        $map = $this->templateVariableMap[$this->plantilla] ?? [];
        $archivo = $this->archivos ?? null;

        if ($archivo) {
            $archivo = str_replace(
                'https://porfaolioerpbucket.nyc3.digitaloceanspaces.com/',
                '',
                $archivo
            );
        }

        $availableData = [
            'nombre' => $nit->primer_nombre ?? null,
            'empresa' => $this->empresa->razon_social ?? null,
            'mensaje' => $this->request['mensaje'] ?? null,
            'archivo_url_completa' => $this->archivos,
            'archivo_url_recortada' => $archivo,
        ];

        $parameters = [];

        foreach ($map as $index => $field) {
            if (isset($availableData[$field])) {
                $parameters[$index] = $availableData[$field];
            }
        }

        return $parameters;
    }


    /**
     * Envía un WhatsApp individual. Devuelve si Eco lo aceptó.
     */
    private function enviarWhatsappIndividual($whatsapp, $nit, bool $prueba = false): bool
    {
        $whatsappData = $this->buildTemplateParameters($nit);

        $filterData = [
            // La prueba no queda en el historial del copropietario: él no la recibió
            'id_nit' => $prueba ? null : $nit?->id,
            'nombre_completo' => $prueba ? 'Prueba · ' . ($nit?->nombre_completo ?? '') : $nit?->nombre_completo,
            'apartamentos' => $nit?->apartamentos,
            'telefono' => $whatsapp
        ];

        $sender = new SendEcoWhatsApp(
            // "573145876923",
            "57$whatsapp",
            $whatsappData,
            $filterData,
            $this->plantilla,
        );

        return $this->aceptadoPorEco($sender->setToken($this->ecoToken)->send());
    }

    /** Datos de la prueba, si el envío es una prueba: ['destino' => celular de 10 dígitos, 'cantidad' => n] */
    private function prueba(): ?array
    {
        $destino = preg_replace('/\D/', '', (string) ($this->request['prueba_destino'] ?? ''));
        if (strlen($destino) === 12 && str_starts_with($destino, '57')) $destino = substr($destino, 2);
        if (strlen($destino) !== 10) {
            return null;
        }
        return ['destino' => $destino, 'cantidad' => max(1, min(100, (int) ($this->request['prueba_cantidad'] ?? 10)))];
    }

    public function failed($exception)
    {
        Log::error('ProcessEnvioGeneralWhatsapp Failed', [
            'message' => $exception->getMessage(),
            'line' => $exception->getLine(),
            'request' => $this->request
        ]);
    }
}
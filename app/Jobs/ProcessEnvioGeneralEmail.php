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
//MODELS
use App\Models\Empresa\Empresa;
use App\Models\Sistema\Entorno;
use App\Models\Sistema\Zonas;
use App\Models\Portafolio\Nits;
use App\Models\Sistema\InmuebleNit;

class ProcessEnvioGeneralEmail implements ShouldQueue
{
    /** Correos encolados en este envío: reparte su salida por minutos */
    private int $encolados = 0;

    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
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

    public function __construct($request, $id_empresa, $id_usuario, $archivos = [])
    {
        $this->request = $request;
        $this->id_empresa = $id_empresa;
        $this->id_usuario = $id_usuario;
        $this->empresa = Empresa::find($id_empresa);
        if (count($archivos)) {
            $this->archivos = $archivos[0]['url'];
        }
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
            // (en la zona elegida, si hay). Con algún correo en email, email_1 o email_2.
            $query = Nits::on('sam')
                ->whereIntegerInRaw('id', \App\Helpers\NitsFacturables::ids(!empty($this->request['id_zona']) ? (int) $this->request['id_zona'] : null))
                ->where(function ($q) {
                    $q->where('email', '!=', '')->orWhere('email_1', '!=', '')->orWhere('email_2', '!=', '');
                });

            // Filtrar por NIT específico
            if (!empty($this->request['id_nit'])) {
                $query->where('id', $this->request['id_nit']);
            }

            // Obtener los Nits
            $nits = $query->get();

            // Procesar correos adicionales separados por coma
            $emailsAdicionales = [];
            if (!empty($this->request['correos'])) {
                $emailsAdicionales = array_map('trim', explode(',', $this->request['correos']));
                // Filtrar emails válidos
                $emailsAdicionales = array_filter($emailsAdicionales, function($email) {
                    return filter_var($email, FILTER_VALIDATE_EMAIL);
                });
            }

            $totalEnviados = 0;

            // Prueba: un correo por copropietario, con sus datos, pero todos al correo de quien prueba
            $prueba = $this->prueba();
            if ($prueba) {
                foreach ($nits as $nit) {
                    if ($totalEnviados >= $prueba['cantidad']) break;
                    if (!$this->debeRecibirNotificaciones($nit->id)) continue;

                    $this->enviarEmailIndividual(
                        $prueba['destino'],
                        $nit->nombre_completo ?? $nit->razon_social,
                        null, // no queda en el historial del copropietario: él no lo recibió
                        $this->archivos,
                        true
                    );
                    $totalEnviados++;
                }
                $emailsAdicionales = [];
                $nits = [];
            }

            // Primero enviar a los Nits
            foreach ($nits as $index => $nit) {
                // Verificar si debe recibir notificaciones por email (de la tabla inmueble_nits)
                $recibirNotificaciones = $this->debeRecibirNotificaciones($nit->id);
                
                if (!$recibirNotificaciones) {
                    continue;
                }
                
                // Preparar los emails a enviar para este NIT
                $emailsNit = $this->obtenerEmailsNit($nit);
                
                foreach ($emailsNit as $email) {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        continue;
                    }

                    $this->enviarEmailIndividual(
                        $email,
                        $nit->nombre_completo ?? $nit->razon_social,
                        $nit->id,
                        $this->archivos
                    );
                    
                    $totalEnviados++;
                }
            }

            // Enviar a emails adicionales
            foreach ($emailsAdicionales as $index => $email) {
                
                $this->enviarEmailIndividual(
                    $email,
                    'Cliente',
                    null,
                    $this->archivos
                );
                
                $totalEnviados++;
            }

            // Notificar éxito
            $urlEventoNotificacion = $this->empresa->token_db_maximo . '_' . $this->id_usuario;
            event(new PrivateMessageEvent('general-email-' . $urlEventoNotificacion, [
                'tipo' => 'exito',
                'success' => true,
                'total_envios' => $totalEnviados,
                'prueba' => $prueba['destino'] ?? null,
                'action' => 2
            ]));

        } catch (Exception $exception) {
            Log::error('ProcessEnvioGeneralEmail Error', [
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'request' => $this->request
            ]);

            throw $exception;
        }
    }

    /** Datos de la prueba, si el envío es una prueba: ['destino' => correo, 'cantidad' => n] */
    private function prueba(): ?array
    {
        $destino = trim((string) ($this->request['prueba_destino'] ?? ''));
        if ($destino === '' || !filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return ['destino' => $destino, 'cantidad' => max(1, min(100, (int) ($this->request['prueba_cantidad'] ?? 10)))];
    }

    /**
     * Verifica si un NIT debe recibir notificaciones por email
     */
    private function debeRecibirNotificaciones($idNit)
    {
        $inmuebleNit = InmuebleNit::on('max')
            ->where('id_nit', $idNit)
            ->first();
        
        // Si no existe registro en inmueble_nits, asumimos que sí recibe notificaciones
        if (!$inmuebleNit) {
            return true;
        }
        
        return $inmuebleNit->enviar_notificaciones_mail == 1;
    }

    /**
     * Obtiene todos los emails válidos de un NIT
     */
    private function obtenerEmailsNit($nit)
    {
        $emails = [];
        
        // Email principal
        if (!empty($nit->email)) {
            $emails[] = $nit->email;
        }
        
        // Email 1 (si es diferente al principal)
        if (!empty($nit->email_1) && $nit->email_1 != $nit->email) {
            $emails[] = $nit->email_1;
        }
        
        // Email 2 (si es diferente a los anteriores)
        if (!empty($nit->email_2) && 
            $nit->email_2 != $nit->email && 
            $nit->email_2 != $nit->email_1) {
            $emails[] = $nit->email_2;
        }
        
        return array_unique($emails);
    }

    /**
     * Envía un email individual con delay
     */
    private function enviarEmailIndividual($email, $nombre, $id_nit = null, $url_file = null, bool $prueba = false)
    {
        $asunto = $this->request['asunto'] ?? 'Comunicación Importante';

        $emailData = [
            'nombre' => $nombre,
            'mensaje' => $this->request['mensaje'] ?? '',
            // En la prueba el asunto dice de quién es cada copia, para distinguirlas en la bandeja
            'asunto' => $prueba ? "[Prueba · {$nombre}] {$asunto}" : $asunto,
        ];

        $filterData = [
            'nombre_completo' => $prueba ? "Prueba · {$nombre}" : $nombre,
            'email' => $email
        ];

        SendSingleEmail::dispatch(
            $this->empresa,
            $email,
            // 'abdel_123@hotmail.es',
            $emailData,
            $filterData,
            $url_file,
            $this->ecoToken,
            'emails.general'
        )->delay(SendSingleEmail::turno($this->encolados++));
    }

    public function failed($exception)
    {
        Log::error('ProcessEnvioGeneralEmail Failed', [
            'message' => $exception->getMessage(),
            'line' => $exception->getLine(),
            'request' => $this->request
        ]);
    }
}
<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Bus\Batchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Middleware\RateLimited;
use App\Mail\GeneralEmail;
use App\Helpers\Eco\SendEcoEmail;
//MODEL
use App\Models\Empresa\Empresa;
use App\Models\Empresa\EnvioEmail;

class SendSingleEmail implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;
    public $maxExceptions = 1;

    /** Fallas temporales de Eco (5xx) que se toleran antes de rendirse */
    private const REINTENTOS_ERROR = 3;

    public function __construct(
        public Empresa $empresa,
        public string $email,
        public array $emailData,
        public array $filterData,
        public ?string $pdfPath,
        public string $ecoToken,
        public string $view
    ) {}

    /** Un envío masivo puede esperar su turno: se reintenta durante horas en vez de fallar al tercer intento */
    public function retryUntil(): \DateTimeInterface
    {
        return now()->addHours(12);
    }

    /**
     * Minuto en que le toca salir al correo número $n de un envío masivo, para no superar
     * el ritmo que acepta Eco. Así la cola no los toma y suelta una y otra vez.
     */
    public static function turno(int $n): \DateTimeInterface
    {
        $porMinuto = max(1, (int) config("services.eco.envios_por_minuto", 50));
        return now()->addSeconds(intdiv($n, $porMinuto) * 60);
    }

    public function middleware(): array
    {
        return [new RateLimited("eco-envios")];
    }

    public function handle()
    {
        try {
            copyDBConnection('max', 'max');
            setDBInConnection('max', $this->empresa->token_db_maximo);

            $htmlContent = View::make($this->view, $this->emailData)->render();

            $subject = $this->emailData['asunto'] ?? 'Notificación de ' . $this->empresa->razon_social;
            
            $attachments = [];
            
            if (!empty($this->pdfPath)) {
                // Descargar el contenido del PDF desde la URL
                $pdfResponse = Http::timeout(30)->get($this->pdfPath);
                
                if ($pdfResponse->successful()) {
                    $pdfContentBase64 = base64_encode($pdfResponse->body());
                    
                    // Intentar obtener el nombre del archivo de la URL
                    $pdfFileName = basename(parse_url($this->pdfPath, PHP_URL_PATH));
                    if (empty($pdfFileName) || $pdfFileName === '/') {
                        $pdfFileName = 'documento_adjunto.pdf';
                    }
                    
                    $attachments[] = [
                        "contenido" => $pdfContentBase64,
                        "nombre" => $pdfFileName,
                        "mime" => "application/pdf"
                    ];

                } else {
                    Log::warning('SendSingleEmail: No se pudo descargar el PDF para el envío.', [
                        'pdfPath' => $this->pdfPath,
                        'status' => $pdfResponse->status(),
                    ]);
                    // Se permite continuar sin adjunto si la descarga falla, pero se registra.
                }
            }

            $metadata = array_merge($this->emailData, [
                'contexto' => $this->view,
                'envio_id' => '',
                'empresa_token' => $this->empresa->token_db_maximo,
            ]);

            $sendEcoEmail = new SendEcoEmail(
                $this->email,
                $subject,
                $htmlContent,
                $metadata,
                $this->filterData,
                $attachments
            );

            $this->revisarRespuesta($sendEcoEmail->setToken($this->ecoToken)->send());
    
        } catch (\Throwable $exception) {
            // failed() lo registra una sola vez
            throw $exception;
        }
    }

    /** Eco puede rechazar el correo, por ejemplo por falta de saldo: no se puede dar por enviado. */
    private function revisarRespuesta(object $respuesta): void
    {
        $motivo = SendEcoEmail::motivoRechazo($respuesta);
        if ($motivo === null) {
            return;
        }

        // 429: Eco pide bajar el ritmo. Es esperado en envíos masivos, se reintenta sin registrar cada correo
        if ($respuesta->status === 429) {
            $this->release(60 + random_int(0, 60));
            return;
        }

        if ($respuesta->status >= 500 && $this->attempts() < self::REINTENTOS_ERROR) {
            Log::warning('SendSingleEmail: Eco no respondió bien, se reintenta', ['email' => $this->email, 'motivo' => $motivo]);
            $this->release(60);
            return;
        }

        // Queda en failed_jobs: al tener saldo se reenvía con queue:retry. No lanza, para no tumbar la venta si la cola es sync
        $this->fail(new \RuntimeException("Eco no aceptó el correo: {$motivo}"));
    }

    public function failed(\Throwable $exception)
    {
        Log::error('SendSingleEmail falló', [
            'email' => $this->email,
            'error' => $exception->getMessage(),
            'line' => $exception->getLine(),
            'pdf_path' => $this->pdfPath,
        ]);
    }
}
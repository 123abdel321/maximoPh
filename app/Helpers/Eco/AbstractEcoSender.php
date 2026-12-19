<?php

namespace App\Helpers\Eco;

use Illuminate\Support\Facades\Http;

abstract class AbstractEcoSender
{
    protected $endPoint = 'https://eco.portafolioerp.com/api/';
    protected ?string $token = null;

    public abstract function getEndpoint(): string;
    public abstract function getMethod(): string;
    public abstract function getParams(): array;

    public function setToken(string $token): self
    {
        $this->token = $token;
        return $this;
    }

    public function send()
    {
        $url = $this->getUrl();
        $method = $this->getMethod();
        $params = $this->getParams();

        $dataResponse = Http::withHeaders($this->buildHeaders())
            ->timeout(60);

        switch ($method) {//TIPOS DE METODOS
            case 'GET':
                $dataResponse = $dataResponse->get($url, $params);
                break;
            case 'POST':
                $dataResponse = $dataResponse->post($url, $params);
                break;
            case 'PUT':
                $dataResponse = $dataResponse->put($url, $params);
                break;
            case 'DELETE':
                $dataResponse = $dataResponse->delete($url, $params);
                break;        
        }
        
        $response = (object) $dataResponse->json();
        
        return (object)[
			"status" => $dataResponse->status(),
			"response" => $response,
		];
    }

    /** Por qué Eco no aceptó el envío, o null si lo aceptó. */
    public static function motivoRechazo(object $respuesta): ?string
    {
        if ($respuesta->status < 400) {
            return null;
        }

        // En los errores de validación el mensaje llega como lista por campo
        $mensaje = $respuesta->response->message ?? null;
        $mensaje = is_array($mensaje) ? implode(' ', \Illuminate\Support\Arr::flatten($mensaje)) : $mensaje;

        return $mensaje ?: "Eco respondió con error {$respuesta->status}.";
    }

    private function getUrl()
	{
        return "{$this->endPoint}{$this->getEndpoint()}";
	}

    protected function buildHeaders(): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest'
        ];

        if ($this->token) {
            $headers['Authorization'] = 'Bearer ' . $this->token;
        }

        return $headers;
    }
}

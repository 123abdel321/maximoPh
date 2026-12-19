<?php

namespace App\Jobs\Concerns;

use App\Helpers\Eco\AbstractEcoSender;

/** Cuenta lo que Eco aceptó de verdad en un envío masivo, para no avisar como enviado lo que rechazó. */
trait CuentaEnviosEco
{
    private int $rechazadosEco = 0;
    private ?string $motivoEco = null;
    private bool $sinSaldoEco = false;

    private function aceptadoPorEco(object $respuesta): bool
    {
        $motivo = AbstractEcoSender::motivoRechazo($respuesta);
        if ($motivo === null) {
            return true;
        }

        $this->rechazadosEco++;
        $this->motivoEco = $motivo;
        $this->sinSaldoEco = $respuesta->status === 402;

        return false;
    }

    private function avisoEco(int $enviados): array
    {
        $mensaje = null;
        if ($this->sinSaldoEco) {
            $mensaje = "El envío se detuvo después de {$enviados}. {$this->motivoEco}";
        } elseif ($this->rechazadosEco) {
            $mensaje = "{$this->rechazadosEco} no salieron. Último motivo: {$this->motivoEco}";
        }
        $fallo = $mensaje && !$enviados;

        return [
            'tipo' => $fallo ? 'error' : 'exito',
            'success' => !$fallo,
            'total_envios' => $enviados,
            'message' => $mensaje,
            'action' => 2
        ];
    }
}

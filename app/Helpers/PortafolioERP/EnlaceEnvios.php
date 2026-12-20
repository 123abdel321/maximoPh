<?php

namespace App\Helpers\PortafolioERP;

/** Página de Portafolio ERP para comprarle correos y WhatsApp a la cuenta de Eco de la empresa. */
class EnlaceEnvios extends AbstractPortafolioSender
{
	protected int $timeout = 20;

	public function __construct(private string $tokenDb, private string $tokenEco)
	{
	}

	public function getMethod(): string
	{
		return 'POST';
	}

	public function getEndpoint(): string
	{
		return '/suscripcion/envios-enlace';
	}

	public function getParams(): array
	{
		return ['empresa' => $this->tokenDb, 'eco' => $this->tokenEco];
	}
}

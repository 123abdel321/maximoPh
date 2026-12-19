<?php

namespace App\Helpers\PortafolioERP;

/** Cómo va la suscripción de la empresa en Portafolio ERP y el enlace para pagarla allá. */
class AvisoSuscripcion extends AbstractPortafolioSender
{
	protected int $timeout = 15;

	public function __construct(private string $tokenDb)
	{
	}

	public function getMethod(): string
	{
		return 'GET';
	}

	public function getEndpoint(): string
	{
		return '/suscripcion/aviso';
	}

	public function getParams(): array
	{
		return ['empresa' => $this->tokenDb];
	}
}

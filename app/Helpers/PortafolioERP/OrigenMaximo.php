<?php

namespace App\Helpers\PortafolioERP;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Le dice a Portafolio ERP quién hace la petición, para su pantalla "Usuarios en vivo".
 *
 * Máximo llama al ERP con la llave técnica de la empresa: sin esto, allá todo se ve como ese usuario técnico
 * y con la IP de este servidor. El ERP solo cree estas cabeceras cuando llegan con una llave técnica.
 * Sin usuario (colas, comandos) se manda solo el origen: allá se ve como "proceso automático".
 */
class OrigenMaximo
{
    /** Rangos de Cloudflare (cloudflare.com/ips): detrás de Cloudflare, la IP del usuario viene en CF-Connecting-IP. */
    private const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function cabeceras(): array
    {
        $cabeceras = ['X-Origen' => 'maximo'];

        if (app()->runningInConsole() || !app()->bound('request')) return $cabeceras;

        $request = request();
        $usuario = $request->user();
        if (!$usuario) return $cabeceras;

        $nombre = trim(($usuario->firstname ?? '') . ' ' . ($usuario->lastname ?? '')) ?: ($usuario->username ?? '');
        // base64: las tildes y la ñ no viajan bien en una cabecera
        $cabeceras['X-Usuario-Origen'] = base64_encode(json_encode(['id' => $usuario->id, 'nombre' => $nombre, 'email' => $usuario->email], JSON_UNESCAPED_UNICODE));
        $cabeceras['X-Ip-Origen'] = self::ip($request);
        $cabeceras['X-Navegador-Origen'] = mb_substr((string) $request->userAgent(), 0, 255);

        return $cabeceras;
    }

    private static function ip($request): string
    {
        $visitante = (string) $request->header('CF-Connecting-IP');
        if ($visitante && filter_var($visitante, FILTER_VALIDATE_IP) && IpUtils::checkIp((string) $request->server('REMOTE_ADDR'), self::CLOUDFLARE)) {
            return $visitante;
        }

        return (string) $request->ip();
    }
}

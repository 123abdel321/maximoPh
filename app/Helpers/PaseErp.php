<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;

/**
 * Pase de entrada directa firmado por Portafolio ERP (App\Helpers\PaseFirmado del ERP).
 * Formato: "v1.<datos base64url>.<firma base64url>", firma = HMAC-SHA256("v1.<datos>", ERP_SSO_SECRET).
 * Datos: aud (para qué app), sub (correo), emp (sha256 del token_db de la empresa en el ERP),
 *        dios (bool), iat, exp (vence en 2 minutos), jti (sirve una sola vez).
 */
class PaseErp
{
    /** Devuelve los datos del pase o un mensaje de error (string). */
    public static function leer(?string $pase, string $audiencia)
    {
        $secreto = (string) config('services.erp_sso.secreto');
        if (strlen($secreto) < 32) return 'La entrada desde Portafolio ERP no está configurada.';

        $partes = explode('.', (string) $pase);
        if (count($partes) !== 3 || $partes[0] !== 'v1') return 'El enlace de entrada no es válido.';

        $firma = self::b64(hash_hmac('sha256', "v1.{$partes[1]}", $secreto, true));
        if (!hash_equals($firma, $partes[2])) return 'El enlace de entrada no es válido.';

        $datos = json_decode(self::desdeB64($partes[1]), true);
        if (!is_array($datos) || ($datos['aud'] ?? null) !== $audiencia) return 'El enlace de entrada no es válido.';

        $ahora = time();
        $iat = (int) ($datos['iat'] ?? 0);
        $exp = (int) ($datos['exp'] ?? 0);
        if ($exp < $ahora || $iat > $ahora + 30 || $exp - $iat > 300) return 'El enlace de entrada venció. Vuelve a abrirlo desde Portafolio ERP.';

        $jti = (string) ($datos['jti'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $jti)) return 'El enlace de entrada no es válido.';
        // Una sola vez: el primero que lo usa lo gasta
        if (!Cache::add('pase-erp:' . $jti, 1, 600)) return 'Este enlace de entrada ya se usó. Vuelve a abrirlo desde Portafolio ERP.';

        if (!filter_var($datos['sub'] ?? null, FILTER_VALIDATE_EMAIL) || !is_string($datos['emp'] ?? null)) return 'El enlace de entrada no es válido.';

        return $datos;
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function desdeB64(string $texto): string
    {
        return (string) base64_decode(strtr($texto, '-_', '+/') . str_repeat('=', (4 - strlen($texto) % 4) % 4));
    }
}

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'recaptcha' => [
        'sitekey' => env('RECAPTCHA_SITEKEY'),
        'secret' => env('RECAPTCHA_SECRET'),
        'url' => env('RECAPTCHA_URI'),
    ],

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'phone_number' => env('TWILIO_WHATSAPP_FROM'),
    ],

    'eco' => [
        'registro_clave' => env('ECO_REGISTRO_CLAVE'), // = REGISTRO_CLAVE de Eco
        // Eco limita a 60 peticiones por minuto por cuenta: se deja margen
        'envios_por_minuto' => env('ECO_ENVIOS_POR_MINUTO', 50),
    ],

    // Portafolio Shop: acceso desde el menú del avatar
    'portafolio_shop' => [
        'url' => rtrim(env('PORTAFOLIO_SHOP_URL', 'https://portafolioshop.com'), '/'),
    ],

    // Entrada directa desde Portafolio ERP: el ERP firma un pase con esta clave (= MAXIMO_SSO_SECRET del ERP)
    'erp_sso' => [
        'secreto' => env('ERP_SSO_SECRET'),
    ],

    // Crear la empresa en Portafolio ERP al instalar (= MAXIMO_CLAVE_INSTALADOR del ERP). Sin ella el ERP no la crea
    'portafolio' => [
        'clave_instalador' => env('PORTAFOLIO_CLAVE_INSTALADOR'),
    ],

];

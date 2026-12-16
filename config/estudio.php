<?php

return [
    // Correo que recibe los mensajes del formulario de contacto.
    'email_contacto' => env('ESTUDIO_EMAIL_CONTACTO', 'hola@estudiopro.test'),

    // Número de WhatsApp con código de país y sin signos (ej. 5491112345678). Vacío = no se muestra el botón.
    'whatsapp' => env('ESTUDIO_WHATSAPP'),

    // Valores iniciales de los planes (en pesos). Después se editan desde el panel de administración.
    'planes' => [
        'mensual' => ['nombre' => 'Mensual', 'precio' => 5990, 'periodo' => 'mes'],
        'anual' => ['nombre' => 'Anual', 'precio' => 59900, 'periodo' => 'año'],
    ],

    'dias_de_prueba' => 7,

    // Días extra de acceso después de la fecha pagada, para cubrir demoras en la renovación.
    'dias_de_gracia' => 2,

    // Mercado Pago (suscripciones). Las claves van solo en el .env. Guía: docs/MERCADOPAGO.md
    'mercadopago' => [
        'base_url' => env('MERCADOPAGO_BASE_URL', 'https://api.mercadopago.com'),
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
        // Dirección pública que recibe los avisos de Mercado Pago (opcional si ya la configuraste en su panel).
        'notification_url' => env('MERCADOPAGO_NOTIFICATION_URL'),
        // Solo para pruebas: correo de la cuenta COMPRADORA de prueba. Reemplaza el correo del alumno al suscribirse.
        'email_prueba' => env('MERCADOPAGO_EMAIL_PRUEBA'),
    ],

    // Dónde se guardan los documentos y archivos de ejercicios: 'local' (tu computadora) o 'r2' (Cloudflare).
    'disco_archivos' => env('ESTUDIO_DISCO_ARCHIVOS', 'local'),

    // Cloudflare Stream: videos con enlaces firmados (solo ve el video quien tiene acceso).
    'stream' => [
        'customer_code' => env('CF_STREAM_CUSTOMER_CODE'),
        'key_id' => env('CF_STREAM_KEY_ID'),
        'private_key' => env('CF_STREAM_PRIVATE_KEY'),
        'minutos_de_validez' => (int) env('CF_STREAM_MINUTOS', 120),
    ],

    // Captcha de Cloudflare (Turnstile) en registro, contacto y recuperar contraseña. Sin claves queda apagado.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    // Dominios extra (separados por coma) con los que se puede entrar al sitio, además del de APP_URL. Solo se aplica en producción.
    'hosts_extra' => env('ESTUDIO_HOSTS_EXTRA'),

    // Copias de seguridad de la base de datos (php artisan estudio:respaldar). Disco vacío = el mismo de los archivos.
    'respaldos' => [
        'disco' => env('ESTUDIO_RESPALDOS_DISCO'),
        'dias' => (int) env('ESTUDIO_RESPALDOS_DIAS', 14),
    ],

    // Direcciones de los servidores intermedios (balanceador, Cloudflare...) en las que se confía para saber si la visita usa HTTPS.
    // Vacío = ninguna. "*" = todas (solo si el servidor solo es accesible a través del intermediario).
    'proxies' => env('TRUSTED_PROXIES'),

    // Programa qpdf (opcional): permite estampar PDF con compresión moderna. Vacío = no se usa. En Linux: "qpdf".
    'qpdf' => env('ESTUDIO_QPDF'),

    // Videos propios: se guardan en el disco de archivos y se muestran con enlaces temporales. Guía: docs/VIDEOS.md
    'video' => [
        'tipos' => ['video/mp4' => 'mp4', 'video/webm' => 'webm'],
        'tamano_maximo' => 3 * 1024 * 1024 * 1024,      // 3 GB
        'umbral_partes' => 100 * 1024 * 1024,            // más de 100 MB se sube "por partes"
        'tamano_parte' => 16 * 1024 * 1024,              // cada parte pesa 16 MB
        'minutos_de_validez' => (int) env('ESTUDIO_VIDEO_MINUTOS', 120),
    ],
];

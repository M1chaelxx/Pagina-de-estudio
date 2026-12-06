<?php

return [
    // Correo que recibe los mensajes del formulario de contacto.
    'email_contacto' => env('ESTUDIO_EMAIL_CONTACTO', 'hola@estudiopro.test'),

    // Número de WhatsApp con código de país y sin signos (ej. 5491112345678). Vacío = no se muestra el botón.
    'whatsapp' => env('ESTUDIO_WHATSAPP'),

    // Precios provisorios en pesos. En la Etapa 7 pasan a ser editables desde el panel.
    'planes' => [
        'mensual' => ['nombre' => 'Mensual', 'precio' => 5990, 'periodo' => 'mes'],
        'anual' => ['nombre' => 'Anual', 'precio' => 59900, 'periodo' => 'año'],
    ],

    'dias_de_prueba' => 7,
];

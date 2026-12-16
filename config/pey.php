<?php

return [
    'key' => env('PEY_API_KEY'),
    'webhook_secret' => env('PEY_WEBHOOK_SECRET'),
    // Pey no publica entorno de pruebas; PEY_BASE_URL permite cambiarlo cuando exista.
    'url' => env('PEY_BASE_URL', 'https://api.pey.mx'),
];

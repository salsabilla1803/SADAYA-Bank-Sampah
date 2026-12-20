<?php

return [

    'enabled' => env('SADAYA_AI_ENABLED', true),

    'url' => env(
        'SADAYA_AI_URL',
        'http://127.0.0.1:5000'
    ),

    'timeout' => (int) env(
        'SADAYA_AI_TIMEOUT',
        30
    ),

    'connect_timeout' => (int) env(
        'SADAYA_AI_CONNECT_TIMEOUT',
        3
    ),

    'categories' => [
        'cardus',
        'botol',
        'duplex',
        'kaleng',
        'rosokan',
    ],

];
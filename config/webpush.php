<?php

return [
    'public_key' => env('WEB_PUSH_PUBLIC_KEY'),
    'private_key' => env('WEB_PUSH_PRIVATE_KEY'),
    'subject' => env('WEB_PUSH_SUBJECT'),
    'dispatch_secret' => env('WEB_PUSH_DISPATCH_SECRET'),

    // Vercel manda este valor como `Authorization: Bearer` a los path
    // targets de una Schedule. Lo acepta el mismo endpoint que el
    // dispatch_secret, que queda para el disparo a mano.
    'cron_secret' => env('CRON_SECRET'),
];

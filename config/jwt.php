<?php

return [
    'secret' => env('JWT_SECRET', ''),
    'ttl' => (int) env('JWT_TTL', 120),
    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost')),
    'leeway' => (int) env('JWT_LEEWAY', 0),
];

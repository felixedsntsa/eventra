<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IP addresses or CIDR ranges of reverse proxies that
    | terminate HTTPS. Leave empty unless the app runs behind a proxy you
    | control; never use a wildcard on shared infrastructure.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];

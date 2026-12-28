<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted reverse proxies
    |--------------------------------------------------------------------------
    |
    | Proxies whose X-Forwarded-For header gives the IP address of the client,
    | used by the logs and the rate limits: comma separated addresses or CIDR
    | ranges, or "*" for whatever connects directly to the application. Only use
    | "*" when the application cannot be reached without the proxy: otherwise a
    | client could choose the address it is seen with.
    |
    | Read by Illuminate\Http\Middleware\TrustProxies. Empty: no proxy trusted.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];

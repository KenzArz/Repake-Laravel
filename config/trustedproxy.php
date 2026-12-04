<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Daftar alamat IP proxy/load balancer yang dipercaya. Isi "*" bila
    | aplikasi selalu diakses melalui proxy tepercaya (mis. Laravel Cloud),
    | atau pisahkan beberapa IP dengan koma. Kosongkan bila aplikasi diakses
    | langsung tanpa proxy agar header X-Forwarded-* tidak dipercaya.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];

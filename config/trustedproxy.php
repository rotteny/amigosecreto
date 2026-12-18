<?php

return [

    // IPs ou redes (CIDR) do proxy, separados por vírgula. Vazio: X-Forwarded-* é ignorado.
    'proxies' => env('TRUSTED_PROXIES') ?: null,

];

<?php

namespace App\Support;

use Illuminate\Http\Request;

/** De onde vem o acesso, para os limites de uso. Só o hash com chave chega ao cache. */
final class ClientSource
{
    private const int IPV4_BYTES = 4;

    private const int IPV6_NETWORK_BYTES = 8;

    private const string IPV4_MAPPED_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    public static function of(Request $request): string
    {
        return KeyedHash::of('ip', bin2hex(self::network((string) $request->ip())));
    }

    /** No IPv6 conta o /64 inteiro, que costuma ser de um assinante só. */
    private static function network(string $ip): string
    {
        $bytes = (string) @inet_pton($ip);

        if (str_starts_with($bytes, self::IPV4_MAPPED_PREFIX)) {
            $bytes = substr($bytes, strlen(self::IPV4_MAPPED_PREFIX));
        }

        return strlen($bytes) > self::IPV4_BYTES ? substr($bytes, 0, self::IPV6_NETWORK_BYTES) : $bytes;
    }
}

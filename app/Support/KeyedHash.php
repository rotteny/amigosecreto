<?php

namespace App\Support;

use SensitiveParameter;

/** Hash com a chave do app: sem ela, não dá para descobrir o valor testando candidatos. */
final class KeyedHash
{
    public static function of(string $context, #[SensitiveParameter] string $value): string
    {
        return hash_hmac('sha256', "{$context}|{$value}", config()->string('app.key'));
    }
}

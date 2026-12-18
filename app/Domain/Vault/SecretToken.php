<?php

namespace App\Domain\Vault;

use SensitiveParameter;

/** Segredo de 256 bits que vive só na URL; o banco guarda apenas o hash. */
final class SecretToken
{
    private const int BYTES = 32;

    public static function generate(): string
    {
        return sodium_bin2base64(random_bytes(self::BYTES), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    public static function hash(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}

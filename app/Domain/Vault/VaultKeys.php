<?php

namespace App\Domain\Vault;

/** O que o banco guarda do cofre. Sem o token do link, não abre nada. */
final readonly class VaultKeys
{
    public function __construct(public string $publicKey, public string $encryptedSecretKey) {}

    /** @return array{public_key: string, encrypted_secret_key: string} */
    public function toColumns(): array
    {
        return ['public_key' => $this->publicKey, 'encrypted_secret_key' => $this->encryptedSecretKey];
    }
}

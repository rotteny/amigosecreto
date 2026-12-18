<?php

namespace App\Domain\Vault;

/** O que o banco guarda do cofre. Sem token e PIN, não abre nada. */
final readonly class VaultKeys
{
    public function __construct(
        public string $publicKey,
        public string $encryptedSecretKey,
        public string $kdfSalt,
        public KdfCost $kdfCost,
    ) {}

    /** @return array{public_key: string, encrypted_secret_key: string, kdf_salt: string, kdf_opslimit: int, kdf_memlimit: int} */
    public function toColumns(): array
    {
        return [
            'public_key' => $this->publicKey,
            'encrypted_secret_key' => $this->encryptedSecretKey,
            'kdf_salt' => $this->kdfSalt,
            'kdf_opslimit' => $this->kdfCost->opslimit,
            'kdf_memlimit' => $this->kdfCost->memlimit,
        ];
    }
}

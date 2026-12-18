<?php

namespace App\Domain\Vault;

use App\Exceptions\VaultNotOpened;
use SensitiveParameter;

/**
 * Cofre do participante: qualquer um sela com a chave pública, mas só o token do link abre.
 * O token tem 256 bits aleatórios, então HKDF basta: não há o que adivinhar por força bruta.
 */
final readonly class Vault
{
    /** Separa esta chave do sha256 do token, que o banco guarda. */
    private const string KEY_CONTEXT = 'amigosecreto:vault-key';

    public function createKeys(#[SensitiveParameter] string $token): VaultKeys
    {
        $keypair = sodium_crypto_box_keypair();
        $secretKey = sodium_crypto_box_secretkey($keypair);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $wrappingKey = $this->deriveKey($token);

        $keys = new VaultKeys(
            publicKey: $this->encode(sodium_crypto_box_publickey($keypair)),
            encryptedSecretKey: $this->encode($nonce.sodium_crypto_secretbox($secretKey, $nonce, $wrappingKey)),
        );

        sodium_memzero($keypair);
        sodium_memzero($secretKey);
        sodium_memzero($wrappingKey);

        return $keys;
    }

    public function seal(string $publicKey, #[SensitiveParameter] MatchPayload $payload): string
    {
        return $this->encode(sodium_crypto_box_seal($payload->toBytes(), $this->decode($publicKey)));
    }

    /** @throws VaultNotOpened */
    public function open(VaultKeys $keys, string $sealedMatch, #[SensitiveParameter] string $token): MatchPayload
    {
        $secretKey = $this->unwrapSecretKey($keys, $token);
        $keypair = sodium_crypto_box_keypair_from_secretkey_and_publickey($secretKey, $this->decode($keys->publicKey));
        $bytes = sodium_crypto_box_seal_open($this->decode($sealedMatch), $keypair);

        sodium_memzero($secretKey);
        sodium_memzero($keypair);

        if ($bytes === false) {
            throw new VaultNotOpened;
        }

        $payload = MatchPayload::fromBytes($bytes);
        sodium_memzero($bytes);

        return $payload;
    }

    private function unwrapSecretKey(VaultKeys $keys, #[SensitiveParameter] string $token): string
    {
        $box = $this->decode($keys->encryptedSecretKey);
        $nonce = substr($box, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($box, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $wrappingKey = $this->deriveKey($token);
        $secretKey = sodium_crypto_secretbox_open($ciphertext, $nonce, $wrappingKey);

        sodium_memzero($wrappingKey);

        return $secretKey === false ? throw new VaultNotOpened : $secretKey;
    }

    private function deriveKey(#[SensitiveParameter] string $token): string
    {
        return hash_hkdf('sha256', $token, SODIUM_CRYPTO_SECRETBOX_KEYBYTES, self::KEY_CONTEXT);
    }

    private function encode(#[SensitiveParameter] string $bytes): string
    {
        return sodium_bin2base64($bytes, SODIUM_BASE64_VARIANT_ORIGINAL);
    }

    private function decode(string $encoded): string
    {
        return sodium_base642bin($encoded, SODIUM_BASE64_VARIANT_ORIGINAL);
    }
}

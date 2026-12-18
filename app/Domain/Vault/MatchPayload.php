<?php

namespace App\Domain\Vault;

use InvalidArgumentException;

/** Conteúdo do envelope, sempre do mesmo tamanho para não dar pista sobre quem está dentro. */
final readonly class MatchPayload
{
    private const int VERSION_BYTES = 8;

    private const int ULID_BYTES = 26;

    public function __construct(public int $drawVersion, public string $receiverId)
    {
        if (strlen($receiverId) !== self::ULID_BYTES) {
            throw new InvalidArgumentException('O envelope só aceita ULID.');
        }
    }

    public function toBytes(): string
    {
        return pack('J', $this->drawVersion).$this->receiverId;
    }

    public static function fromBytes(string $bytes): self
    {
        /** @var array{version: int} $header */
        $header = unpack('Jversion', $bytes);

        return new self($header['version'], substr($bytes, self::VERSION_BYTES));
    }
}

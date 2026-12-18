<?php

namespace App\Domain\Vault;

/** Custo do Argon2id: operações e memória em bytes. */
final readonly class KdfCost
{
    public function __construct(public int $opslimit, public int $memlimit) {}
}

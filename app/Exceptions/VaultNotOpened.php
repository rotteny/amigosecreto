<?php

namespace App\Exceptions;

use RuntimeException;

/** O token não abre o envelope. Com o link certo, só acontece se o registro foi corrompido. */
final class VaultNotOpened extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('O token não abre este envelope.');
    }
}

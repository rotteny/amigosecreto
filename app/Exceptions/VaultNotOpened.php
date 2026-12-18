<?php

namespace App\Exceptions;

/** Token ou PIN errado: a autenticação do cofre não diz qual dos dois. */
final class VaultNotOpened extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('PIN incorreto.', 'pin');
    }
}

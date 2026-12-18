<?php

namespace App\Exceptions;

final class VaultClosed extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('Abra o cofre com o seu PIN para continuar.');
    }
}

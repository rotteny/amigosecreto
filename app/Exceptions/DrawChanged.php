<?php

namespace App\Exceptions;

final class DrawChanged extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('O sorteio mudou. Atualize a página.');
    }
}

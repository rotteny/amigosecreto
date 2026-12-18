<?php

namespace App\Exceptions;

final class GroupAlreadyDrawn extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('O sorteio já foi feito. Para mudar isto, o sorteio precisa ser desfeito.');
    }
}

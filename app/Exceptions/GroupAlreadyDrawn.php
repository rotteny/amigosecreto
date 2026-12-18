<?php

namespace App\Exceptions;

final class GroupAlreadyDrawn extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('O sorteio já foi feito. Desfaça o sorteio para mudar o grupo.');
    }
}

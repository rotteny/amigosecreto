<?php

namespace App\Exceptions;

final class GroupNotDrawn extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('O sorteio ainda não foi feito.');
    }
}

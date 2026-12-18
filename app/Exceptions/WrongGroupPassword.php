<?php

namespace App\Exceptions;

final class WrongGroupPassword extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('Senha do grupo incorreta.', 'password');
    }
}

<?php

namespace App\Exceptions;

final class GiftAlreadyReceived extends RuleViolation
{
    public function __construct()
    {
        parent::__construct('O recebimento deste presente já foi confirmado.');
    }
}

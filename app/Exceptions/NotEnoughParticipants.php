<?php

namespace App\Exceptions;

final class NotEnoughParticipants extends RuleViolation
{
    public function __construct(int $minimum)
    {
        parent::__construct("O sorteio precisa de pelo menos {$minimum} participantes.");
    }
}

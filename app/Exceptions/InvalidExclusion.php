<?php

namespace App\Exceptions;

final class InvalidExclusion extends RuleViolation
{
    public static function samePerson(): self
    {
        return new self('Escolha duas pessoas diferentes.', 'participant_b_id');
    }

    public static function outsideGroup(): self
    {
        return new self('As duas pessoas precisam estar no grupo.', 'participant_a_id');
    }
}

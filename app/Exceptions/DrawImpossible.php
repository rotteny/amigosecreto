<?php

namespace App\Exceptions;

final class DrawImpossible extends RuleViolation
{
    /** @param list<string> $blockedNames */
    public function __construct(public readonly array $blockedNames)
    {
        $names = implode(', ', $blockedNames);

        parent::__construct("As exclusões tornam o sorteio impossível. Reveja as regras de: {$names}.");
    }
}

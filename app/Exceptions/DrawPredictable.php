<?php

namespace App\Exceptions;

final class DrawPredictable extends RuleViolation
{
    /** @param list<string> $forcedNames */
    public function __construct(public readonly array $forcedNames)
    {
        $names = implode(', ', $forcedNames);

        parent::__construct("Com estas exclusões já dá para saber quem seria tirado por: {$names}. Retire alguma exclusão.");
    }
}

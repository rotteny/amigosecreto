<?php

namespace App\Domain\Draw;

final readonly class DrawFeasibility
{
    /** @param list<string> $blockedNames vazio quando só faltam participantes */
    public function __construct(public bool $feasible, public array $blockedNames = []) {}
}

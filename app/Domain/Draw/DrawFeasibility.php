<?php

namespace App\Domain\Draw;

/** Com gente de menos, não é viável e as duas listas vêm vazias. */
final readonly class DrawFeasibility
{
    /**
     * @param  list<string>  $blockedNames  conjunto que torna o sorteio impossível
     * @param  list<string>  $forcedNames  quem só teria um destino possível
     */
    public function __construct(
        public bool $feasible,
        public array $blockedNames = [],
        public array $forcedNames = [],
    ) {}
}

<?php

namespace App\Domain\Draw;

/** Resultado do emparelhamento: ou todos os pares, ou o conjunto que trava. */
final readonly class Matching
{
    /**
     * @param  array<string, string>  $pairs  quem cada id tirou
     * @param  list<string>  $blockedIds
     */
    private function __construct(public array $pairs, public array $blockedIds) {}

    /** @param array<string, string> $pairs */
    public static function complete(array $pairs): self
    {
        return new self($pairs, []);
    }

    /** @param list<string> $ids */
    public static function blockedBy(array $ids): self
    {
        return new self([], $ids);
    }

    public function isComplete(): bool
    {
        return $this->blockedIds === [];
    }
}

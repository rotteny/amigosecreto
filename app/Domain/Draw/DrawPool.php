<?php

namespace App\Domain\Draw;

/** Quem participa e quem não pode tirar quem. */
final readonly class DrawPool
{
    /**
     * @param  array<string, string>  $names  nome por id
     * @param  array<string, array<string, true>>  $forbidden  quem cada id não pode tirar
     */
    private function __construct(private array $names, private array $forbidden) {}

    /**
     * @param  array<string, string>  $names  nome por id
     * @param  iterable<array{string, string}>  $exclusions  pares de ids que não podem se tirar, nos dois sentidos
     */
    public static function make(array $names, iterable $exclusions = []): self
    {
        $forbidden = [];

        foreach (array_keys($names) as $id) {
            $forbidden[$id][$id] = true;
        }

        foreach ($exclusions as [$a, $b]) {
            $forbidden[$a][$b] = true;
            $forbidden[$b][$a] = true;
        }

        return new self($names, $forbidden);
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->names);
    }

    public function count(): int
    {
        return count($this->names);
    }

    public function allows(string $giver, string $receiver): bool
    {
        return ! isset($this->forbidden[$giver][$receiver]);
    }

    /**
     * @param  list<string>  $ids
     * @return list<string> em ordem alfabética
     */
    public function namesOf(array $ids): array
    {
        $names = array_map(fn (string $id): string => $this->names[$id], $ids);
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return $names;
    }
}

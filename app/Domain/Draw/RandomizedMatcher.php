<?php

namespace App\Domain\Draw;

use Random\Randomizer;

/**
 * Emparelhamento bipartido por caminhos aumentantes, com ordem aleatória.
 * Sempre termina e encontra uma solução se existir alguma.
 */
final readonly class RandomizedMatcher
{
    public function __construct(private Randomizer $randomizer = new Randomizer) {}

    public function match(DrawPool $pool): Matching
    {
        $options = $this->shuffledOptions($pool);
        $giverOf = [];

        foreach (array_keys($options) as $giver) {
            $visited = [];

            if (! $this->assign($giver, $options, $giverOf, $visited)) {
                return Matching::blockedBy($this->blockingSet($giver, $giverOf, $visited));
            }
        }

        return Matching::complete(array_flip($giverOf));
    }

    /** @return array<string, list<string>> quem cada pessoa pode tirar */
    private function shuffledOptions(DrawPool $pool): array
    {
        $options = [];

        foreach ($this->randomizer->shuffleArray($pool->ids()) as $giver) {
            $allowed = array_filter($pool->ids(), fn (string $receiver): bool => $pool->allows($giver, $receiver));
            $options[$giver] = $this->randomizer->shuffleArray($allowed);
        }

        return $options;
    }

    /**
     * @param  array<string, list<string>>  $options
     * @param  array<string, string>  $giverOf  por quem cada pessoa foi tirada até aqui
     * @param  array<string, true>  $visited
     */
    private function assign(string $giver, array $options, array &$giverOf, array &$visited): bool
    {
        foreach ($options[$giver] as $receiver) {
            if (isset($visited[$receiver])) {
                continue;
            }

            $visited[$receiver] = true;

            if (! isset($giverOf[$receiver]) || $this->assign($giverOf[$receiver], $options, $giverOf, $visited)) {
                $giverOf[$receiver] = $giver;

                return true;
            }
        }

        return false;
    }

    /**
     * Violação de Hall: estas pessoas, juntas, só podem tirar $visited, que tem uma a menos.
     *
     * @param  array<string, string>  $giverOf
     * @param  array<string, true>  $visited
     * @return list<string>
     */
    private function blockingSet(string $unmatched, array $giverOf, array $visited): array
    {
        return [$unmatched, ...array_values(array_intersect_key($giverOf, $visited))];
    }
}

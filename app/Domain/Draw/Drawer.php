<?php

namespace App\Domain\Draw;

use App\Exceptions\DrawImpossible;
use App\Exceptions\NotEnoughParticipants;
use Random\Randomizer;

final readonly class Drawer
{
    public const int MIN_PARTICIPANTS = 3;

    private const int REJECTION_ATTEMPTS = 200;

    public function __construct(
        private RandomizedMatcher $matcher = new RandomizedMatcher,
        private Randomizer $randomizer = new Randomizer,
    ) {}

    /**
     * @return array<string, string> id de quem foi tirado, por id de quem presenteia
     *
     * @throws NotEnoughParticipants
     * @throws DrawImpossible
     */
    public function draw(DrawPool $pool): array
    {
        if ($pool->count() < self::MIN_PARTICIPANTS) {
            throw new NotEnoughParticipants(self::MIN_PARTICIPANTS);
        }

        return $this->drawByRejection($pool) ?? $this->drawByMatching($pool);
    }

    public function check(DrawPool $pool): DrawFeasibility
    {
        if ($pool->count() < self::MIN_PARTICIPANTS) {
            return new DrawFeasibility(feasible: false);
        }

        $matching = $this->matcher->match($pool);

        return new DrawFeasibility($matching->isComplete(), $pool->namesOf($matching->blockedIds));
    }

    /**
     * Permutações uniformes até uma respeitar as regras: todo resultado válido é igualmente provável.
     *
     * @return array<string, string>|null
     */
    private function drawByRejection(DrawPool $pool): ?array
    {
        $givers = $pool->ids();

        for ($attempt = 0; $attempt < self::REJECTION_ATTEMPTS; $attempt++) {
            $pairs = array_combine($givers, $this->randomizer->shuffleArray($givers));

            if (array_all($pairs, fn (string $receiver, string $giver): bool => $pool->allows($giver, $receiver))) {
                return $pairs;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    private function drawByMatching(DrawPool $pool): array
    {
        $matching = $this->matcher->match($pool);

        if (! $matching->isComplete()) {
            throw new DrawImpossible($pool->namesOf($matching->blockedIds));
        }

        return $matching->pairs;
    }
}

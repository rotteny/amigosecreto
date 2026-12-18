<?php

namespace App\Domain\Draw;

use App\Exceptions\DrawImpossible;
use App\Exceptions\DrawPredictable;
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
     * @throws DrawPredictable
     */
    public function draw(DrawPool $pool): array
    {
        if ($pool->count() < self::MIN_PARTICIPANTS) {
            throw new NotEnoughParticipants(self::MIN_PARTICIPANTS);
        }

        $matching = $this->matcher->match($pool);
        $feasibility = $this->analyse($pool, $matching);

        if ($feasibility->blockedNames !== []) {
            throw new DrawImpossible($feasibility->blockedNames);
        }

        if ($feasibility->forcedNames !== []) {
            throw new DrawPredictable($feasibility->forcedNames);
        }

        return $this->drawByRejection($pool) ?? $matching->pairs;
    }

    public function check(DrawPool $pool): DrawFeasibility
    {
        if ($pool->count() < self::MIN_PARTICIPANTS) {
            return new DrawFeasibility(feasible: false);
        }

        return $this->analyse($pool, $this->matcher->match($pool));
    }

    private function analyse(DrawPool $pool, Matching $matching): DrawFeasibility
    {
        $forcedIds = $matching->isComplete() ? ForcedPairs::of($pool, $matching->pairs) : [];

        return new DrawFeasibility(
            feasible: $matching->isComplete() && $forcedIds === [],
            blockedNames: $pool->namesOf($matching->blockedIds),
            forcedNames: $pool->namesOf($forcedIds),
        );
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
}

<?php

namespace App\Actions;

use App\Domain\Draw\Drawer;
use App\Domain\Vault\MatchPayload;
use App\Domain\Vault\Vault;
use App\Exceptions\DrawImpossible;
use App\Exceptions\DrawPredictable;
use App\Exceptions\NotEnoughParticipants;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use SensitiveParameter;

/** Sorteia ou refaz o sorteio. Não devolve os pares: eles só existem dentro dos envelopes. */
final readonly class DrawGroup
{
    public function __construct(private Drawer $drawer, private Vault $vault) {}

    /**
     * @throws NotEnoughParticipants
     * @throws DrawImpossible
     * @throws DrawPredictable
     */
    public function handle(Group $group): void
    {
        GroupTransaction::run($group, function (Group $group): void {
            $group->removeThoseWhoLeft();
            $pairs = $this->drawer->draw($group->drawPool());

            $group->eraseDrawTraces();
            $group->forceFill([
                'draw_version' => $group->draw_version + 1,
                'drawn_at' => now(),
                'locked_at' => $group->locked_at ?? now(),
            ])->save();

            $this->sealMatches($group, $pairs);
        });
    }

    /** @param array<string, string> $pairs */
    private function sealMatches(Group $group, #[SensitiveParameter] array $pairs): void
    {
        $group->participants()->get()->each(function (Participant $giver) use ($group, $pairs): void {
            $payload = new MatchPayload($group->draw_version, $pairs[$giver->id]);

            $giver->forceFill(['sealed_match' => $this->vault->seal($giver->public_key, $payload)])->save();
        });
    }
}

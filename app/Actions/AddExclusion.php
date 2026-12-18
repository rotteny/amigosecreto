<?php

namespace App\Actions;

use App\Exceptions\GroupAlreadyDrawn;
use App\Exceptions\InvalidExclusion;
use App\Models\Exclusion;
use App\Models\Group;
use App\Support\GroupTransaction;

/**
 * Aceita uma exclusão que torne o sorteio impossível: outras pessoas ainda podem entrar.
 * Quem avisa o organizador é Drawer::check().
 */
final class AddExclusion
{
    /**
     * @throws GroupAlreadyDrawn
     * @throws InvalidExclusion
     */
    public function handle(Group $group, string $participantId, string $otherParticipantId): Exclusion
    {
        if ($participantId === $otherParticipantId) {
            throw InvalidExclusion::samePerson();
        }

        $ids = [$participantId, $otherParticipantId];
        sort($ids, SORT_STRING);

        return GroupTransaction::run($group, function (Group $group) use ($ids): Exclusion {
            $group->ensureNotDrawn();

            if ($group->participants()->whereKey($ids)->count() !== count($ids)) {
                throw InvalidExclusion::outsideGroup();
            }

            return $group->exclusions()->firstOrCreate(['participant_a_id' => $ids[0], 'participant_b_id' => $ids[1]]);
        });
    }
}

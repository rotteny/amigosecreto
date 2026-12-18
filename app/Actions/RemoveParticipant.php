<?php

namespace App\Actions;

use App\Exceptions\GroupAlreadyDrawn;
use App\Models\Group;
use App\Support\GroupTransaction;

final class RemoveParticipant
{
    /** @throws GroupAlreadyDrawn */
    public function handle(Group $group, string $participantId): void
    {
        GroupTransaction::run($group, function (Group $group) use ($participantId): void {
            $group->ensureNotDrawn();
            $group->participants()->findOrFail($participantId)->delete();
        });
    }
}

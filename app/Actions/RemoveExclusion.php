<?php

namespace App\Actions;

use App\Exceptions\GroupAlreadyDrawn;
use App\Models\Group;
use App\Support\GroupTransaction;

final class RemoveExclusion
{
    /** @throws GroupAlreadyDrawn */
    public function handle(Group $group, int $exclusionId): void
    {
        GroupTransaction::run($group, function (Group $group) use ($exclusionId): void {
            $group->ensureNotDrawn();
            $group->exclusions()->findOrFail($exclusionId)->delete();
        });
    }
}

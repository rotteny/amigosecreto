<?php

namespace App\Actions;

use App\Exceptions\GroupAlreadyDrawn;
use App\Models\Group;
use App\Support\GroupTransaction;

final class SetGroupLock
{
    /** @throws GroupAlreadyDrawn */
    public function handle(Group $group, bool $locked): void
    {
        GroupTransaction::run($group, function (Group $group) use ($locked): void {
            $group->ensureNotDrawn();
            $group->forceFill(['locked_at' => $locked ? ($group->locked_at ?? now()) : null])->save();
        });
    }
}

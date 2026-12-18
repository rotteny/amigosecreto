<?php

namespace App\Actions;

use App\Models\Group;
use App\Support\GroupTransaction;

/** O grupo continua trancado e draw_version não volta: cofres abertos antes ficam inválidos para sempre. */
final class UndoDraw
{
    public function handle(Group $group): void
    {
        GroupTransaction::run($group, function (Group $group): void {
            $group->eraseDrawTraces();
            $group->forceFill(['drawn_at' => null])->save();
        });
    }
}

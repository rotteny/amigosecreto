<?php

namespace App\Actions;

use App\Models\Group;
use App\Support\GroupTransaction;

/** O grupo continua trancado e draw_version não volta: ela mostra quantas vezes houve sorteio. */
final class UndoDraw
{
    public function handle(Group $group): void
    {
        GroupTransaction::run($group, function (Group $group): void {
            $group->removeThoseWhoLeft();
            $group->eraseDrawTraces();
            $group->forceFill(['drawn_at' => null])->save();
        });
    }
}

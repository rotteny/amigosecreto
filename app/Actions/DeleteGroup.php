<?php

namespace App\Actions;

use App\Models\Group;
use App\Support\GroupTransaction;
use App\Support\WalCheckpoint;

/** As chaves estrangeiras em cascata levam participantes, exclusões, desejos e mensagens. */
final class DeleteGroup
{
    public function handle(Group $group): void
    {
        GroupTransaction::run($group, function (Group $group): void {
            $group->delete();
        });

        WalCheckpoint::run();
    }
}

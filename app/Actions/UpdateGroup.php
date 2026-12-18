<?php

namespace App\Actions;

use App\Models\Group;
use App\Support\GroupTransaction;

final class UpdateGroup
{
    public function handle(Group $group, GroupDetails $details): void
    {
        GroupTransaction::run($group, fn (Group $group): bool => $group->update($details->toColumns()));
    }
}

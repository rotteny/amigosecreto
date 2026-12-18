<?php

namespace App\Actions;

use App\Exceptions\WishLimitReached;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;

final class AddWish
{
    /**
     * @param  array{title: string, description?: string|null, links: list<string>}  $wish
     *
     * @throws WishLimitReached
     */
    public function handle(Participant $participant, array $wish): void
    {
        GroupTransaction::run($participant->group, function (Group $group) use ($participant, $wish): void {
            $current = $group->participants()->findOrFail($participant->id);

            if ($current->wishes()->count() >= Participant::MAX_WISHES) {
                throw new WishLimitReached(Participant::MAX_WISHES);
            }

            $current->wishes()->create($wish);
        });
    }
}

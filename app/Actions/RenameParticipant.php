<?php

namespace App\Actions;

use App\Exceptions\GroupAlreadyDrawn;
use App\Exceptions\JoinRefused;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use Illuminate\Support\Str;

final class RenameParticipant
{
    /**
     * @throws GroupAlreadyDrawn
     * @throws JoinRefused
     */
    public function handle(Participant $participant, string $name): void
    {
        GroupTransaction::run($participant->group, function (Group $group) use ($participant, $name): void {
            $group->ensureNotDrawn();

            $isTaken = $group->participants()
                ->whereKeyNot($participant->id)
                ->where('name_key', Participant::nameKey($group->id, $name))
                ->exists();

            if ($isTaken) {
                throw JoinRefused::nameTaken();
            }

            $group->participants()->findOrFail($participant->id)->update(['name' => Str::squish($name)]);
        });
    }
}

<?php

namespace App\Actions;

use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use App\Support\WalCheckpoint;

/**
 * A pessoa apaga os próprios dados. Depois do sorteio o nome fica, porque quem a tirou
 * depende dele, e ficam as mensagens que ela mandou a quem tirou: se sumissem, essa
 * pessoa descobriria quem a presenteia.
 */
final class EraseParticipant
{
    /** @return bool true se a pessoa saiu do grupo; false se o sorteio já foi feito e o nome ficou */
    public function handle(Participant $participant): bool
    {
        $hasLeftGroup = GroupTransaction::run($participant->group, function (Group $group) use ($participant): bool {
            $current = $group->participants()->findOrFail($participant->id);

            if (! $group->isDrawn()) {
                return (bool) $current->delete();
            }

            $this->eraseKeepingName($current);

            return false;
        });

        WalCheckpoint::run();

        return $hasLeftGroup;
    }

    private function eraseKeepingName(Participant $participant): void
    {
        $participant->wishes()->delete();
        $participant->messages()->delete();
        $participant->forceFill([
            'address' => null,
            'delivery_notes' => null,
            'tracking_code' => null,
            'left' => true,
        ])->save();
    }
}

<?php

namespace App\Actions;

use App\Enums\GiftStatus;
use App\Exceptions\DrawChanged;
use App\Exceptions\GroupNotDrawn;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;

/** Vale em qualquer status: presente entregue em mãos pode nunca ter sido marcado como enviado. */
final class ConfirmGiftReceived
{
    /** @throws GroupNotDrawn
     * @throws DrawChanged
     */
    public function handle(Participant $receiver, int $drawVersion): void
    {
        GroupTransaction::run($receiver->group, function (Group $group) use ($receiver, $drawVersion): void {
            $group->ensureDrawVersion($drawVersion);
            $group->ensureDrawn();
            $group->participants()->findOrFail($receiver->id)->update(['gift_status' => GiftStatus::Received]);
        });
    }
}

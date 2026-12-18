<?php

namespace App\Actions;

use App\Enums\GiftStatus;
use App\Exceptions\GiftAlreadyReceived;
use App\Exceptions\GroupNotDrawn;
use App\Exceptions\VaultClosed;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use App\Support\VaultSession;

/** Quem presenteia avisa que comprou ou enviou. */
final readonly class UpdateGift
{
    public function __construct(private VaultSession $vaultSession) {}

    /**
     * @throws GroupNotDrawn
     * @throws VaultClosed
     * @throws GiftAlreadyReceived
     */
    public function handle(Participant $giver, GiftStatus $status, ?string $trackingCode): void
    {
        GroupTransaction::run($giver->group, function (Group $group) use ($giver, $status, $trackingCode): void {
            $group->ensureDrawn();
            $receiver = $this->vaultSession->receiverOrFail($giver, $group);

            if ($receiver->gift_status === GiftStatus::Received) {
                throw new GiftAlreadyReceived;
            }

            $receiver->update([
                'gift_status' => $status,
                'tracking_code' => $status === GiftStatus::Shipped ? $trackingCode : null,
            ]);
        });
    }
}

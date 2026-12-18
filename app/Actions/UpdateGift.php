<?php

namespace App\Actions;

use App\Enums\GiftStatus;
use App\Exceptions\DrawChanged;
use App\Exceptions\GiftAlreadyReceived;
use App\Exceptions\GroupNotDrawn;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use SensitiveParameter;

/** Quem presenteia avisa que comprou ou enviou. */
final readonly class UpdateGift
{
    public function __construct(private FindMatch $findMatch) {}

    /**
     * @throws GroupNotDrawn
     * @throws DrawChanged
     * @throws GiftAlreadyReceived
     */
    public function handle(
        Participant $giver,
        #[SensitiveParameter] string $token,
        GiftStatus $status,
        ?string $trackingCode,
        int $drawVersion,
    ): void {
        GroupTransaction::run($giver->group, function (Group $group) use ($giver, $token, $status, $trackingCode, $drawVersion): void {
            $group->ensureDrawVersion($drawVersion);
            $group->ensureDrawn();
            $current = $group->participants()->findOrFail($giver->id);
            $receiver = $this->findMatch->handle($current, $token) ?? throw new GroupNotDrawn;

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

<?php

namespace App\Actions;

use App\Enums\MessageSide;
use App\Exceptions\GroupNotDrawn;
use App\Exceptions\VaultClosed;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use App\Support\VaultSession;

final readonly class SendMessage
{
    public function __construct(private VaultSession $vaultSession) {}

    /**
     * @throws GroupNotDrawn
     * @throws VaultClosed
     */
    public function handle(Participant $author, MessageSide $side, string $body): void
    {
        GroupTransaction::run($author->group, function (Group $group) use ($author, $side, $body): void {
            $group->ensureDrawn();

            $receiver = match ($side) {
                MessageSide::Giver => $this->vaultSession->receiverOrFail($author, $group),
                MessageSide::Receiver => $author,
            };

            $receiver->messages()->create(['side' => $side, 'body' => $body]);
        });
    }
}

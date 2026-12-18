<?php

namespace App\Actions;

use App\Enums\MessageSide;
use App\Exceptions\DrawChanged;
use App\Exceptions\GroupNotDrawn;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use SensitiveParameter;

final readonly class SendMessage
{
    public function __construct(private FindMatch $findMatch) {}

    /** @throws GroupNotDrawn
     * @throws DrawChanged
     */
    public function handle(
        Participant $author,
        #[SensitiveParameter] string $token,
        MessageSide $side,
        #[SensitiveParameter] string $body,
        int $drawVersion,
    ): void {
        GroupTransaction::run($author->group, function (Group $group) use ($author, $token, $side, $body, $drawVersion): void {
            $group->ensureDrawVersion($drawVersion);
            $group->ensureDrawn();
            $current = $group->participants()->findOrFail($author->id);

            $receiver = match ($side) {
                MessageSide::Giver => $this->findMatch->handle($current, $token) ?? throw new GroupNotDrawn,
                MessageSide::Receiver => $current,
            };

            $receiver->messages()->create(['side' => $side, 'body' => $body]);
        });
    }
}

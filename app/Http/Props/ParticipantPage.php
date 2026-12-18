<?php

namespace App\Http\Props;

use App\Models\Message;
use App\Models\Participant;
use App\Models\Wish;
use App\Support\VaultSession;
use SensitiveParameter;

final readonly class ParticipantPage
{
    public function __construct(private VaultSession $vaultSession) {}

    /** @return array<string, mixed> */
    public function of(Participant $me, #[SensitiveParameter] string $token, bool $justJoined): array
    {
        $group = $me->group;

        return [
            'group' => GroupSummary::of($group),
            'personal_url' => route('participant.show', $token),
            'just_joined' => $justJoined,
            'me' => $this->profile($me),
            'participants' => $group->participants()->orderBy('name_key')->pluck('name')->all(),
            'receiving' => $group->isDrawn() ? $this->exchange($me) : null,
            'vault' => $this->vault($this->vaultSession->receiver($me, $group)),
        ];
    }

    /** @return array{open: bool, match: array<string, mixed>|null} */
    private function vault(#[SensitiveParameter] ?Participant $receiver): array
    {
        return [
            'open' => $receiver !== null,
            'match' => $receiver === null ? null : [...$this->profile($receiver), ...$this->exchange($receiver)],
        ];
    }

    /** @return array<string, mixed> */
    private function profile(Participant $participant): array
    {
        return [
            'name' => $participant->name,
            'wishes' => $participant->wishes()->orderBy('id')->get()
                ->map(fn (Wish $wish): array => $wish->only(['id', 'title', 'description', 'links']))
                ->all(),
            'address' => $participant->address,
            'delivery_notes' => $participant->delivery_notes,
        ];
    }

    /** @return array<string, mixed> o presente que $receiver vai receber e a conversa sobre ele */
    private function exchange(Participant $receiver): array
    {
        return [
            'gift' => [
                'status' => $receiver->gift_status->value,
                'tracking_code' => $receiver->tracking_code,
            ],
            'messages' => $receiver->messages()->orderBy('id')->get()
                ->map(fn (Message $message): array => [
                    'id' => $message->id,
                    'side' => $message->side->value,
                    'body' => $message->body,
                    'created_at' => $message->created_at->toIso8601String(),
                ])
                ->all(),
        ];
    }
}

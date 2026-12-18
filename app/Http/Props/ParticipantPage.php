<?php

namespace App\Http\Props;

use App\Actions\FindMatch;
use App\Models\Exclusion;
use App\Models\Group;
use App\Models\Message;
use App\Models\Participant;
use App\Models\Wish;
use Inertia\Inertia;
use SensitiveParameter;

final readonly class ParticipantPage
{
    public function __construct(private FindMatch $findMatch) {}

    /** @return array<string, mixed> */
    public function of(Participant $me, #[SensitiveParameter] string $token, bool $justJoined): array
    {
        $group = $me->group;

        // Closures: a atualização automática pede só parte das props, e o resto não é calculado.
        return [
            'group' => GroupSummary::of($group),
            'personal_url' => route('participant.show', $token),
            'just_joined' => $justJoined,
            'me' => fn (): array => $this->profile($me),
            'participants' => fn (): array => $group->participantsByName()->pluck('name')->all(),
            'exclusions' => fn (): array => $this->exclusions($group),
            'receiving' => fn (): ?array => $group->isDrawn() ? $this->exchange($me) : null,
            // Só vai quando a tela pede: a carga inicial não pode estragar a revelação.
            'match' => Inertia::optional(fn (): ?array => $this->match($me, $token)),
        ];
    }

    /** @return array<string, mixed>|null */
    private function match(Participant $me, #[SensitiveParameter] string $token): ?array
    {
        $receiver = $this->findMatch->handle($me, $token);

        return $receiver === null ? null : [...$this->profile($receiver), ...$this->exchange($receiver)];
    }

    /** @return array<int, array{a: string, b: string}> as regras do sorteio, para o grupo poder conferir */
    private function exclusions(Group $group): array
    {
        return $group->exclusions()->with(['participantA', 'participantB'])->orderBy('id')->get()
            ->map(fn (Exclusion $exclusion): array => [
                'a' => $exclusion->participantA->name,
                'b' => $exclusion->participantB->name,
            ])
            ->all();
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
            'messages' => $receiver->messages()->orderBy('position')->get()
                ->map(fn (Message $message): array => [
                    'id' => $message->id,
                    'side' => $message->side->value,
                    'body' => $message->body,
                    'created_at' => $message->created_at->toDateString(),
                ])
                ->all(),
        ];
    }
}

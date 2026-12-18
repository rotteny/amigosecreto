<?php

namespace App\Http\Props;

use App\Domain\Draw\Drawer;
use App\Models\Exclusion;
use App\Models\Group;
use App\Models\Participant;
use SensitiveParameter;

/** Só o que o organizador pode ver: nem desejos, nem endereço, nem mensagens, nem status de presente. */
final readonly class OrganizerPage
{
    public function __construct(private Drawer $drawer) {}

    /** @return array<string, mixed> */
    public function of(Group $group, #[SensitiveParameter] string $adminToken): array
    {
        $feasibility = $this->drawer->check($group->drawPool());

        return [
            'group' => GroupSummary::of($group),
            'admin_url' => route('organizer.show', $adminToken),
            'join_url' => route('join.show', $group->code),
            'min_participants' => Drawer::MIN_PARTICIPANTS,
            'participants' => $this->participants($group),
            'exclusions' => $this->exclusions($group),
            'feasibility' => [
                'feasible' => $feasibility->feasible,
                'blocked_names' => $feasibility->blockedNames,
                'forced_names' => $feasibility->forcedNames,
            ],
        ];
    }

    /**
     * Depois do sorteio as contagens somem: mudanças ali poderiam apontar quem agiu.
     *
     * @return list<array{id: string, name: string, wishes_count: int|null, has_address: bool|null}>
     */
    private function participants(Group $group): array
    {
        return array_values($group->participantsByName()
            ->map(fn (Participant $participant): array => [
                ...$this->person($participant),
                'wishes_count' => $group->isDrawn() ? null : (int) $participant->getAttribute('wishes_count'),
                'has_address' => $group->isDrawn() ? null : filled($participant->address),
            ])
            ->all());
    }

    /** @return list<array{id: int, a: array{id: string, name: string}, b: array{id: string, name: string}}> */
    private function exclusions(Group $group): array
    {
        return array_values($group->exclusions()->with(['participantA', 'participantB'])->orderBy('id')->get()
            ->map(fn (Exclusion $exclusion): array => [
                'id' => $exclusion->id,
                'a' => $this->person($exclusion->participantA),
                'b' => $this->person($exclusion->participantB),
            ])
            ->all());
    }

    /** @return array{id: string, name: string} */
    private function person(Participant $participant): array
    {
        return ['id' => $participant->id, 'name' => $participant->name];
    }
}

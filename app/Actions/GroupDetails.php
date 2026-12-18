<?php

namespace App\Actions;

use Carbon\CarbonInterface;

/** Os dados do grupo que o organizador escolhe e pode editar depois. */
final readonly class GroupDetails
{
    public function __construct(
        public string $name,
        public CarbonInterface|string $eventDate,
        public ?string $rules = null,
        public ?int $giftValueCents = null,
        public ?string $location = null,
        public CarbonInterface|string|null $joinDeadline = null,
    ) {}

    /** @return array<string, CarbonInterface|int|string|null> */
    public function toColumns(): array
    {
        return [
            'name' => $this->name,
            'event_date' => $this->eventDate,
            'rules' => $this->rules,
            'gift_value_cents' => $this->giftValueCents,
            'location' => $this->location,
            'join_deadline' => $this->joinDeadline,
        ];
    }
}

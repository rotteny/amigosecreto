<?php

namespace App\Http\Props;

use App\Models\Group;

final class GroupSummary
{
    /** @return array<string, mixed> */
    public static function of(Group $group): array
    {
        return [
            'code' => $group->code,
            'name' => $group->name,
            'rules' => $group->rules,
            'gift_value_cents' => $group->gift_value_cents,
            'location' => $group->location,
            'join_deadline' => $group->join_deadline?->toDateString(),
            'event_date' => $group->event_date->toDateString(),
            'has_password' => $group->hasPassword(),
            'locked' => $group->isLocked(),
            'drawn' => $group->isDrawn(),
            'draw_version' => $group->draw_version,
            'participants_count' => $group->participants()->count(),
        ];
    }
}

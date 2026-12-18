<?php

namespace App\Http\Props;

use App\Models\Group;

final class JoinPage
{
    /** @return array<string, mixed> */
    public static function of(?string $code, ?Group $group): array
    {
        if ($group === null) {
            return ['code' => $code, 'group' => null];
        }

        $block = $group->joinBlock();

        return [
            'code' => $group->code,
            'group' => [
                'name' => $group->name,
                'has_password' => $group->hasPassword(),
                'joinable' => $block === null,
                'reason' => $block?->message(),
            ],
        ];
    }
}

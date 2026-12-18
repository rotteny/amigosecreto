<?php

namespace App\Actions;

use App\Models\Group;

/** As chaves estrangeiras em cascata levam participantes, exclusões, desejos e mensagens. */
final class PurgeExpiredGroups
{
    /** @return int grupos apagados */
    public function handle(): int
    {
        $lastExpiredDate = today()->subDays((int) config('amigosecreto.purge_after_days'));

        return Group::query()->whereDate('event_date', '<=', $lastExpiredDate)->toBase()->delete();
    }
}

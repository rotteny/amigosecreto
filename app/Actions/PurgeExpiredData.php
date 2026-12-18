<?php

namespace App\Actions;

use App\Models\Group;
use App\Models\Participant;
use App\Support\WalCheckpoint;

/** Aplica os prazos de guarda de config/amigosecreto.php. */
final class PurgeExpiredData
{
    /** @return int grupos apagados */
    public function handle(): int
    {
        $this->purgeDeliveryData();
        $purged = $this->purgeGroups();

        WalCheckpoint::run();

        return $purged;
    }

    private function purgeDeliveryData(): void
    {
        $lastDate = today()->subDays(config()->integer('amigosecreto.retention.delivery_data_days'));

        Participant::query()
            ->whereIn('group_id', Group::query()->whereDate('event_date', '<=', $lastDate)->select('id'))
            ->toBase()
            ->update(['address' => null, 'delivery_notes' => null, 'tracking_code' => null]);
    }

    private function purgeGroups(): int
    {
        $lastEventDate = today()->subDays(config()->integer('amigosecreto.retention.group_days'));
        $lastCreation = now()->subMonths(config()->integer('amigosecreto.retention.group_max_months'));

        return Group::query()
            ->whereDate('event_date', '<=', $lastEventDate)
            ->orWhere('created_at', '<=', $lastCreation)
            ->toBase()
            ->delete();
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Group;

class UpdateGroupRequest extends GroupRequest
{
    /** Depois do evento ainda dá para corrigir os outros dados sem mexer na data. */
    protected function earliestEventDate(): string
    {
        return today()->min($this->group()->event_date)->toDateString();
    }

    protected function latestEventDate(): string
    {
        return $this->group()->created_at->addYear()->toDateString();
    }

    private function group(): Group
    {
        /** @var Group $group */
        $group = $this->route('adminToken');

        return $group;
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Group;

class UpdateGroupRequest extends GroupRequest
{
    /** Depois do evento ainda dá para corrigir os outros dados sem mexer na data. */
    protected function earliestEventDate(): string
    {
        /** @var Group $group */
        $group = $this->route('adminToken');

        return today()->min($group->event_date)->toDateString();
    }
}

<?php

namespace App\Http\Requests;

class StoreExclusionRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'participant_a_id' => ['required', 'string'],
            'participant_b_id' => ['required', 'string'],
        ];
    }
}

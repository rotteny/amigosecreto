<?php

namespace App\Http\Requests;

class DeliveryRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'address' => ['nullable', 'string', 'max:500'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

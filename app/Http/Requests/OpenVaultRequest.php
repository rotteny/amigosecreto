<?php

namespace App\Http\Requests;

class OpenVaultRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pin' => ['bail', 'required', 'string', 'digits:6'],
        ];
    }
}

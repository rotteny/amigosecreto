<?php

namespace App\Http\Requests;

class JoinGroupRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:60'],
            'password' => ['nullable', 'string', 'max:72', 'not_regex:/\x00/'],
            'pin' => ['bail', 'required', 'string', 'digits:6', 'confirmed'],
        ];
    }
}

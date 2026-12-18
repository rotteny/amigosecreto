<?php

namespace App\Http\Requests;

class JoinGroupRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
            'name' => NameRequest::RULES,
            'password' => ['nullable', 'string', 'max:72', 'not_regex:/\x00/'],
        ];
    }
}

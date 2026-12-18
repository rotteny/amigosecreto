<?php

namespace App\Http\Requests;

class NameRequest extends PageRequest
{
    public const array RULES = ['required', 'string', 'max:60'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['name' => self::RULES];
    }
}

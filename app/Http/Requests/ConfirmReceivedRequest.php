<?php

namespace App\Http\Requests;

class ConfirmReceivedRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['draw_version' => self::DRAW_VERSION_RULES];
    }
}

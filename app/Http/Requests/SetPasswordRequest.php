<?php

namespace App\Http\Requests;

class SetPasswordRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['present', ...PasswordRules::optional()],
        ];
    }
}

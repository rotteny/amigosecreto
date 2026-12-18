<?php

namespace App\Http\Requests;

class StoreGroupRequest extends GroupRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'password' => PasswordRules::optional()];
    }

    protected function earliestEventDate(): string
    {
        return today()->toDateString();
    }
}

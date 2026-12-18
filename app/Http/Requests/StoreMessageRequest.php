<?php

namespace App\Http\Requests;

use App\Enums\MessageSide;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'side' => ['required', Rule::enum(MessageSide::class)],
            'body' => ['required', 'string', 'max:1000'],
        ];
    }

    public function side(): MessageSide
    {
        return MessageSide::from($this->validated('side'));
    }
}

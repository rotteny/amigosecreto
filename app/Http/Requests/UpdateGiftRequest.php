<?php

namespace App\Http\Requests;

use App\Enums\GiftStatus;
use Illuminate\Validation\Rule;

class UpdateGiftRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'draw_version' => self::DRAW_VERSION_RULES,
            'status' => ['required', Rule::enum(GiftStatus::class)->only([GiftStatus::Bought, GiftStatus::Shipped])],
            'tracking_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function status(): GiftStatus
    {
        return GiftStatus::from($this->validated('status'));
    }
}

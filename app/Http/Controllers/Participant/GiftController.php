<?php

namespace App\Http\Controllers\Participant;

use App\Actions\UpdateGift;
use App\Enums\GiftStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGiftRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

/** O presente que eu dou. */
class GiftController extends Controller
{
    public function update(UpdateGiftRequest $request, Participant $me, UpdateGift $updateGift): RedirectResponse
    {
        $updateGift->handle($me, $this->secretToken($request, 'token'), $request->status(), $request->validated('tracking_code'), $request->drawVersion());

        return $this->done($request->status() === GiftStatus::Shipped
            ? 'Avisamos que o presente foi enviado.'
            : 'Avisamos que o presente foi comprado.');
    }
}

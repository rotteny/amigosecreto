<?php

namespace App\Http\Controllers\Participant;

use App\Actions\UpdateGift;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGiftRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

/** O presente que eu dou: exige cofre aberto. */
class GiftController extends Controller
{
    public function update(UpdateGiftRequest $request, Participant $me, UpdateGift $updateGift): RedirectResponse
    {
        $updateGift->handle($me, $request->status(), $request->validated('tracking_code'));

        return $this->done('Situação do presente atualizada.');
    }
}

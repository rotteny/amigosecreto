<?php

namespace App\Http\Controllers\Participant;

use App\Actions\ConfirmGiftReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmReceivedRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

/** O presente que eu recebo. */
class ReceivedGiftController extends Controller
{
    public function update(ConfirmReceivedRequest $request, Participant $me, ConfirmGiftReceived $confirmReceived): RedirectResponse
    {
        $confirmReceived->handle($me, $request->drawVersion());

        return $this->done('Avisamos quem tirou você que o presente chegou.');
    }
}

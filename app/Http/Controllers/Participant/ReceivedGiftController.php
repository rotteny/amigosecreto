<?php

namespace App\Http\Controllers\Participant;

use App\Actions\ConfirmGiftReceived;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

/** O presente que eu recebo. */
class ReceivedGiftController extends Controller
{
    public function update(Participant $me, ConfirmGiftReceived $confirmReceived): RedirectResponse
    {
        $confirmReceived->handle($me);

        return $this->done('Recebimento confirmado.');
    }
}

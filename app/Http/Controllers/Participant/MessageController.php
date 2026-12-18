<?php

namespace App\Http\Controllers\Participant;

use App\Actions\SendMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    public function store(StoreMessageRequest $request, Participant $me, SendMessage $sendMessage): RedirectResponse
    {
        $sendMessage->handle($me, $this->secretToken($request, 'token'), $request->side(), $request->validated('body'), $request->drawVersion());

        return $this->done('Mensagem enviada.');
    }
}

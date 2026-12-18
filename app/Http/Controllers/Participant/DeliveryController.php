<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

class DeliveryController extends Controller
{
    public function update(DeliveryRequest $request, Participant $me): RedirectResponse
    {
        $me->update($request->validated());

        return $this->done('Dados de entrega salvos.');
    }
}

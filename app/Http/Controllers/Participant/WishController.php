<?php

namespace App\Http\Controllers\Participant;

use App\Actions\AddWish;
use App\Http\Controllers\Controller;
use App\Http\Requests\WishRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;

class WishController extends Controller
{
    public function store(WishRequest $request, Participant $me, AddWish $addWish): RedirectResponse
    {
        $addWish->handle($me, $request->wish());

        return $this->done('Desejo adicionado.');
    }

    public function update(WishRequest $request, Participant $me, int $wish): RedirectResponse
    {
        $me->wishes()->findOrFail($wish)->update($request->wish());

        return $this->done('Desejo atualizado.');
    }

    public function destroy(Participant $me, int $wish): RedirectResponse
    {
        $me->wishes()->findOrFail($wish)->delete();

        return $this->done('Desejo removido.');
    }
}

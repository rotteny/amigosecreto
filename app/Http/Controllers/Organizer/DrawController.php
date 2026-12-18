<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\DrawGroup;
use App\Actions\UndoDraw;
use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;

class DrawController extends Controller
{
    public function store(Group $group, DrawGroup $drawGroup): RedirectResponse
    {
        $drawGroup->handle($group);

        return $this->done('Sorteio feito! Cada pessoa já pode ver quem tirou no próprio link.');
    }

    public function destroy(Group $group, UndoDraw $undoDraw): RedirectResponse
    {
        $undoDraw->handle($group);

        return $this->done('Sorteio desfeito.');
    }
}

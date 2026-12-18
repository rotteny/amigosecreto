<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JoinController;
use App\Http\Props\ParticipantPage;
use App\Models\Participant;
use App\Support\ShareMeta;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function show(Request $request, Participant $me, ParticipantPage $page): Response
    {
        $justJoined = $request->session()->get(JoinController::JUST_JOINED) === $me->id;

        return Inertia::render('participant/Show', $page->of($me, $this->secretToken($request, 'token'), $justJoined))
            ->withViewData(['meta' => ShareMeta::participant($me->group)]);
    }
}

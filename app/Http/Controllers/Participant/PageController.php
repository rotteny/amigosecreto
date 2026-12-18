<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JoinController;
use App\Http\Props\ParticipantPage;
use App\Models\Participant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function show(Request $request, Participant $me, ParticipantPage $page): Response
    {
        $token = (string) $request->route()?->originalParameter('token');
        $justJoined = $request->session()->get(JoinController::JUST_JOINED) === $me->id;

        return Inertia::render('participant/Show', $page->of($me, $token, $justJoined));
    }
}

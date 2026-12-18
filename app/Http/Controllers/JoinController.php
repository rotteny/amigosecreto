<?php

namespace App\Http\Controllers;

use App\Actions\JoinedParticipant;
use App\Actions\JoinGroup;
use App\Http\Props\JoinPage;
use App\Http\Requests\JoinGroupRequest;
use App\Models\Group;
use App\Support\ClientSource;
use App\Support\GroupCode;
use App\Support\PasswordAttempts;
use App\Support\ShareMeta;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class JoinController extends Controller
{
    /** Aviso, só para a próxima página, de que o link pessoal acabou de ser criado. */
    public const string JUST_JOINED = 'just_joined';

    public function show(?string $code = null): Response
    {
        $group = $code === null ? null : Group::findByCode($code);

        $response = Inertia::render('groups/Join', JoinPage::of($code, $group));

        return $group === null ? $response : $response->withViewData(['meta' => ShareMeta::invite($group)]);
    }

    public function store(JoinGroupRequest $request, JoinGroup $joinGroup, PasswordAttempts $attempts): RedirectResponse
    {
        $joined = $attempts->guard(
            (string) GroupCode::fromInput($request->validated('code')),
            ClientSource::of($request),
            fn (): JoinedParticipant => $joinGroup->handle(
                $request->validated('code'),
                $request->validated('name'),
                $request->validated('password'),
            ),
        );

        return redirect()->route('participant.show', $joined->token)
            ->with(self::JUST_JOINED, $joined->participant->id);
    }
}

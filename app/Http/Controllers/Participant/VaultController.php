<?php

namespace App\Http\Controllers\Participant;

use App\Actions\OpenedMatch;
use App\Actions\OpenVault;
use App\Http\Controllers\Controller;
use App\Http\Requests\OpenVaultRequest;
use App\Models\Participant;
use App\Support\PageUrl;
use App\Support\PinAttempts;
use App\Support\VaultSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VaultController extends Controller
{
    public function __construct(private readonly VaultSession $vaultSession) {}

    public function store(
        OpenVaultRequest $request,
        Participant $me,
        OpenVault $openVault,
        PinAttempts $attempts,
    ): RedirectResponse {
        $token = (string) $request->route()?->originalParameter('token');
        $match = $attempts->guard(
            $me->id,
            fn (): OpenedMatch => $openVault->handle($me, $token, $request->validated('pin')),
        );

        $request->session()->regenerate();
        $this->vaultSession->open($me, $match);

        return redirect(PageUrl::for($request));
    }

    public function destroy(Request $request, Participant $me): RedirectResponse
    {
        $this->vaultSession->close($me);
        Inertia::clearHistory();

        return redirect(PageUrl::for($request));
    }
}

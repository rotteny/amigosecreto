<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\DeleteGroup;
use App\Actions\UpdateGroup;
use App\Http\Controllers\Controller;
use App\Http\Props\OrganizerPage;
use App\Http\Requests\UpdateGroupRequest;
use App\Models\Group;
use App\Support\ShareMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function show(Request $request, Group $group, OrganizerPage $page): Response
    {
        return Inertia::render('organizer/Show', $page->of($group, $this->secretToken($request, 'adminToken')))
            ->withViewData(['meta' => ShareMeta::organizer($group)]);
    }

    public function update(UpdateGroupRequest $request, Group $group, UpdateGroup $updateGroup): RedirectResponse
    {
        $updateGroup->handle($group, $request->details());

        return $this->done('Grupo atualizado.');
    }

    public function destroy(Group $group, DeleteGroup $deleteGroup): RedirectResponse
    {
        $deleteGroup->handle($group);

        Inertia::clearHistory();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grupo e dados apagados.']);

        return redirect()->route('home');
    }
}

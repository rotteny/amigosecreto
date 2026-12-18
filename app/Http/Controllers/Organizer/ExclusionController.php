<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\AddExclusion;
use App\Actions\RemoveExclusion;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExclusionRequest;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;

class ExclusionController extends Controller
{
    public function store(StoreExclusionRequest $request, Group $group, AddExclusion $addExclusion): RedirectResponse
    {
        $addExclusion->handle($group, $request->validated('participant_a_id'), $request->validated('participant_b_id'));

        return $this->done('Exclusão adicionada.');
    }

    public function destroy(Group $group, int $exclusion, RemoveExclusion $removeExclusion): RedirectResponse
    {
        $removeExclusion->handle($group, $exclusion);

        return $this->done('Exclusão removida.');
    }
}

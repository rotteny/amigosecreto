<?php

namespace App\Http\Controllers;

use App\Actions\CreateGroup;
use App\Http\Requests\StoreGroupRequest;
use Illuminate\Http\RedirectResponse;

class GroupController extends Controller
{
    public function store(StoreGroupRequest $request, CreateGroup $createGroup): RedirectResponse
    {
        $created = $createGroup->handle($request->details(), $request->validated('password'));

        return redirect()->route('organizer.show', $created->adminToken);
    }
}

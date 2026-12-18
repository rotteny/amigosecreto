<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\SetGroupLock;
use App\Http\Controllers\Controller;
use App\Http\Requests\SetLockRequest;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;

class LockController extends Controller
{
    public function update(SetLockRequest $request, Group $group, SetGroupLock $setLock): RedirectResponse
    {
        $locked = $request->boolean('locked');
        $setLock->handle($group, $locked);

        return $this->done($locked ? 'Grupo trancado.' : 'Grupo aberto para novas entradas.');
    }
}

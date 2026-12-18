<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\SetGroupPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\SetPasswordRequest;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;

class PasswordController extends Controller
{
    public function update(SetPasswordRequest $request, Group $group, SetGroupPassword $setPassword): RedirectResponse
    {
        $password = $request->validated('password');
        $setPassword->handle($group, $password);

        return $this->done($password === null ? 'Senha removida.' : 'Senha definida.');
    }
}

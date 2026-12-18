<?php

namespace App\Actions;

use App\Models\Group;
use App\Support\GroupTransaction;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final class SetGroupPassword
{
    /** Senha null remove a proteção. */
    public function handle(Group $group, #[SensitiveParameter] ?string $password): void
    {
        $hash = $password === null ? null : Hash::make($password);

        GroupTransaction::run($group, fn (Group $group): bool => $group->update(['password_hash' => $hash]));
    }
}

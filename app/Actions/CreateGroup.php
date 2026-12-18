<?php

namespace App\Actions;

use App\Domain\Vault\SecretToken;
use App\Models\Group;
use App\Support\GroupCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final class CreateGroup
{
    public function handle(GroupDetails $details, #[SensitiveParameter] ?string $password = null): CreatedGroup
    {
        $adminToken = SecretToken::generate();
        $columns = [
            ...$details->toColumns(),
            'admin_token_hash' => SecretToken::hash($adminToken),
            'password_hash' => $password === null ? null : Hash::make($password),
        ];

        $group = DB::transaction(fn (): Group => Group::query()->create([
            'code' => $this->unusedCode(),
            ...$columns,
        ]));

        return new CreatedGroup($group, $adminToken);
    }

    private function unusedCode(): string
    {
        do {
            $code = GroupCode::generate();
        } while (Group::query()->where('code', $code)->exists());

        return $code;
    }
}

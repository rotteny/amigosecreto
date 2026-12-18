<?php

namespace App\Actions;

use App\Models\Group;
use SensitiveParameter;

final readonly class CreatedGroup
{
    public function __construct(public Group $group, #[SensitiveParameter] public string $adminToken) {}
}

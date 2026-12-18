<?php

namespace App\Actions;

use App\Models\Participant;
use SensitiveParameter;

final readonly class OpenedMatch
{
    public function __construct(#[SensitiveParameter] public Participant $receiver, public int $drawVersion) {}
}

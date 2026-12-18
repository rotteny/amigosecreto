<?php

namespace App\Actions;

use App\Models\Participant;
use SensitiveParameter;

final readonly class JoinedParticipant
{
    public function __construct(public Participant $participant, #[SensitiveParameter] public string $token) {}
}

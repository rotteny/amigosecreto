<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\RemoveParticipant;
use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;

class ParticipantController extends Controller
{
    public function destroy(Group $group, string $participant, RemoveParticipant $removeParticipant): RedirectResponse
    {
        $removeParticipant->handle($group, $participant);

        return $this->done('Participante removido.');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Duas pessoas que não podem se tirar, em nenhum sentido. Os ids ficam ordenados (a < b).
 *
 * @property int $id
 * @property int $group_id
 * @property string $participant_a_id
 * @property string $participant_b_id
 * @property-read Participant $participantA
 * @property-read Participant $participantB
 */
#[Fillable(['participant_a_id', 'participant_b_id'])]
class Exclusion extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Participant, $this> */
    public function participantA(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant_a_id');
    }

    /** @return BelongsTo<Participant, $this> */
    public function participantB(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant_b_id');
    }
}

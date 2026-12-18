<?php

namespace App\Models;

use App\Enums\MessageSide;
use Carbon\CarbonImmutable;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pertence a quem recebe o presente. A autoria é só o lado: gravar quem presenteia revelaria o par.
 *
 * @property int $id
 * @property string $receiver_id
 * @property MessageSide $side
 * @property string $body
 * @property CarbonImmutable $created_at
 */
#[Fillable(['side', 'body'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['side' => MessageSide::class, 'body' => 'encrypted'];
    }

    /** @return BelongsTo<Participant, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'receiver_id');
    }
}

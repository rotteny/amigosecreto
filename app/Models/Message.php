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
 * @property int $position ordem dentro da conversa
 * @property CarbonImmutable $created_at só a data
 */
#[Fillable(['side', 'body'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /** Maior inteiro que o JavaScript representa sem perda. */
    private const int MAX_ID = 2 ** 53 - 1;

    public $incrementing = false;

    protected function casts(): array
    {
        return ['side' => MessageSide::class, 'body' => 'encrypted', 'position' => 'integer', 'created_at' => 'immutable_date'];
    }

    /** @return BelongsTo<Participant, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'receiver_id');
    }

    protected static function booted(): void
    {
        static::creating(function (Message $message): void {
            $message->created_at = today();
            $message->id = random_int(1, self::MAX_ID);
            $message->position = 1 + (int) self::query()->where('receiver_id', $message->receiver_id)->max('position');
        });
    }
}

<?php

namespace App\Models;

use App\Domain\Vault\SecretToken;
use App\Domain\Vault\VaultKeys;
use App\Enums\GiftStatus;
use App\Support\KeyedHash;
use App\Support\NameText;
use Carbon\CarbonImmutable;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * @property string $id
 * @property int $group_id
 * @property string $name
 * @property string $name_key
 * @property string $token_hash
 * @property string $public_key
 * @property string $encrypted_secret_key
 * @property string|null $sealed_match
 * @property string|null $address
 * @property string|null $delivery_notes
 * @property GiftStatus $gift_status o presente que esta pessoa vai receber
 * @property string|null $tracking_code
 * @property bool $left pediu para apagar os dados depois do sorteio
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['name', 'token_hash', 'public_key', 'encrypted_secret_key', 'address', 'delivery_notes', 'gift_status', 'tracking_code'])]
#[Hidden(['token_hash', 'public_key', 'encrypted_secret_key', 'sealed_match', 'address', 'delivery_notes', 'gift_status', 'tracking_code'])]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, HasUuids;

    public const null UPDATED_AT = null;

    public const array BEFORE_DRAW = [
        'sealed_match' => null,
        'gift_status' => GiftStatus::None->value,
        'tracking_code' => null,
    ];

    public const int MAX_WISHES = 30;

    protected $attributes = [
        ...self::BEFORE_DRAW,
        'address' => null,
        'delivery_notes' => null,
        'left' => false,
    ];

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'address' => 'encrypted',
            'delivery_notes' => 'encrypted',
            'gift_status' => GiftStatus::class,
            'tracking_code' => 'encrypted',
            'left' => 'boolean',
            'created_at' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return HasMany<Wish, $this> */
    public function wishes(): HasMany
    {
        return $this->hasMany(Wish::class);
    }

    /**
     * Conversa sobre o presente que esta pessoa vai receber.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public static function findByToken(#[SensitiveParameter] string $token): ?self
    {
        return self::query()->where('token_hash', SecretToken::hash($token))->first();
    }

    /** Unicidade do nome sem guardá-lo em claro. O grupo entra no hash para nomes iguais não se ligarem entre grupos. */
    public static function nameKey(int $groupId, string $name): string
    {
        return KeyedHash::of("participant-name:{$groupId}", NameText::normalize($name));
    }

    public function vaultKeys(): VaultKeys
    {
        return new VaultKeys($this->public_key, $this->encrypted_secret_key);
    }

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    protected static function booted(): void
    {
        // Só a data: o horário, cruzado com o log de acesso, ligaria a pessoa ao registro.
        static::creating(function (Participant $participant): void {
            $participant->created_at = today();
        });

        static::saving(function (Participant $participant): void {
            if ($participant->isDirty('name')) {
                $participant->name_key = self::nameKey($participant->group_id, $participant->name);
            }
        });
    }
}

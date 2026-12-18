<?php

namespace App\Models;

use App\Domain\Vault\KdfCost;
use App\Domain\Vault\SecretToken;
use App\Domain\Vault\VaultKeys;
use App\Enums\GiftStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Normalizer;
use SensitiveParameter;

/**
 * @property string $id
 * @property int $group_id
 * @property string $name
 * @property string $name_key
 * @property string $token_hash
 * @property string $public_key
 * @property string $encrypted_secret_key
 * @property string $kdf_salt
 * @property int $kdf_opslimit
 * @property int $kdf_memlimit
 * @property string|null $sealed_match
 * @property string|null $address
 * @property string|null $delivery_notes
 * @property GiftStatus $gift_status o presente que esta pessoa vai receber
 * @property string|null $tracking_code
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['name', 'token_hash', 'public_key', 'encrypted_secret_key', 'kdf_salt', 'kdf_opslimit', 'kdf_memlimit', 'address', 'delivery_notes', 'gift_status', 'tracking_code'])]
#[Hidden(['token_hash', 'public_key', 'encrypted_secret_key', 'kdf_salt', 'kdf_opslimit', 'kdf_memlimit', 'sealed_match', 'address', 'delivery_notes', 'gift_status', 'tracking_code'])]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, HasUlids;

    public const null UPDATED_AT = null;

    public const array BEFORE_DRAW = [
        'sealed_match' => null,
        'gift_status' => GiftStatus::None->value,
        'tracking_code' => null,
    ];

    protected $attributes = [
        ...self::BEFORE_DRAW,
        'address' => null,
        'delivery_notes' => null,
    ];

    protected function casts(): array
    {
        return [
            'kdf_opslimit' => 'integer',
            'kdf_memlimit' => 'integer',
            'address' => 'encrypted',
            'delivery_notes' => 'encrypted',
            'gift_status' => GiftStatus::class,
            'tracking_code' => 'encrypted',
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

    /** Chave de unicidade do nome. Feita aqui porque o SQLite só ignora maiúsculas em ASCII. */
    public static function nameKey(string $name): string
    {
        return mb_convert_case((string) Normalizer::normalize(Str::squish($name), Normalizer::FORM_KC), MB_CASE_FOLD);
    }

    public function vaultKeys(): VaultKeys
    {
        return new VaultKeys(
            $this->public_key,
            $this->encrypted_secret_key,
            $this->kdf_salt,
            new KdfCost($this->kdf_opslimit, $this->kdf_memlimit),
        );
    }

    /** @return Attribute<string, string> */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $name): array => [
            'name' => Str::squish($name),
            'name_key' => self::nameKey($name),
        ]);
    }
}

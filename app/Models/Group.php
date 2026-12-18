<?php

namespace App\Models;

use App\Domain\Draw\DrawPool;
use App\Domain\Vault\SecretToken;
use App\Enums\JoinBlock;
use App\Exceptions\DrawChanged;
use App\Exceptions\GroupAlreadyDrawn;
use App\Exceptions\GroupNotDrawn;
use App\Support\NameText;
use Carbon\CarbonImmutable;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/**
 * @property int $id
 * @property string $code
 * @property string $admin_token_hash
 * @property string $name
 * @property string|null $rules
 * @property int|null $gift_value_cents
 * @property string|null $location
 * @property CarbonImmutable|null $join_deadline
 * @property CarbonImmutable $event_date
 * @property string|null $password_hash
 * @property CarbonImmutable|null $locked_at
 * @property int $draw_version
 * @property CarbonImmutable|null $drawn_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['code', 'admin_token_hash', 'name', 'rules', 'gift_value_cents', 'location', 'join_deadline', 'event_date', 'password_hash'])]
#[Hidden(['admin_token_hash', 'password_hash'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    public const int MAX_PARTICIPANTS = 100;

    protected $attributes = [
        'rules' => null,
        'gift_value_cents' => null,
        'location' => null,
        'join_deadline' => null,
        'password_hash' => null,
        'locked_at' => null,
        'draw_version' => 0,
        'drawn_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'rules' => 'encrypted',
            'location' => 'encrypted',
            'gift_value_cents' => 'integer',
            'join_deadline' => 'immutable_date:Y-m-d',
            'event_date' => 'immutable_date:Y-m-d',
            'locked_at' => 'immutable_datetime',
            'draw_version' => 'integer',
            'drawn_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** @return HasMany<Exclusion, $this> */
    public function exclusions(): HasMany
    {
        return $this->hasMany(Exclusion::class);
    }

    /** @return Collection<int, Participant> em ordem alfabética, que só existe depois de decifrar */
    public function participantsByName(): Collection
    {
        return $this->participants()->withCount('wishes')->get()
            ->sort(fn (Participant $one, Participant $other): int => NameText::compare($one->name, $other->name))
            ->values();
    }

    public static function findByAdminToken(#[SensitiveParameter] string $token): ?self
    {
        return self::query()->where('admin_token_hash', SecretToken::hash($token))->first();
    }

    public static function findByCode(string $code): ?self
    {
        return self::query()->where('code', mb_strtoupper(trim($code)))->first();
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function isDrawn(): bool
    {
        return $this->drawn_at !== null;
    }

    public function hasPassword(): bool
    {
        return $this->password_hash !== null;
    }

    public function acceptsPassword(#[SensitiveParameter] ?string $password): bool
    {
        return $this->password_hash === null || Hash::check($password ?? '', $this->password_hash);
    }

    /** O motivo de ninguém poder entrar agora, ou null se a entrada está aberta. */
    public function joinBlock(): ?JoinBlock
    {
        return match (true) {
            $this->isDrawn() => JoinBlock::Drawn,
            $this->isLocked() => JoinBlock::Locked,
            $this->join_deadline?->isBefore(today()) === true => JoinBlock::DeadlinePassed,
            $this->participants()->count() >= self::MAX_PARTICIPANTS => JoinBlock::Full,
            default => null,
        };
    }

    /** @throws GroupAlreadyDrawn */
    public function ensureNotDrawn(): void
    {
        if ($this->isDrawn()) {
            throw new GroupAlreadyDrawn;
        }
    }

    /** @throws GroupNotDrawn */
    public function ensureDrawn(): void
    {
        if (! $this->isDrawn()) {
            throw new GroupNotDrawn;
        }
    }

    /** @throws DrawChanged */
    public function ensureDrawVersion(int $expected): void
    {
        if ($this->draw_version !== $expected) {
            throw new DrawChanged;
        }
    }

    public function drawPool(): DrawPool
    {
        /** @var array<string, string> $names */
        $names = $this->participants()->pluck('name', 'id')->all();

        return DrawPool::make(
            $names,
            $this->exclusions()->get()->map(
                fn (Exclusion $exclusion): array => [$exclusion->participant_a_id, $exclusion->participant_b_id],
            ),
        );
    }

    /** Quem pediu para apagar os dados depois do sorteio só continua aqui enquanto ele valer. */
    public function removeThoseWhoLeft(): void
    {
        $this->participants()->where('left', true)->delete();
    }

    /** Apaga tudo que só fazia sentido com os pares atuais. */
    public function eraseDrawTraces(): void
    {
        Message::query()->whereIn('receiver_id', $this->participants()->select('id'))->delete();

        $this->participants()->update(Participant::BEFORE_DRAW);
    }
}

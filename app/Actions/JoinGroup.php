<?php

namespace App\Actions;

use App\Domain\Vault\SecretToken;
use App\Domain\Vault\Vault;
use App\Exceptions\JoinRefused;
use App\Exceptions\WrongGroupPassword;
use App\Models\Group;
use App\Models\Participant;
use App\Support\GroupTransaction;
use Illuminate\Support\Str;
use SensitiveParameter;

final readonly class JoinGroup
{
    public function __construct(private Vault $vault) {}

    /**
     * @throws JoinRefused
     * @throws WrongGroupPassword
     */
    public function handle(
        string $code,
        string $name,
        #[SensitiveParameter] ?string $password = null,
    ): JoinedParticipant {
        $group = Group::findByCode($code) ?? throw JoinRefused::unknownCode();
        $this->ensureOpen($group);
        $this->ensurePassword($group, $password);

        $token = SecretToken::generate();
        $columns = ['token_hash' => SecretToken::hash($token), ...$this->vault->createKeys($token)->toColumns()];

        $participant = GroupTransaction::run($group, function (Group $current) use ($group, $password, $name, $columns): Participant {
            $this->ensureOpen($current);

            if ($current->password_hash !== $group->password_hash) {
                $this->ensurePassword($current, $password);
            }

            $this->ensureNameAvailable($current, $name);

            return $current->participants()->create(['name' => Str::squish($name), ...$columns]);
        });

        return new JoinedParticipant($participant, $token);
    }

    private function ensureOpen(Group $group): void
    {
        $block = $group->joinBlock();

        if ($block !== null) {
            throw JoinRefused::blocked($block);
        }
    }

    private function ensurePassword(Group $group, #[SensitiveParameter] ?string $password): void
    {
        if (! $group->acceptsPassword($password)) {
            throw new WrongGroupPassword;
        }
    }

    private function ensureNameAvailable(Group $group, string $name): void
    {
        if ($group->participants()->where('name_key', Participant::nameKey($group->id, $name))->exists()) {
            throw JoinRefused::nameTaken();
        }
    }
}

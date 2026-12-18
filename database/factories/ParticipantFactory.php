<?php

namespace Database\Factories;

use App\Domain\Vault\SecretToken;
use App\Domain\Vault\Vault;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Participant> */
class ParticipantFactory extends Factory
{
    public const string PIN = '123456';

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'name' => fake()->unique()->name(),
            ...$this->secretColumns(SecretToken::generate(), self::PIN),
        ];
    }

    public function withSecret(string $token, string $pin = self::PIN): static
    {
        return $this->state(fn (): array => $this->secretColumns($token, $pin));
    }

    /** @return array<string, int|string> */
    private function secretColumns(string $token, string $pin): array
    {
        $keys = app(Vault::class)->createKeys($token, $pin);

        return ['token_hash' => SecretToken::hash($token), ...$keys->toColumns()];
    }
}

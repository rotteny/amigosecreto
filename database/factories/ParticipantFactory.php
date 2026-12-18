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
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'name' => fake()->unique()->name(),
            ...$this->secretColumns(SecretToken::generate()),
        ];
    }

    public function withSecret(string $token): static
    {
        return $this->state(fn (): array => $this->secretColumns($token));
    }

    /** @return array<string, string> */
    private function secretColumns(string $token): array
    {
        $keys = app(Vault::class)->createKeys($token);

        return ['token_hash' => SecretToken::hash($token), ...$keys->toColumns()];
    }
}

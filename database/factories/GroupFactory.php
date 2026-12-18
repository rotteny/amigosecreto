<?php

namespace Database\Factories;

use App\Domain\Vault\SecretToken;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Group> */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->regexify('[A-HJKMNP-Z2-9]{6}'),
            'admin_token_hash' => SecretToken::hash(SecretToken::generate()),
            'name' => 'Amigo secreto da '.fake()->company(),
            'gift_value_cents' => fake()->numberBetween(20, 200) * 100,
            'location' => fake()->city(),
            'event_date' => today()->addMonth(),
        ];
    }

    public function withAdminToken(string $token): static
    {
        return $this->state(['admin_token_hash' => SecretToken::hash($token)]);
    }

    public function withPassword(string $password): static
    {
        return $this->state(['password_hash' => bcrypt($password)]);
    }

    public function locked(): static
    {
        return $this->state(['locked_at' => now()]);
    }
}

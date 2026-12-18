<?php

namespace Database\Factories;

use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Wish> */
class WishFactory extends Factory
{
    public function definition(): array
    {
        return [
            'participant_id' => Participant::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'links' => [fake()->url()],
        ];
    }
}

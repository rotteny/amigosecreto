<?php

namespace Database\Factories;

use App\Enums\MessageSide;
use App\Models\Message;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Message> */
class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'receiver_id' => Participant::factory(),
            'side' => fake()->randomElement(MessageSide::cases()),
            'body' => fake()->sentence(),
        ];
    }
}

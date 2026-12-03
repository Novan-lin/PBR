<?php

namespace Database\Factories;

use App\Models\Channel;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Channel>
 */
class ChannelFactory extends Factory
{
    protected $model = Channel::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => 'WhatsApp CS',
            'type' => fake()->randomElement(['whatsapp', 'instagram', 'website', 'demo']),
            'connection_mode' => 'simulation',
            'is_active' => true,
        ];
    }
}

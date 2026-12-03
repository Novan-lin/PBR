<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'branch_id' => Branch::factory(),
            'contact_id' => Contact::factory(),
            'channel_id' => Channel::factory(),
            'assigned_to' => null,
            'subject' => fake()->sentence(4),
            'status' => 'open',
            'priority' => 'normal',
            'last_message_at' => now(),
            'first_response_at' => null,
            'resolved_at' => null,
        ];
    }
}

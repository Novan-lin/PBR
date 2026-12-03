<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use App\Services\NvidiaAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NvidiaAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_reply_endpoint_returns_suggestion_for_authorized_user(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $owner = User::factory()->owner()->create(['organization_id' => $org->id]);
        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $conv = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
        ]);

        Message::factory()->create([
            'organization_id' => $org->id,
            'conversation_id' => $conv->id,
            'sender_type' => 'customer',
            'body' => 'Berapa harga paket kopi literan untuk acara kantor?',
        ]);

        // Mock NvidiaAiService
        $this->mock(NvidiaAiService::class, function ($mock) {
            $mock->shouldReceive('generateReplySuggestion')
                ->once()
                ->andReturn('Halo Kak, untuk paket kopi literan kantor kami sediakan mulai dari 85rb per liter.');
        });

        $response = $this->actingAs($owner)->postJson("/inbox/{$conv->id}/ai-reply");

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'suggestion' => 'Halo Kak, untuk paket kopi literan kantor kami sediakan mulai dari 85rb per liter.',
        ]);
    }
}

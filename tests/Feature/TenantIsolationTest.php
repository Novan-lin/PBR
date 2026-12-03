<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_conversation_from_another_organization(): void
    {
        $orgA = Organization::factory()->create();
        $userA = User::factory()->owner()->create(['organization_id' => $orgA->id]);

        $orgB = Organization::factory()->create();
        $branchB = Branch::factory()->create(['organization_id' => $orgB->id]);
        $contactB = Contact::factory()->create(['organization_id' => $orgB->id]);
        $channelB = Channel::factory()->create(['organization_id' => $orgB->id]);
        $convB = Conversation::factory()->create([
            'organization_id' => $orgB->id,
            'branch_id' => $branchB->id,
            'contact_id' => $contactB->id,
            'channel_id' => $channelB->id,
            'subject' => 'Secret Org B conversation',
        ]);

        // Attempt to view Org B conversation as User from Org A
        $response = $this->actingAs($userA)->get("/inbox/{$convB->id}");

        $response->assertStatus(404);
    }

    public function test_user_cannot_reply_to_conversation_from_another_organization(): void
    {
        $orgA = Organization::factory()->create();
        $userA = User::factory()->owner()->create(['organization_id' => $orgA->id]);

        $orgB = Organization::factory()->create();
        $branchB = Branch::factory()->create(['organization_id' => $orgB->id]);
        $contactB = Contact::factory()->create(['organization_id' => $orgB->id]);
        $channelB = Channel::factory()->create(['organization_id' => $orgB->id]);
        $convB = Conversation::factory()->create([
            'organization_id' => $orgB->id,
            'branch_id' => $branchB->id,
            'contact_id' => $contactB->id,
            'channel_id' => $channelB->id,
        ]);

        $response = $this->actingAs($userA)->post("/inbox/{$convB->id}/reply", [
            'body' => 'Intruder reply',
            'sender_type' => 'agent',
        ]);

        $response->assertStatus(404);
        $this->assertDatabaseMissing('messages', [
            'body' => 'Intruder reply',
        ]);
    }

    public function test_user_cannot_view_contact_from_another_organization(): void
    {
        $orgA = Organization::factory()->create();
        $userA = User::factory()->owner()->create(['organization_id' => $orgA->id]);

        $orgB = Organization::factory()->create();
        $contactB = Contact::factory()->create([
            'organization_id' => $orgB->id,
            'name' => 'Secret Customer Org B',
        ]);

        $response = $this->actingAs($userA)->get("/contacts/{$contactB->id}");

        $response->assertStatus(404);
    }

    public function test_inbox_only_displays_conversations_belonging_to_users_organization(): void
    {
        $orgA = Organization::factory()->create();
        $branchA = Branch::factory()->create(['organization_id' => $orgA->id]);
        $contactA = Contact::factory()->create(['organization_id' => $orgA->id]);
        $channelA = Channel::factory()->create(['organization_id' => $orgA->id]);
        $userA = User::factory()->owner()->create(['organization_id' => $orgA->id]);

        $convA = Conversation::factory()->create([
            'organization_id' => $orgA->id,
            'branch_id' => $branchA->id,
            'contact_id' => $contactA->id,
            'channel_id' => $channelA->id,
            'subject' => 'Unique Topic Org A',
        ]);

        $orgB = Organization::factory()->create();
        $branchB = Branch::factory()->create(['organization_id' => $orgB->id]);
        $contactB = Contact::factory()->create(['organization_id' => $orgB->id]);
        $channelB = Channel::factory()->create(['organization_id' => $orgB->id]);

        $convB = Conversation::factory()->create([
            'organization_id' => $orgB->id,
            'branch_id' => $branchB->id,
            'contact_id' => $contactB->id,
            'channel_id' => $channelB->id,
            'subject' => 'Unique Topic Org B',
        ]);

        $response = $this->actingAs($userA)->get('/inbox');

        $response->assertStatus(200);
        $response->assertSee('Unique Topic Org A');
        $response->assertDontSee('Unique Topic Org B');
    }
}

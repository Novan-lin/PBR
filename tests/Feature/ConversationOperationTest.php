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

class ConversationOperationTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_reply_is_rejected(): void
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

        $response = $this->actingAs($owner)->post("/inbox/{$conv->id}/reply", [
            'body' => '   ',
            'sender_type' => 'agent',
        ]);

        $response->assertSessionHasErrors('body');
    }

    public function test_valid_reply_saves_message_and_updates_timestamps(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $agent = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
        ]);
        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $conv = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'last_message_at' => now()->subHours(2),
            'first_response_at' => null,
        ]);

        $response = $this->actingAs($agent)->post("/inbox/{$conv->id}/reply", [
            'body' => 'Halo Kak, pesanan sedang disiapkan.',
            'sender_type' => 'agent',
        ]);

        $response->assertRedirect("/inbox/{$conv->id}");
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id,
            'sender_type' => 'agent',
            'body' => 'Halo Kak, pesanan sedang disiapkan.',
        ]);

        $conv->refresh();
        $this->assertNotNull($conv->first_response_at);
        $this->assertNotNull($conv->last_message_at);
    }

    public function test_internal_note_saved_with_internal_note_sender_type(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $agent = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
        ]);
        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $conv = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
        ]);

        $response = $this->actingAs($agent)->post("/inbox/{$conv->id}/reply", [
            'body' => 'Catatan: Driver terhambat macet di lampu merah.',
            'sender_type' => 'internal_note',
        ]);

        $response->assertRedirect("/inbox/{$conv->id}");
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id,
            'sender_type' => 'internal_note',
            'body' => 'Catatan: Driver terhambat macet di lampu merah.',
        ]);
    }

    public function test_status_update_marks_resolved_and_sets_resolved_at(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $agent = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
        ]);
        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $conv = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'status' => 'open',
            'resolved_at' => null,
        ]);

        $response = $this->actingAs($agent)->patch("/inbox/{$conv->id}/status", [
            'status' => 'resolved',
        ]);

        $response->assertSessionHasNoErrors();
        $conv->refresh();
        $this->assertEquals('resolved', $conv->status);
        $this->assertNotNull($conv->resolved_at);
    }

    public function test_agent_can_claim_unassigned_conversation_in_their_branch(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $agent = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
        ]);
        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $conv = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'assigned_to' => null,
        ]);

        $response = $this->actingAs($agent)->post("/inbox/{$conv->id}/claim");

        $response->assertSessionHasNoErrors();
        $conv->refresh();
        $this->assertEquals($agent->id, $conv->assigned_to);
    }

    public function test_branch_manager_cannot_assign_agent_from_another_branch(): void
    {
        $org = Organization::factory()->create();
        $branch1 = Branch::factory()->create(['organization_id' => $org->id]);
        $branch2 = Branch::factory()->create(['organization_id' => $org->id]);

        $mgrBranch1 = User::factory()->branchManager()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
        ]);

        $agentBranch2 = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch2->id,
        ]);

        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $convBranch1 = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
        ]);

        // Attempt to assign agent from branch2 to conversation in branch1
        $response = $this->actingAs($mgrBranch1)->patch("/inbox/{$convBranch1->id}/assign", [
            'assigned_to' => $agentBranch2->id,
        ]);

        $response->assertStatus(403);
    }
}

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

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_counts_correctly_for_owner(): void
    {
        $org = Organization::factory()->create();
        $owner = User::factory()->owner()->create(['organization_id' => $org->id]);

        $branch1 = Branch::factory()->create(['organization_id' => $org->id]);
        $branch2 = Branch::factory()->create(['organization_id' => $org->id]);

        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        // Branch 1: 1 open, 1 resolved
        Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'status' => 'open',
        ]);
        Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'status' => 'resolved',
        ]);

        // Branch 2: 1 open (unassigned)
        Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch2->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'status' => 'open',
            'assigned_to' => null,
        ]);

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('openCount', 2);
        $response->assertViewHas('resolvedCount', 1);
        $response->assertViewHas('unassignedCount', 2);
    }

    public function test_dashboard_scopes_counts_for_branch_manager(): void
    {
        $org = Organization::factory()->create();
        $branch1 = Branch::factory()->create(['organization_id' => $org->id]);
        $branch2 = Branch::factory()->create(['organization_id' => $org->id]);

        $mgr1 = User::factory()->branchManager()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
        ]);

        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        // Branch 1: 1 open
        Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'status' => 'open',
        ]);

        // Branch 2: 3 open
        Conversation::factory()->count(3)->create([
            'organization_id' => $org->id,
            'branch_id' => $branch2->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
            'status' => 'open',
        ]);

        $response = $this->actingAs($mgr1)->get('/dashboard');

        $response->assertStatus(200);
        // Mgr 1 should only see 1 open conversation from Branch 1, not 4
        $response->assertViewHas('openCount', 1);
    }
}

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

class BranchRoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_manager_cannot_view_conversation_from_another_branch(): void
    {
        $org = Organization::factory()->create();
        $branch1 = Branch::factory()->create(['organization_id' => $org->id]);
        $branch2 = Branch::factory()->create(['organization_id' => $org->id]);

        $mgrBranch1 = User::factory()->branchManager()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
        ]);

        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $convBranch2 = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch2->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
        ]);

        $response = $this->actingAs($mgrBranch1)->get("/inbox/{$convBranch2->id}");

        $response->assertStatus(403);
    }

    public function test_agent_cannot_view_conversation_from_another_branch(): void
    {
        $org = Organization::factory()->create();
        $branch1 = Branch::factory()->create(['organization_id' => $org->id]);
        $branch2 = Branch::factory()->create(['organization_id' => $org->id]);

        $agentBranch1 = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch1->id,
        ]);

        $contact = Contact::factory()->create(['organization_id' => $org->id]);
        $channel = Channel::factory()->create(['organization_id' => $org->id]);

        $convBranch2 = Conversation::factory()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch2->id,
            'contact_id' => $contact->id,
            'channel_id' => $channel->id,
        ]);

        $response = $this->actingAs($agentBranch1)->get("/inbox/{$convBranch2->id}");

        $response->assertStatus(403);
    }

    public function test_agent_cannot_access_branches_or_team_management(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $agent = User::factory()->agent()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($agent)->get('/branches')->assertStatus(403);
        $this->actingAs($agent)->post('/branches', ['name' => 'New Branch', 'code' => 'NB'])->assertStatus(403);
        $this->actingAs($agent)->get('/team')->assertStatus(403);
        $this->actingAs($agent)->post('/team', ['name' => 'Hacker', 'email' => 'hack@hack.com'])->assertStatus(403);
    }

    public function test_branch_manager_cannot_access_branches_or_team_management(): void
    {
        $org = Organization::factory()->create();
        $branch = Branch::factory()->create(['organization_id' => $org->id]);
        $mgr = User::factory()->branchManager()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($mgr)->get('/branches')->assertStatus(403);
        $this->actingAs($mgr)->get('/team')->assertStatus(403);
    }

    public function test_owner_can_access_branches_and_team_management(): void
    {
        $org = Organization::factory()->create();
        $owner = User::factory()->owner()->create([
            'organization_id' => $org->id,
        ]);

        $this->actingAs($owner)->get('/branches')->assertStatus(200);
        $this->actingAs($owner)->get('/team')->assertStatus(200);
    }
}

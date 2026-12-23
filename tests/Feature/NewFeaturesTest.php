<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\MomLeave;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected User $staff;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->create(['role' => 'manager', 'name' => 'Manager Satu']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'name' => 'Staff Satu',
            'manager_id' => $this->manager->id,
        ]);
        $this->client = Client::factory()->create(['client_name' => 'PT Bali Karya']);
    }

    public function test_default_permissions_for_new_features(): void
    {
        $this->assertTrue($this->staff->hasPermission('view_tickets'));
        $this->assertTrue($this->staff->hasPermission('view_mom_leave'));
        $this->assertFalse($this->staff->hasPermission('manage_tickets'));
        $this->assertFalse($this->staff->hasPermission('manage_mom_leave'));
        $this->assertFalse($this->staff->hasPermission('manage_project_members'));

        $this->assertTrue($this->manager->hasPermission('manage_tickets'));
        $this->assertTrue($this->manager->hasPermission('manage_mom_leave'));
        $this->assertTrue($this->manager->hasPermission('manage_project_members'));
    }

    public function test_staff_can_open_pages_but_cannot_manage(): void
    {
        $this->actingAs($this->staff)->get(route('ticket.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('mom-leave.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('ticket.datatable'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('mom-leave.datatable'))->assertStatus(200);

        $ticket = Ticket::create([
            'ticket_code' => 'TKT-2026-0001',
            'title' => 'Tes',
            'description' => 'Deskripsi',
            'type' => 'issue',
            'priority' => 'medium',
            'status' => 'open',
            'created_by' => $this->staff->id,
        ]);

        $this->actingAs($this->staff)->putJson(route('ticket.update', $ticket->id), ['status' => 'resolved'])->assertStatus(403);

        $project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->manager->id]);
        $this->actingAs($this->staff)->postJson(route('project.members.store', $project->id), [
            'user_id' => $this->staff->id,
            'role' => 'developer',
        ])->assertStatus(403);
    }

    public function test_mom_leave_submit_review_and_duplicate_guard(): void
    {
        $project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->manager->id]);
        $mom = MinutesOfMeeting::create([
            'project_id' => $project->id,
            'meeting_date' => '2026-12-24',
            'topic' => 'Rapat Mingguan',
            'category' => 'notulensi',
            'participants' => [],
            'discussion_result' => 'Hasil',
            'created_by' => $this->manager->id,
        ]);

        $this->actingAs($this->staff)->postJson(route('mom-leave.store'), [
            'minutes_of_meeting_id' => $mom->id,
            'reason' => 'Sakit demam',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $leave = MomLeave::firstOrFail();
        $this->assertSame('pending', $leave->status);
        $this->assertSame($mom->project_id, $leave->project_id);
        $this->assertSame('2026-12-24', $leave->meeting_date->format('Y-m-d'));

        // Duplicate active request for the same MoM is rejected.
        $this->actingAs($this->staff)->postJson(route('mom-leave.store'), [
            'minutes_of_meeting_id' => $mom->id,
            'reason' => 'Sakit lagi',
        ])->assertStatus(422);

        $this->actingAs($this->manager)->putJson(route('mom-leave.review', $leave->id), [
            'status' => 'approved',
            'review_note' => 'Semoga cepat sembuh',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $leave->refresh();
        $this->assertSame('approved', $leave->status);
        $this->assertSame($this->manager->id, $leave->reviewed_by);
        $this->assertNotNull($leave->reviewed_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->staff->id,
            'type' => 'mom_leave.reviewed',
        ]);

        // Staff cannot review.
        $this->actingAs($this->staff)->putJson(route('mom-leave.review', $leave->id), ['status' => 'rejected'])->assertStatus(403);
    }

    public function test_ticket_lifecycle_visibility_and_assignment(): void
    {
        $otherStaff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Dua', 'manager_id' => $this->manager->id]);
        $project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->manager->id]);

        $this->actingAs($this->staff)->postJson(route('ticket.store'), [
            'title' => 'Tombol simpan tidak berfungsi',
            'description' => 'Saat diklik tidak ada respon.',
            'type' => 'issue',
            'priority' => 'high',
            'project_id' => $project->id,
        ])->assertStatus(200)->assertJsonPath('status', true);

        $ticket = Ticket::firstOrFail();
        $this->assertStringStartsWith('TKT-', $ticket->ticket_code);
        $this->assertSame('open', $ticket->status);

        // Other staff cannot see the ticket.
        $this->actingAs($otherStaff)->getJson(route('ticket.show', $ticket->id))->assertStatus(404);

        // Manager handles the ticket.
        $this->actingAs($this->manager)->putJson(route('ticket.update', $ticket->id), [
            'status' => 'resolved',
            'assigned_to' => $this->manager->id,
            'resolution_note' => 'Sudah diperbaiki',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertSame($this->manager->id, $ticket->assigned_to);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->staff->id,
            'type' => 'ticket.updated',
        ]);

        // Creator can delete own ticket; other staff cannot.
        $this->actingAs($otherStaff)->deleteJson(route('ticket.destroy', $ticket->id))->assertStatus(404);
        $this->actingAs($this->staff)->deleteJson(route('ticket.destroy', $ticket->id))->assertStatus(200);
        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    public function test_project_member_management_and_project_visibility(): void
    {
        $otherManager = User::factory()->create(['role' => 'manager', 'name' => 'Manager Lain']);
        $project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $otherManager->id]);

        $this->assertFalse(Project::visibleTo($this->staff)->whereKey($project->id)->exists());

        $this->actingAs($this->manager)->postJson(route('project.members.store', $project->id), [
            'user_id' => $this->staff->id,
            'role' => 'developer',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $member = ProjectMember::firstOrFail();
        $this->assertSame('developer', $member->role);

        // Member can now see the project, and the member list renders on the detail page.
        $this->assertTrue(Project::visibleTo($this->staff)->whereKey($project->id)->exists());
        $this->actingAs($this->staff)->get(route('project.show', $project->id))
            ->assertStatus(200)
            ->assertSee('Staff Satu')
            ->assertSee('Developer');

        // Duplicate member is rejected.
        $this->actingAs($this->manager)->postJson(route('project.members.store', $project->id), [
            'user_id' => $this->staff->id,
            'role' => 'lead',
        ])->assertStatus(422);

        // Edit role.
        $this->actingAs($this->manager)->putJson(route('project.members.update', $member->id), [
            'role' => 'lead',
        ])->assertStatus(200);
        $this->assertSame('lead', $member->fresh()->role);

        // Remove member.
        $this->actingAs($this->manager)->deleteJson(route('project.members.destroy', $member->id))->assertStatus(200);
        $this->assertDatabaseMissing('project_members', ['id' => $member->id]);
        $this->assertFalse(Project::visibleTo($this->staff)->whereKey($project->id)->exists());
    }
}

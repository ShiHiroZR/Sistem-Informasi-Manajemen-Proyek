<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectDraftManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_po_can_view_edit_page_for_own_draft_project(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Draft Proyek Baru',
            'description' => 'Deskripsi draft',
            'requirements' => 'Fitur 1, Fitur 2',
            'budget' => 15000000,
            'estimated_duration' => 45,
            'status' => 'draft',
            'po_id' => $po->id,
        ]);

        $response = $this->actingAs($po)->get(route('projects.edit', $project));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Edit')
            ->where('project.title', 'Draft Proyek Baru')
        );
    }

    public function test_po_can_update_draft_project_and_keep_it_as_draft(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Draft Awal',
            'description' => 'Deskripsi awal',
            'requirements' => 'Req awal',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'status' => 'draft',
            'po_id' => $po->id,
        ]);

        $response = $this->actingAs($po)->put(route('projects.update', $project), [
            'title' => 'Draft Diperbarui',
            'description' => 'Deskripsi telah diperbarui',
            'requirements' => 'Req baru',
            'target_end_date' => now()->addDays(60)->toDateString(),
            'action' => 'draft',
        ]);

        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');

        $project->refresh();
        $this->assertEquals('Draft Diperbarui', $project->title);
        $this->assertEquals('draft', $project->status);
    }

    public function test_po_can_update_draft_project_and_immediately_open_bidding(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Draft Siap Buka',
            'description' => 'Deskripsi siap',
            'budget' => 25000000,
            'estimated_duration' => 60,
            'status' => 'draft',
            'po_id' => $po->id,
        ]);

        $response = $this->actingAs($po)->put(route('projects.update', $project), [
            'title' => 'Proyek Tender Resmi',
            'description' => 'Deskripsi lengkap',
            'target_end_date' => now()->addDays(60)->toDateString(),
            'action' => 'open_bidding',
        ]);

        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');

        $project->refresh();
        $this->assertEquals('Proyek Tender Resmi', $project->title);
        $this->assertEquals('open_bidding', $project->status);
    }

    public function test_po_cannot_edit_non_draft_project(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Proyek Sedang Bidding',
            'description' => 'Deskripsi',
            'budget' => 20000000,
            'estimated_duration' => 45,
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        $editRes = $this->actingAs($po)->get(route('projects.edit', $project));
        $editRes->assertRedirect(route('projects.show', $project));
        $editRes->assertSessionHas('error');

        $updateRes = $this->actingAs($po)->put(route('projects.update', $project), [
            'title' => 'Coba Ubah',
            'description' => 'Coba ubah deskripsi',
            'budget' => 20000000,
            'estimated_duration' => 45,
            'action' => 'draft',
        ]);
        $updateRes->assertRedirect(route('projects.show', $project));
        $updateRes->assertSessionHas('error');
    }

    public function test_po_cannot_edit_another_po_draft_project(): void
    {
        $po1 = User::factory()->create(['role' => 'po']);
        $po2 = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Draft Milik PO 2',
            'description' => 'Deskripsi',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'status' => 'draft',
            'po_id' => $po2->id,
        ]);

        $response = $this->actingAs($po1)->get(route('projects.edit', $project));
        $response->assertStatus(403);

        $updateRes = $this->actingAs($po1)->put(route('projects.update', $project), [
            'title' => 'Coba Hack Title',
            'description' => 'Hack',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'action' => 'draft',
        ]);
        $updateRes->assertStatus(403);
    }

    public function test_non_po_cannot_access_project_edit(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        $project = Project::create([
            'title' => 'Draft Khusus PO',
            'description' => 'Deskripsi',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'status' => 'draft',
            'po_id' => $po->id,
        ]);

        $response = $this->actingAs($pm)->get(route('projects.edit', $project));
        $response->assertStatus(403);
    }

    public function test_po_can_delete_own_draft_project(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Draft Akan Dihapus PO',
            'description' => 'Deskripsi draft',
            'budget' => 5000000,
            'estimated_duration' => 15,
            'status' => 'draft',
            'po_id' => $po->id,
        ]);

        $response = $this->actingAs($po)->delete(route('projects.destroy', $project));
        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_po_can_delete_own_non_draft_project(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Proyek Bidding Aktif',
            'description' => 'Dapat dihapus PO pemiliknya',
            'budget' => 50000000,
            'estimated_duration' => 60,
            'status' => 'open_bidding',
            'po_id' => $po->id,
        ]);

        $response = $this->actingAs($po)->delete(route('projects.destroy', $project));
        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_po_cannot_delete_another_pos_project(): void
    {
        $po1 = User::factory()->create(['role' => 'po']);
        $po2 = User::factory()->create(['role' => 'po']);

        $draftProject = Project::create([
            'title' => 'Draft PO Lain',
            'description' => 'Deskripsi',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'status' => 'draft',
            'po_id' => $po2->id,
        ]);

        $activeProject = Project::create([
            'title' => 'Proyek Aktif PO Lain',
            'description' => 'Deskripsi',
            'budget' => 25000000,
            'estimated_duration' => 45,
            'status' => 'open_bidding',
            'po_id' => $po2->id,
        ]);

        $this->actingAs($po1)->delete(route('projects.destroy', $draftProject))->assertStatus(403);
        $this->assertDatabaseHas('projects', ['id' => $draftProject->id, 'deleted_at' => null]);

        $this->actingAs($po1)->delete(route('projects.destroy', $activeProject))->assertStatus(403);
        $this->assertDatabaseHas('projects', ['id' => $activeProject->id, 'deleted_at' => null]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SmartActionAndTeamAvailabilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_smart_action_progresses_from_recruiting_to_kanban_to_bast()
    {
        $po = User::where('role', 'po')->first() ?? User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $timUser = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Smart Action Flow',
            'description' => 'Menguji transisi single button smart action',
            'budget' => 20000000,
            'estimated_duration' => 45,
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'status' => 'on_going',
        ]);

        // 1. TAHAP 1: Belum ada tim -> Tombol Pintar mengarah ke Rekrut Tim
        $actionStage1 = $project->smartAction($pm);
        $this->assertEquals('rekrut_tim', $actionStage1['stage']);
        $this->assertStringContainsString('Rekrut Anggota Tim', $actionStage1['label']);
        $this->assertStringContainsString('#section-kontrak', $actionStage1['url']);

        // Dashboard PM juga menampilkan tombol rekrut tim
        $dashRes = $this->actingAs($pm)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Rekrut Anggota Tim');

        // 2. TAHAP 2: PM mengundang anggota tim -> Tombol Pintar otomatis beralih ke Papan Kanban
        $dummyKontrak = UploadedFile::fake()->create('Kontrak_Kerja.pdf', 100, 'application/pdf');
        $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $timUser->id,
            'role_in_project' => 'Backend Developer',
            'contract_file' => $dummyKontrak,
        ]);

        $project->refresh();
        $this->assertEquals(1, $project->teamMembers()->count());

        $actionStage2 = $project->smartAction($pm);
        $this->assertEquals('kanban', $actionStage2['stage']);
        $this->assertStringContainsString('Papan Jadwal & Kanban', $actionStage2['label']);
        $this->assertEquals(route('schedules.index', $project), $actionStage2['url']);

        // Dashboard Anggota Tim juga langsung menampilkan tombol menuju Papan Kanban
        $member = TeamMember::where('project_id', $project->id)->where('user_id', $timUser->id)->first();
        $member->update(['status' => 'accepted']);
        $timUser->refresh();

        $actionTim = $project->smartAction($timUser);
        $this->assertEquals('kanban', $actionTim['stage']);
        $this->assertEquals(route('schedules.index', $project), $actionTim['url']);

        $timDash = $this->actingAs($timUser)->get(route('dashboard'));
        $timDash->assertOk();
        $timDash->assertSee('Papan Jadwal & Kanban');

        // 3. TAHAP 3: Progres proyek mencapai 100% -> Tombol Pintar PM beralih ke Serah Terima & BAST
        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Final Milestone',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'progress' => 100,
            'order' => 1,
        ]);
        Task::create([
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'title' => 'Final Task',
            'status' => 'done',
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->toDateString(),
            'weight' => 100,
            'progress' => 100,
        ]);

        $project->refresh();
        $this->assertEquals(100, $project->calculateOverallProgress());

        $actionStage3 = $project->smartAction($pm);
        $this->assertEquals('bast', $actionStage3['stage']);
        $this->assertStringContainsString('Serah Terima', $actionStage3['label']);
        $this->assertStringNotContainsString('& BAST', $actionStage3['label']);
        $this->assertStringContainsString('#section-bast', $actionStage3['url']);
    }

    public function test_only_available_users_can_be_selected_and_invited_to_team()
    {
        $po = User::where('role', 'po')->first() ?? User::factory()->create(['role' => 'po']);
        $pm1 = User::factory()->create(['role' => 'pm']);
        $pm2 = User::factory()->create(['role' => 'pm']);

        $busyStudent = User::factory()->create(['role' => 'user', 'name' => 'Mahasiswa Sibuk']);
        $freeStudent = User::factory()->create(['role' => 'user', 'name' => 'Mahasiswa Siap Kerja']);

        // Proyek 1 sedang aktif berjalan dan merekrut busyStudent
        $project1 = Project::create([
            'title' => 'Proyek 1 Sedang Berjalan',
            'description' => 'Deskripsi proyek 1',
            'budget' => 15000000,
            'estimated_duration' => 30,
            'po_id' => $po->id,
            'pm_id' => $pm1->id,
            'status' => 'on_going',
        ]);
        TeamMember::create([
            'project_id' => $project1->id,
            'user_id' => $busyStudent->id,
            'role_in_project' => 'UI Designer',
            'status' => 'accepted',
            'invited_at' => now(),
        ]);

        // Proyek 2 baru dimulai oleh PM 2
        $project2 = Project::create([
            'title' => 'Proyek 2 Baru Dimulai',
            'description' => 'Deskripsi proyek 2',
            'budget' => 18000000,
            'estimated_duration' => 40,
            'po_id' => $po->id,
            'pm_id' => $pm2->id,
            'status' => 'on_going',
        ]);

        // Cek ketersediaan via helper User::getAvailableForTeam
        $availableUsers = User::getAvailableForTeam($project2);
        $this->assertTrue($availableUsers->contains('id', $freeStudent->id));
        $this->assertFalse($availableUsers->contains('id', $busyStudent->id));
        $this->assertFalse($availableUsers->contains('id', $pm1->id)); // PM proyek aktif lain juga tidak tersedia

        // Cek helper model
        $this->assertTrue($freeStudent->isAvailableForTeam($project2));
        $this->assertFalse($busyStudent->isAvailableForTeam($project2));

        // Tampilan detail proyek 2 hanya menampilkan user yang tersedia di dropdown
        $showView = $this->actingAs($pm2)->get(route('projects.show', $project2));
        $showView->assertOk();
        $showView->assertSee($freeStudent->name);
        $showView->assertDontSee($busyStudent->name);

        // Validasi Backend: Jika PM 2 memaksa mengundang busyStudent, request ditolak
        $dummyKontrak = UploadedFile::fake()->create('Kontrak_Paksa.pdf', 100, 'application/pdf');
        $inviteFail = $this->actingAs($pm2)->post(route('team.invite', $project2), [
            'user_id' => $busyStudent->id,
            'role_in_project' => 'Frontend',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteFail->assertRedirect();
        $inviteFail->assertSessionHas('error');

        $this->assertEquals(0, $project2->teamMembers()->count());

        // Undangan terhadap mahasiswa yang available berhasil
        $inviteSuccess = $this->actingAs($pm2)->post(route('team.invite', $project2), [
            'user_id' => $freeStudent->id,
            'role_in_project' => 'Frontend',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteSuccess->assertRedirect();
        $inviteSuccess->assertSessionHas('success');

        $this->assertEquals(1, $project2->teamMembers()->count());
    }

    public function test_team_size_limit_blocks_excess_invites_and_concurrent_acceptance_when_full(): void
    {
        $po = User::where('role', 'po')->first() ?? User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $candidateA = User::factory()->create(['role' => 'user', 'name' => 'Kandidat A']);
        $candidateB = User::factory()->create(['role' => 'user', 'name' => 'Kandidat B']);
        $candidateC = User::factory()->create(['role' => 'user', 'name' => 'Kandidat C']);

        $project = Project::create([
            'title' => 'Proyek Batas Tim 1 Orang',
            'description' => 'Menguji batas jumlah anggota tim dari bidding',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'status' => 'on_going',
        ]);

        // Proposal pemenang menetapkan batas maksimal anggota tim = 1 orang
        \App\Models\Proposal::create([
            'project_id' => $project->id,
            'pm_id' => $pm->id,
            'offered_budget' => 10000000,
            'offered_duration' => 30,
            'team_size' => 1,
            'status' => 'accepted',
        ]);

        $dummyKontrak = UploadedFile::fake()->create('Kontrak_Tim.pdf', 150, 'application/pdf');

        // 1. PM mengundang Kandidat A dan Kandidat B secara bersamaan (slot masih 0/1)
        $inviteA = $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidateA->id,
            'role_in_project' => 'Frontend Developer',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteA->assertSessionHas('success');

        $inviteB = $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidateB->id,
            'role_in_project' => 'Frontend Developer',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteB->assertSessionHas('success');

        $tmA = TeamMember::where('project_id', $project->id)->where('user_id', $candidateA->id)->firstOrFail();
        $tmB = TeamMember::where('project_id', $project->id)->where('user_id', $candidateB->id)->firstOrFail();

        // 2. Kandidat A menyetujui undangan lebih dulu -> Berhasil & kuota penuh (1/1)
        $acceptA = $this->actingAs($candidateA)->post(route('team.respond', $tmA), [
            'response' => 'accepted',
        ]);
        $acceptA->assertRedirect(route('dashboard'));
        $acceptA->assertSessionHas('success');

        $tmA->refresh();
        $candidateA->refresh();
        $this->assertEquals('accepted', $tmA->status);
        $this->assertEquals('tim', $candidateA->role);
        $this->assertTrue($project->fresh()->isTeamFull());

        // 3. Halaman detail undangan Kandidat B menampilkan peringatan kuota sudah penuh
        $showInviteB = $this->actingAs($candidateB)->get(route('team.show_invite', $tmB));
        $showInviteB->assertOk();
        $showInviteB->assertSee('Kuota Anggota Tim Proyek Sudah Penuh');

        // 4. Kandidat B mencoba menyetujui undangan setelah penuh -> Gagal & tidak masuk ke tim
        $acceptB = $this->actingAs($candidateB)->post(route('team.respond', $tmB), [
            'response' => 'accepted',
        ]);
        $acceptB->assertRedirect(route('dashboard'));
        $acceptB->assertSessionHas('error');

        $tmB->refresh();
        $candidateB->refresh();
        $this->assertEquals('rejected', $tmB->status);
        $this->assertEquals('user', $candidateB->role);
        $this->assertEquals(1, $project->teamMembers()->where('status', 'accepted')->count());

        // 5. PM mencoba mengundang Kandidat C setelah kuota terpenuhi -> Ditolak
        $inviteC = $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidateC->id,
            'role_in_project' => 'Backend Developer',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteC->assertRedirect();
        $inviteC->assertSessionHas('error');
        $this->assertDatabaseMissing('team_members', [
            'project_id' => $project->id,
            'user_id' => $candidateC->id,
        ]);

        // 6. Tampilan detail proyek menampilkan kuota terpenuhi dan mengunci form undangan
        $projectView = $this->actingAs($pm)->get(route('projects.show', $project));
        $projectView->assertOk();
        $projectView->assertSee('Kuota Anggota Tim Sudah Terpenuhi');
    }

    public function test_active_dashboards_exclude_archived_selesai_projects()
    {
        $po = User::where('role', 'po')->first() ?? User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $timUser = User::factory()->create(['role' => 'tim']);

        $archivedProject = Project::create([
            'title' => 'Proyek Arsip Lama',
            'description' => 'Sudah selesai dan diarsipkan',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'status' => 'selesai',
        ]);

        $activeProject = Project::create([
            'title' => 'Proyek Aktif Sekarang',
            'description' => 'Sedang dikerjakan sekarang',
            'budget' => 15000000,
            'estimated_duration' => 45,
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'status' => 'on_going',
        ]);

        TeamMember::create([
            'project_id' => $archivedProject->id,
            'user_id' => $timUser->id,
            'role_in_project' => 'Frontend Developer',
            'status' => 'accepted',
            'invited_at' => now()->subMonths(2),
            'responded_at' => now()->subMonths(2),
        ]);

        TeamMember::create([
            'project_id' => $activeProject->id,
            'user_id' => $timUser->id,
            'role_in_project' => 'Frontend',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        $archivedMs = Milestone::create([
            'project_id' => $archivedProject->id,
            'title' => 'Milestone Arsip',
            'order' => 1,
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->subMonth()->toDateString(),
        ]);

        Task::create([
            'project_id' => $archivedProject->id,
            'milestone_id' => $archivedMs->id,
            'title' => 'Task Proyek Arsip',
            'assigned_to' => $timUser->id,
            'status' => 'done',
        ]);

        $activeMs = Milestone::create([
            'project_id' => $activeProject->id,
            'title' => 'Milestone Aktif',
            'order' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeeks(2)->toDateString(),
        ]);

        Task::create([
            'project_id' => $activeProject->id,
            'milestone_id' => $activeMs->id,
            'title' => 'Task Proyek Aktif',
            'assigned_to' => $timUser->id,
            'status' => 'in_progress',
        ]);

        // Dashboard Tim hanya menampilkan proyek aktif & task aktif (bukan arsip selesai)
        $timDash = $this->actingAs($timUser)->get(route('dashboard'));
        $timDash->assertOk();
        $timDash->assertViewIs('dashboards.tim');
        $timDash->assertSee('Proyek Aktif Sekarang');
        $timDash->assertSee('Task Proyek Aktif');
        $timDash->assertDontSee('Proyek Arsip Lama');
        $timDash->assertDontSee('Task Proyek Arsip');

        // Dashboard PM juga hanya menampilkan proyek aktif yang sedang dipimpin
        $pmDash = $this->actingAs($pm)->get(route('dashboard'));
        $pmDash->assertOk();
        $pmDash->assertViewIs('dashboards.pm');
        $pmDash->assertSee('Proyek Aktif Sekarang');
        $pmDash->assertDontSee('Proyek Arsip Lama');
    }
}

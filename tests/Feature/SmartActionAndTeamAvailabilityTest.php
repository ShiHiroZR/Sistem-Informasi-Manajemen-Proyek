<?php

namespace Tests\Feature;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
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
        $dashRes->assertInertia(fn (Assert $page) => $page
            ->component('Dashboards/Pm')
            ->where('myLedProjects.0.smart_action.label', fn ($label) => str_contains($label, 'Rekrut Anggota Tim'))
        );

        // 2. TAHAP 2: PM baru mengundang anggota tim (belum disetujui) -> Tetap di Tahap Rekrut Tim
        $dummyKontrak = UploadedFile::fake()->create('Kontrak_Kerja.pdf', 100, 'application/pdf');
        $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $timUser->id,
            'role_in_project' => 'Backend Developer',
            'contract_file' => $dummyKontrak,
        ]);

        $project->refresh();
        $this->assertEquals(1, $project->teamMembers()->count());

        $actionStillRecruiting = $project->smartAction($pm);
        $this->assertEquals('rekrut_tim', $actionStillRecruiting['stage']);

        // Setelah anggota tim menyetujui undangan -> Tombol Pintar beralih ke Papan Kanban
        $member = TeamMember::where('project_id', $project->id)->where('user_id', $timUser->id)->first();
        $this->actingAs($timUser)->post(route('team.respond', $member), [
            'response' => 'accepted',
            'signed_contract' => UploadedFile::fake()->create('Kontrak_Tim_Signed.pdf', 120, 'application/pdf'),
        ]);
        $timUser->refresh();
        $project->refresh();

        $actionStage2 = $project->smartAction($pm);
        $this->assertEquals('kanban', $actionStage2['stage']);
        $this->assertStringContainsString('Papan Jadwal', $actionStage2['label']);
        $this->assertEquals(route('schedules.index', $project), $actionStage2['url']);

        $actionTim = $project->smartAction($timUser);
        $this->assertEquals('kanban', $actionTim['stage']);
        $this->assertEquals(route('schedules.index', $project), $actionTim['url']);

        $timDash = $this->actingAs($timUser)->get(route('dashboard'));
        $timDash->assertOk();
        $timDash->assertInertia(fn (Assert $page) => $page
            ->component('Dashboards/Tim')
            ->where('activeMemberships.0.project.smart_action.label', fn ($label) => str_contains($label, 'Papan Jadwal'))
        );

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
        $showView->assertInertia(function (Assert $page) use ($freeStudent, $busyStudent) {
            $page->component('Projects/Show');
            $names = collect($page->toArray()['props']['availableUsersForTeam'])->pluck('name')->all();
            $this->assertContains($freeStudent->name, $names);
            $this->assertNotContains($busyStudent->name, $names);
        });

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
            'signed_contract' => UploadedFile::fake()->create('Kontrak_A_Signed.pdf', 120, 'application/pdf'),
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
        $showInviteB->assertInertia(fn (Assert $page) => $page
            ->component('Team/Invite')
            ->where('teamMember.project.is_team_full', true)
        );

        // 4. Kandidat B mencoba menyetujui undangan setelah penuh -> Gagal & tidak masuk ke tim
        $acceptB = $this->actingAs($candidateB)->post(route('team.respond', $tmB), [
            'response' => 'accepted',
            'signed_contract' => UploadedFile::fake()->create('Kontrak_B_Signed.pdf', 120, 'application/pdf'),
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

        // 6. Tampilan detail proyek menandai kuota terpenuhi dan mengunci form undangan
        $projectView = $this->actingAs($pm)->get(route('projects.show', $project));
        $projectView->assertOk();
        $projectView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('project.is_team_full', true)
        );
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
        $timDash->assertInertia(function (Assert $page) {
            $page->component('Dashboards/Tim');
            $props = $page->toArray()['props'];
            $projTitles = collect($props['activeMemberships'])->pluck('project.title')->all();
            $taskTitles = collect($props['myTasks'])->pluck('title')->all();
            $this->assertContains('Proyek Aktif Sekarang', $projTitles);
            $this->assertContains('Task Proyek Aktif', $taskTitles);
            $this->assertNotContains('Proyek Arsip Lama', $projTitles);
            $this->assertNotContains('Task Proyek Arsip', $taskTitles);
        });

        // Dashboard PM juga hanya menampilkan proyek aktif yang sedang dipimpin
        $pmDash = $this->actingAs($pm)->get(route('dashboard'));
        $pmDash->assertOk();
        $pmDash->assertInertia(function (Assert $page) {
            $page->component('Dashboards/Pm');
            $projTitles = collect($page->toArray()['props']['myLedProjects'])->pluck('title')->all();
            $this->assertContains('Proyek Aktif Sekarang', $projTitles);
            $this->assertNotContains('Proyek Arsip Lama', $projTitles);
        });
    }

    public function test_smart_action_waits_until_full_team_quota_is_accepted(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $candidate1 = User::factory()->create(['role' => 'user']);
        $candidate2 = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Kuota Tim 2 Orang',
            'description' => 'Testing batas kuota tim penuh sebelum lanjut tahap',
            'budget' => 15000000,
            'estimated_duration' => 30,
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'status' => 'on_going',
        ]);

        \App\Models\Proposal::create([
            'project_id' => $project->id,
            'pm_id' => $pm->id,
            'offered_budget' => 15000000,
            'offered_duration' => 30,
            'team_size' => 2,
            'status' => 'accepted',
        ]);

        // 0/2 -> rekrut_tim
        $this->assertEquals('rekrut_tim', $project->smartAction($pm)['stage']);

        // Invite kandidat 1 & kandidat 1 baru diundang (belum accept) -> tetap rekrut_tim
        $dummyKontrak = UploadedFile::fake()->create('Kontrak1.pdf', 100, 'application/pdf');
        $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidate1->id,
            'role_in_project' => 'Frontend',
            'contract_file' => $dummyKontrak,
        ]);
        $project->refresh();
        $this->assertEquals('rekrut_tim', $project->smartAction($pm)['stage']);

        // Kandidat 1 accept (1/2 terisi) -> HARUS TETAP rekrut_tim karena kuota 2 belum terpenuhi
        $tm1 = TeamMember::where('project_id', $project->id)->where('user_id', $candidate1->id)->firstOrFail();
        $this->actingAs($candidate1)->post(route('team.respond', $tm1), [
            'response' => 'accepted',
            'signed_contract' => UploadedFile::fake()->create('Kontrak1_Signed.pdf', 120, 'application/pdf'),
        ]);
        $project->refresh();
        $this->assertEquals('rekrut_tim', $project->smartAction($pm)['stage']);
        $this->assertStringContainsString('1/2', $project->smartAction($pm)['hint']);

        $this->actingAs($pm)->get(route('projects.show', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('project.is_recruiting_team', true)
                ->where('project.is_team_full', false)
            );

        // Invite kandidat 2 -> masih 1/2 -> tetap rekrut_tim
        $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidate2->id,
            'role_in_project' => 'Backend',
            'contract_file' => UploadedFile::fake()->create('Kontrak2.pdf', 100, 'application/pdf'),
        ]);
        $project->refresh();
        $this->assertEquals('rekrut_tim', $project->smartAction($pm)['stage']);

        // Kandidat 2 accept (2/2 terisi) -> BARU lanjut ke kanban
        $tm2 = TeamMember::where('project_id', $project->id)->where('user_id', $candidate2->id)->firstOrFail();
        $this->actingAs($candidate2)->post(route('team.respond', $tm2), [
            'response' => 'accepted',
            'signed_contract' => UploadedFile::fake()->create('Kontrak2_Signed.pdf', 120, 'application/pdf'),
        ]);
        $project->refresh();
        $this->assertEquals('kanban', $project->smartAction($pm)['stage']);

        $this->actingAs($pm)->get(route('projects.show', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('project.is_recruiting_team', false)
                ->where('project.is_team_full', true)
            );
    }

    public function test_invited_and_uninvolved_or_rejected_bidders_cannot_view_internal_project_details(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $acceptedMember = User::factory()->create(['role' => 'tim']);
        $invitedOnly = User::factory()->create(['role' => 'user']);
        $rejectedBidder = User::factory()->create(['role' => 'user']);
        $stranger = User::factory()->create(['role' => 'user']);

        $project = Project::create([
            'title' => 'Proyek Rahasia Internal',
            'description' => 'Deskripsi publik proyek',
            'budget' => 25000000,
            'estimated_duration' => 40,
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'status' => 'on_going',
        ]);

        TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $acceptedMember->id,
            'role_in_project' => 'Backend',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        $pendingInvite = TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $invitedOnly->id,
            'role_in_project' => 'QA',
            'status' => 'invited',
            'invited_at' => now(),
        ]);

        \App\Models\Proposal::create([
            'project_id' => $project->id,
            'pm_id' => $rejectedBidder->id,
            'offered_budget' => 20000000,
            'offered_duration' => 35,
            'team_size' => 2,
            'notes' => 'Proposal ditolak PO',
            'status' => 'rejected',
        ]);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone Internal Rahasia',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
            'order' => 1,
        ]);

        // 1. User yang baru diinvite (belum accept) TIDAK BOLEH melihat detail proyek, jadwal, atau daftar proyek internal
        $this->actingAs($invitedOnly)->get(route('projects.show', $project))->assertStatus(403);
        $this->actingAs($invitedOnly)->get(route('schedules.index', $project))->assertStatus(403);
        $this->actingAs($invitedOnly)->post(route('comments.store', $project), ['body' => 'Illegal comment'])->assertStatus(403);
        $this->actingAs($invitedOnly)->get(route('projects.index'))
            ->assertInertia(function (Assert $page) {
                $page->component('Projects/Index');
                $titles = collect($page->toArray()['props']['projects']['data'])->pluck('title')->all();
                $this->assertNotContains('Proyek Rahasia Internal', $titles);
            });
        // Namun masih bisa membuka halaman undangan miliknya sendiri untuk menyetujui/menolak kontrak
        $this->actingAs($invitedOnly)->get(route('team.show_invite', $pendingInvite))->assertOk();

        // 2. Stranger sama sekali tidak boleh melihat detail proyek atau jadwal
        $this->actingAs($stranger)->get(route('projects.show', $project))->assertStatus(403);
        $this->actingAs($stranger)->get(route('schedules.index', $project))->assertStatus(403);

        // 3. Pengaju proposal yang ditolak hanya boleh melihat detail proyek & status proposalnya, tanpa detail internal
        $bidderView = $this->actingAs($rejectedBidder)->get(route('projects.show', $project));
        $bidderView->assertOk();
        $bidderView->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('project.title', 'Proyek Rahasia Internal')
            ->where('permissions.is_involved', false)
            ->where('permissions.show_full_tabs', false)
            ->where('myProposal.status', 'rejected')
            ->where('changeRequests', [])
            ->where('project.team_members', [])
            ->where('project.milestones', [])
            ->where('project.comments', [])
        );
        $this->actingAs($rejectedBidder)->get(route('schedules.index', $project))->assertStatus(403);

        // 4. Anggota tim resmi (accepted) dan PM melihat seluruh tab & jadwal
        $this->actingAs($acceptedMember)->get(route('projects.show', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->where('permissions.is_involved', true)
                ->where('permissions.show_full_tabs', true)
            );
        $this->actingAs($acceptedMember)->get(route('schedules.index', $project))->assertOk();
    }

    public function test_team_accept_requires_signed_contract_and_hides_rejected_members_in_project_team_list(): void
    {
        Storage::fake('public');

        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $candidateAccept = User::factory()->create(['role' => 'user', 'name' => 'Andi Penerima']);
        $candidateReject = User::factory()->create(['role' => 'user', 'name' => 'Budi Penolak']);

        $project = Project::create([
            'title' => 'Proyek Uji Kontrak Bertandatangan',
            'description' => 'Memastikan syarat upload kontrak dan penyembunyian penolak.',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        Proposal::create([
            'project_id' => $project->id,
            'pm_id' => $pm->id,
            'status' => 'accepted',
            'offered_budget' => 12000000,
            'offered_duration' => 30,
            'team_size' => 3,
        ]);

        $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidateAccept->id,
            'role_in_project' => 'Frontend',
            'contract_file' => UploadedFile::fake()->create('Draft_Andi.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $candidateReject->id,
            'role_in_project' => 'UI Designer',
            'contract_file' => UploadedFile::fake()->create('Draft_Budi.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $tmAccept = TeamMember::where('project_id', $project->id)->where('user_id', $candidateAccept->id)->firstOrFail();
        $tmReject = TeamMember::where('project_id', $project->id)->where('user_id', $candidateReject->id)->firstOrFail();

        // 1. Menerima undangan tanpa mengunggah kontrak bertandatangan harus gagal validasi
        $this->actingAs($candidateAccept)
            ->post(route('team.respond', $tmAccept), ['response' => 'accepted'])
            ->assertSessionHasErrors('signed_contract');

        $this->assertEquals('invited', $tmAccept->fresh()->status);

        // 2. Menerima dengan mengunggah kontrak bertandatangan berhasil & menyimpan versi dokumen ke-2
        $this->actingAs($candidateAccept)
            ->post(route('team.respond', $tmAccept), [
                'response' => 'accepted',
                'signed_contract' => UploadedFile::fake()->create('Kontrak_Andi_Signed.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('dashboard'));

        $tmAccept->refresh();
        $this->assertEquals('accepted', $tmAccept->status);
        $this->assertEquals('Kontrak_Andi_Signed.pdf', $tmAccept->contract_original_name);
        $this->assertEquals(2, $tmAccept->latestContractDocument?->version);

        // 3. Menolak undangan tidak memerlukan upload file
        $this->actingAs($candidateReject)
            ->post(route('team.respond', $tmReject), ['response' => 'rejected'])
            ->assertRedirect(route('dashboard'));

        $this->assertEquals('rejected', $tmReject->fresh()->status);

        // 4. Halaman detail proyek tidak menampilkan anggota yang menolak, dan user penolak masih bisa dicari kembali untuk diundang
        $showRes = $this->actingAs($pm)->get(route('projects.show', $project));
        $showRes->assertOk();
        $showRes->assertInertia(function (Assert $page) use ($candidateAccept, $candidateReject) {
            $page->component('Projects/Show');
            $props = $page->toArray()['props'];
            $shownNames = collect($props['project']['team_members'])->pluck('user_name')->all();
            $availableNames = collect($props['availableUsersForTeam'])->pluck('name')->all();

            $this->assertContains($candidateAccept->name, $shownNames);
            $this->assertNotContains($candidateReject->name, $shownNames);
            $this->assertContains($candidateReject->name, $availableNames);
        });
    }

    public function test_po_bast_approval_requires_signed_document(): void
    {
        Storage::fake('public');

        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        $project = Project::create([
            'title' => 'Proyek Uji BAST Bertandatangan PO',
            'description' => 'Memastikan PO wajib mengunggah BAST bertandatangan saat menyetujui.',
            'status' => 'handover',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        // 1. Menyetujui BAST tanpa mengunggah file bertandatangan harus gagal validasi
        $this->actingAs($po)
            ->post(route('bast.review', $project), [
                'status' => 'approved',
                'notes' => 'Disetujui tanpa file',
            ])
            ->assertSessionHasErrors('signed_file');

        $this->assertEquals('handover', $project->fresh()->status);

        // 2. Meminta revisi BAST tetap bisa tanpa upload file bertandatangan
        $this->actingAs($po)
            ->post(route('bast.review', $project), [
                'status' => 'revision',
                'notes' => 'Perbaiki halaman tanda tangan.',
            ])
            ->assertSessionDoesntHaveErrors();

        // 3. Menyetujui BAST dengan file bertandatangan berhasil mengesahkan & menutup proyek
        $this->actingAs($po)
            ->post(route('bast.review', $project), [
                'status' => 'approved',
                'notes' => 'BAST sudah ditandatangani kedua belah pihak.',
                'signed_file' => UploadedFile::fake()->create('BAST_Signed_PO_Final.pdf', 250, 'application/pdf'),
            ])
            ->assertRedirect();

        $project->refresh();
        $this->assertEquals('selesai', $project->status);
        $this->assertEquals('BAST_Signed_PO_Final.pdf', $project->latestBastDocument?->original_name);
    }
}

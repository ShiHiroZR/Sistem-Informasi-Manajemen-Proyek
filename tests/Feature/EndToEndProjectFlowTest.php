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

class EndToEndProjectFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_end_to_end_project_management_flow(): void
    {
        Storage::fake('public');

        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'user']); // Calon PM (belum terikat proyek aktif)
        $userBiasa = User::factory()->create(['role' => 'user']); // User biasa (belum punya role tim)
        $this->assertEquals('user', $userBiasa->role);

        // -------------------------------------------------------------
        // LANGKAH 1: PO Buat Project Baru & Lampirkan Template Proposal Sendiri
        // -------------------------------------------------------------
        $dummyPOTemplate = UploadedFile::fake()->create('Template_Proposal_IoT_Khusus_PO.docx', 350, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $projectResponse = $this->actingAs($po)->post(route('projects.store'), [
            'title' => 'Sistem Monitoring IoT Limbah Industri',
            'description' => 'Monitoring sensor pH dan debit limbah secara realtime.',
            'requirements' => "- Modul telemetry sensor\n- Dashboard alert",
            'target_end_date' => now()->addDays(75)->toDateString(),
            'bidding_deadline' => now()->addDays(20)->format('Y-m-d\TH:i'),
            'proposal_template_file' => $dummyPOTemplate,
            'action' => 'open_bidding',
        ]);

        $projectResponse->assertRedirect();
        $project = Project::where('title', 'Sistem Monitoring IoT Limbah Industri')->firstOrFail();
        $this->assertEquals('open_bidding', $project->status);
        $this->assertEquals($po->id, $project->po_id);
        $this->assertNotNull($project->template_id);
        $this->assertEquals('Template_Proposal_IoT_Khusus_PO.docx', $project->template->original_name);
        $this->assertEquals($po->id, $project->template->uploaded_by);

        // Uji PO dapat mengupdate template proposal proyek
        $dummyPOTemplateV2 = UploadedFile::fake()->create('Template_Proposal_IoT_Revisi_PO.docx', 400, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $updateTplResponse = $this->actingAs($po)->post(route('projects.update_template', $project), [
            'proposal_template_file' => $dummyPOTemplateV2,
        ]);
        $updateTplResponse->assertRedirect();
        $project->refresh();
        $this->assertEquals('Template_Proposal_IoT_Revisi_PO.docx', $project->template->original_name);

        // -------------------------------------------------------------
        // LANGKAH 2: PM Mengajukan Proposal & Charter (Upload File Proposal v1 & Charter v1)
        // -------------------------------------------------------------
        $dummyProposalFile = UploadedFile::fake()->create('Proposal_IoT_Limbah.pdf', 500, 'application/pdf');
        $dummyBiddingCharter = UploadedFile::fake()->create('Charter_IoT_Limbah_Bidding.pdf', 300, 'application/pdf');

        $proposalResponse = $this->actingAs($pm)->post(route('proposals.store', $project), [
            'file' => $dummyProposalFile,
            'charter_file' => $dummyBiddingCharter,
            'offered_budget' => 20000000,
            'offered_duration' => 75,
            'team_size' => 3,
            'notes' => 'Kami menawarkan solusi arsitektur MQTT + Laravel dashboard.',
        ]);

        $proposalResponse->assertRedirect();
        $proposal = Proposal::where('project_id', $project->id)->where('pm_id', $pm->id)->firstOrFail();
        $this->assertEquals('submitted', $proposal->status);
        $this->assertNotNull($proposal->latestDocument);
        $this->assertEquals(1, $proposal->latestDocument->version);

        // -------------------------------------------------------------
        // LANGKAH 3: PO Review Proposal & Memilih PM Pemenang (Awarded)
        // -------------------------------------------------------------
        // Beri skor
        $reviewResponse = $this->actingAs($po)->post(route('proposals.review', $proposal), [
            'score' => 95.0,
            'notes' => 'Proposal sangat baik dan realistis.',
            'status' => 'accepted',
        ]);
        $reviewResponse->assertRedirect();

        // Pilih sebagai pemenang bidding
        $awardResponse = $this->actingAs($po)->post(route('projects.award', $project), [
            'proposal_id' => $proposal->id,
        ]);
        $awardResponse->assertRedirect();

        $project->refresh();
        $this->assertEquals('on_going', $project->status);
        $this->assertEquals($pm->id, $project->pm_id);

        // -------------------------------------------------------------
        // LANGKAH 4: PM Upload Project Charter & PO Menyetujui (On Going)
        // -------------------------------------------------------------
        $dummyCharter = UploadedFile::fake()->create('Charter_IoT_Limbah.docx', 300, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $charterResponse = $this->actingAs($pm)->post(route('charter.store', $project), [
            'file' => $dummyCharter,
            'notes' => 'Project Charter final telah ditandatangani stakeholder.',
        ]);
        $charterResponse->assertRedirect();

        $project->refresh();
        $this->assertEquals('on_going', $project->status);

        // PO Approve Charter
        $approveCharter = $this->actingAs($po)->post(route('charter.review', $project), [
            'status' => 'approved',
            'notes' => 'Charter disetujui, silakan mulai pengerjaan.',
        ]);
        $approveCharter->assertRedirect();

        $project->refresh();
        $this->assertEquals('on_going', $project->status);

        // -------------------------------------------------------------
        // LANGKAH 5: PM Invite User Biasa (Belum Punya Role Tim) & Upload Kontrak Kerja
        // -------------------------------------------------------------
        $dummyKontrak = UploadedFile::fake()->create('Kontrak_IoT_Dev.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $inviteResponse = $this->actingAs($pm)->post(route('team.invite', $project), [
            'user_id' => $userBiasa->id,
            'role_in_project' => 'Embedded System Engineer',
            'contract_file' => $dummyKontrak,
        ]);
        $inviteResponse->assertRedirect();

        $teamMember = TeamMember::where('project_id', $project->id)->where('user_id', $userBiasa->id)->firstOrFail();
        $this->assertEquals('invited', $teamMember->status);

        // -------------------------------------------------------------
        // LANGKAH 6: User Biasa Merespons & Menyetujui Kontrak Kerja -> Role Naik Jadi Tim
        // -------------------------------------------------------------
        $respondResponse = $this->actingAs($userBiasa)->post(route('team.respond', $teamMember), [
            'response' => 'accepted',
            'signed_contract' => UploadedFile::fake()->create('Kontrak_User_Signed.pdf', 150, 'application/pdf'),
        ]);
        $respondResponse->assertRedirect();

        $teamMember->refresh();
        $this->assertEquals('accepted', $teamMember->status);

        $userBiasa->refresh();
        $this->assertEquals('tim', $userBiasa->role); // Berhasil ter-upgrade menjadi tim!

        // -------------------------------------------------------------
        // LANGKAH 7: PM Menyusun Milestone & Task, lalu Simpan Baseline
        // -------------------------------------------------------------
        $milestoneResponse = $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Tahap 1: Perakitan Sensor Hardware',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ]);
        $milestoneResponse->assertRedirect();
        $milestone = Milestone::where('project_id', $project->id)->firstOrFail();

        $taskResponse = $this->actingAs($pm)->post(route('tasks.store', $project), [
            'milestone_id' => $milestone->id,
            'title' => 'Kalibrasi Sensor pH Sensor Probe',
            'assigned_to' => $userBiasa->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);
        $taskResponse->assertRedirect();
        $task = Task::where('project_id', $project->id)->firstOrFail();

        // Simpan baseline jadwal
        $baselineResponse = $this->actingAs($pm)->post(route('schedules.save_baseline', $project), [
            'label' => 'Baseline V1',
            'notes' => 'Jadwal awal disetujui.',
        ]);
        $baselineResponse->assertRedirect();
        $this->assertDatabaseHas('schedule_versions', [
            'project_id' => $project->id,
            'is_baseline' => true,
        ]);

        // -------------------------------------------------------------
        // LANGKAH 8: Hak Akses PO Ditolak (Read Only) & Tim Update Task
        // -------------------------------------------------------------
        // PO mencoba ubah status task -> harus 403 Forbidden!
        $poForbidden = $this->actingAs($po)->post(route('tasks.update_status', $task), [
            'status' => 'done',
        ]);
        $poForbidden->assertStatus(403);

        // Tim melampirkan bukti pengerjaan lalu update status task menjadi done
        $proofFile = UploadedFile::fake()->create('bukti_desain_db.png', 200, 'image/png');
        $this->actingAs($userBiasa)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 80,
            'progress_notes' => 'Skema database sudah selesai.',
            'attachment' => $proofFile,
        ])->assertRedirect();

        $timUpdate = $this->actingAs($userBiasa)->post(route('tasks.update_status', $task), [
            'status' => 'done',
        ]);
        $timUpdate->assertRedirect();

        $task->refresh();
        $this->assertEquals('done', $task->status);

        // Verifikasi kalkulasi progres otomatis naik
        $milestone->refresh();
        $this->assertEquals(100.0, (float)$milestone->progress);
        $this->assertEquals(100.0, $project->calculateOverallProgress());

        // -------------------------------------------------------------
        // LANGKAH 9: PM Request Perubahan Dana (Wajib Lampiran) -> PO Setujui
        // -------------------------------------------------------------
        $crFailNoFile = $this->actingAs($pm)->post(route('change_requests.store', $project), [
            'type' => 'budget',
            'reason' => 'Kenaikan harga komponen mikrokontroler impor',
            'change_kind' => 'tambah',
            'amount' => 3000000,
        ]);
        $crFailNoFile->assertSessionHasErrors('attachment');

        $crResponse = $this->actingAs($pm)->post(route('change_requests.store', $project), [
            'type' => 'budget',
            'reason' => 'Kenaikan harga komponen mikrokontroler impor',
            'change_kind' => 'tambah',
            'amount' => 3000000,
            'attachment' => UploadedFile::fake()->create('Nota_Komponen.pdf', 150, 'application/pdf'),
        ]);
        $crResponse->assertRedirect();

        $cr = $project->changeRequests()->where('status', 'pending')->firstOrFail();

        // PO Setujui perubahan dana
        $crReview = $this->actingAs($po)->post(route('change_requests.review', $cr), [
            'status' => 'approved',
            'review_notes' => 'Disetujui sesuai bukti nota supplier.',
        ]);
        $crReview->assertRedirect();

        $project->refresh();
        $this->assertEquals(23000000, (float)$project->budget); // 20jt + 3jt
        $this->assertDatabaseHas('budget_histories', [
            'project_id' => $project->id,
            'new_budget' => 23000000,
        ]);

        // -------------------------------------------------------------
        // LANGKAH 10: Upload Dokumen BAST (Fase 3)
        // -------------------------------------------------------------
        $dummyBast = UploadedFile::fake()->create('BAST_Serah_Terima_Final.pdf', 400, 'application/pdf');
        $bastResponse = $this->actingAs($pm)->post(route('bast.upload', $project), [
            'file' => $dummyBast,
            'notes' => 'Seluruh pekerjaan proyek telah diselesaikan dan diuji.',
        ]);
        $bastResponse->assertRedirect();

        $project->refresh();
        $this->assertEquals('handover', $project->status);

        // -------------------------------------------------------------
        // LANGKAH 11: PO Menyetujui BAST -> Proyek Resmi SELESAI (Arsip)
        // -------------------------------------------------------------
        $finalApproval = $this->actingAs($po)->post(route('bast.review', $project), [
            'status' => 'approved',
            'notes' => 'Pekerjaan dinyatakan selesai sempurna dan diterima dengan baik.',
            'signed_file' => UploadedFile::fake()->create('BAST_Signed_PO.pdf', 300, 'application/pdf'),
        ]);
        $finalApproval->assertRedirect();

        $project->refresh();
        $this->assertEquals('selesai', $project->status);
        $this->assertTrue($project->isReadOnly());
        $this->assertEquals(100.0, $project->calculateOverallProgress());
    }

    public function test_archived_selesai_project_always_reports_100_percent_progress(): void
    {
        $po = User::factory()->create(['role' => 'po']);

        $archivedNoTasks = Project::create([
            'title' => 'Proyek Arsip Lama',
            'description' => 'Arsip lama tanpa rincian task.',
            'budget' => 5000000,
            'estimated_duration' => 30,
            'status' => 'selesai',
            'po_id' => $po->id,
        ]);

        $this->assertEquals(100.0, $archivedNoTasks->calculateOverallProgress());

        $response = $this->actingAs($po)->get(route('projects.show', $archivedNoTasks));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('project.overall_progress', 100)
        );
    }

    public function test_all_pages_and_project_details_render_without_errors(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $superadmin = User::where('role', 'superadmin')->first() ?? User::factory()->create(['role' => 'superadmin']);
        $timUser = User::factory()->create(['role' => 'tim']);

        $sampleProject = Project::create([
            'title' => 'Proyek Render Test',
            'description' => 'Memastikan halaman detail & jadwal render tanpa error.',
            'budget' => 10000000,
            'estimated_duration' => 30,
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        // Uji render project detail page & jadwal untuk pihak yang terlibat & superadmin
        $this->actingAs($po)->get(route('projects.show', $sampleProject))->assertOk();
        $this->actingAs($pm)->get(route('projects.show', $sampleProject))->assertOk();
        $this->actingAs($pm)->get(route('schedules.index', $sampleProject))->assertOk();
        $this->actingAs($superadmin)->get(route('projects.show', $sampleProject))->assertOk();
        $this->actingAs($timUser)->get(route('projects.show', $sampleProject))->assertStatus(403);

        // Uji seluruh dashboard dan halaman navigasi utama
        $this->actingAs($po)->get(route('dashboard'))->assertOk();
        $this->actingAs($pm)->get(route('dashboard'))->assertOk();
        $this->actingAs($superadmin)->get(route('dashboard'))->assertOk();
        $this->actingAs($timUser)->get(route('dashboard'))->assertOk();
        $this->actingAs($po)->get(route('projects.index'))->assertOk();
        $this->actingAs($po)->get(route('templates.index'))->assertOk();
        $this->actingAs($superadmin)->get(route('users.index'))->assertOk();
        $this->actingAs($superadmin)->get(route('audit_logs.index'))->assertOk();
    }
}


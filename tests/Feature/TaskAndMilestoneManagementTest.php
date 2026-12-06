<?php

namespace Tests\Feature;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\ScheduleVersion;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TaskAndMilestoneManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $po;
    private User $pm;
    private User $anggota1;
    private User $anggota2;
    private Project $project;
    private Milestone $milestone;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->po = User::factory()->create(['role' => 'po']);
        $this->pm = User::factory()->create(['role' => 'pm']);

        // Siapkan user anggota tim
        $this->anggota1 = User::factory()->create(['role' => 'tim']);
        $this->anggota2 = User::factory()->create(['role' => 'tim']);

        $this->project = Project::create([
            'title' => 'Proyek Uji Jadwal & Baseline',
            'description' => 'Deskripsi proyek pengujian',
            'budget' => 25000000,
            'estimated_duration' => 60,
            'status' => 'on_going',
            'po_id' => $this->po->id,
            'pm_id' => $this->pm->id,
        ]);

        TeamMember::create([
            'project_id' => $this->project->id,
            'user_id' => $this->anggota1->id,
            'role_in_project' => 'Frontend Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        TeamMember::create([
            'project_id' => $this->project->id,
            'user_id' => $this->anggota2->id,
            'role_in_project' => 'Backend Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        $this->milestone = Milestone::create([
            'project_id' => $this->project->id,
            'title' => 'Milestone 1: Desain & Mockup',
            'description' => 'Tahap awal perancangan UI/UX',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'order' => 1,
            'progress' => 0,
        ]);

        $this->task = Task::create([
            'project_id' => $this->project->id,
            'milestone_id' => $this->milestone->id,
            'title' => 'Membuat Wireframe Dashboard',
            'description' => 'Wireframe menggunakan Figma',
            'assigned_to' => $this->anggota1->id,
            'status' => 'todo',
            'progress_percent' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function test_pm_can_update_milestone(): void
    {
        $response = $this->actingAs($this->pm)->put(route('milestones.update', $this->milestone), [
            'title' => 'Milestone 1: Desain Diperbarui',
            'description' => 'Deskripsi baru revisi',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->milestone->refresh();
        $this->assertEquals('Milestone 1: Desain Diperbarui', $this->milestone->title);
    }

    public function test_pm_can_delete_milestone_and_its_tasks(): void
    {
        $response = $this->actingAs($this->pm)->delete(route('milestones.destroy', $this->milestone));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('milestones', ['id' => $this->milestone->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $this->task->id]);
    }

    public function test_non_pm_member_cannot_update_or_delete_milestone(): void
    {
        $updateRes = $this->actingAs($this->anggota1)->put(route('milestones.update', $this->milestone), [
            'title' => 'Hacked Title',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);
        $updateRes->assertStatus(403);

        $deleteRes = $this->actingAs($this->anggota1)->delete(route('milestones.destroy', $this->milestone));
        $deleteRes->assertStatus(403);

        $this->assertDatabaseHas('milestones', ['id' => $this->milestone->id]);
    }

    public function test_assignee_can_update_task(): void
    {
        $response = $this->actingAs($this->anggota1)->put(route('tasks.update', $this->task), [
            'milestone_id' => $this->milestone->id,
            'title' => 'Wireframe Dashboard Final',
            'description' => 'Update deskripsi oleh penanggung jawab',
            'assigned_to' => $this->anggota1->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->task->refresh();
        $this->assertEquals('Wireframe Dashboard Final', $this->task->title);
    }

    public function test_pm_can_update_any_task_in_project(): void
    {
        $response = $this->actingAs($this->pm)->put(route('tasks.update', $this->task), [
            'milestone_id' => $this->milestone->id,
            'title' => 'Wireframe Diubah PM',
            'assigned_to' => $this->anggota2->id, // Alihkan ke anggota lain
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->task->refresh();
        $this->assertEquals('Wireframe Diubah PM', $this->task->title);
        $this->assertEquals($this->anggota2->id, $this->task->assigned_to);
    }

    public function test_assignee_can_delete_own_task(): void
    {
        $response = $this->actingAs($this->anggota1)->delete(route('tasks.destroy', $this->task));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('tasks', ['id' => $this->task->id]);
    }

    public function test_other_team_member_cannot_update_or_delete_task(): void
    {
        // Anggota 2 bukan penanggung jawab task ini
        $updateRes = $this->actingAs($this->anggota2)->put(route('tasks.update', $this->task), [
            'milestone_id' => $this->milestone->id,
            'title' => 'Diubah Orang Lain',
        ]);
        $updateRes->assertStatus(403);

        $deleteRes = $this->actingAs($this->anggota2)->delete(route('tasks.destroy', $this->task));
        $deleteRes->assertStatus(403);

        $this->assertDatabaseHas('tasks', ['id' => $this->task->id]);
    }

    public function test_po_cannot_update_or_delete_task_or_milestone(): void
    {
        // PO memiliki akses READ-ONLY
        $updateTask = $this->actingAs($this->po)->put(route('tasks.update', $this->task), [
            'milestone_id' => $this->milestone->id,
            'title' => 'PO Mencoba Ubah',
        ]);
        $updateTask->assertStatus(403);

        $deleteTask = $this->actingAs($this->po)->delete(route('tasks.destroy', $this->task));
        $deleteTask->assertStatus(403);

        $updateMilestone = $this->actingAs($this->po)->put(route('milestones.update', $this->milestone), [
            'title' => 'PO Ubah Milestone',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
        ]);
        $updateMilestone->assertStatus(403);

        $deleteMilestone = $this->actingAs($this->po)->delete(route('milestones.destroy', $this->milestone));
        $deleteMilestone->assertStatus(403);
    }

    public function test_baseline_snapshot_remains_intact_when_task_or_milestone_is_edited_or_deleted(): void
    {
        // 1. Simpan Baseline V1
        $saveBaselineRes = $this->actingAs($this->pm)->post(route('schedules.save_baseline', $this->project), [
            'label' => 'Baseline V1',
            'notes' => 'Acuan resmi awal proyek',
        ]);
        $saveBaselineRes->assertRedirect();

        $baseline = ScheduleVersion::where('project_id', $this->project->id)->where('is_baseline', true)->firstOrFail();
        $this->assertNotEmpty($baseline->snapshot);
        $this->assertEquals('Membuat Wireframe Dashboard', $baseline->snapshot[0]['tasks'][0]['title']);

        // 2. Tambah task kedua
        $task2 = Task::create([
            'project_id' => $this->project->id,
            'milestone_id' => $this->milestone->id,
            'title' => 'Task Tambahan Kedua',
            'assigned_to' => $this->anggota2->id,
            'status' => 'todo',
            'progress_percent' => 0,
        ]);

        // 3. Edit langsung pada task yang tercatat dalam baseline tetap DIIZINKAN selama masih dalam batas jadwal proyek
        $directEditRes = $this->actingAs($this->anggota1)->put(route('tasks.update', $this->task), [
            'milestone_id' => $this->milestone->id,
            'title' => 'Judul Berubah Pasca Baseline',
            'assigned_to' => $this->anggota1->id,
        ]);
        $directEditRes->assertSessionHas('success');
        $this->task->refresh();
        $this->assertEquals('Judul Berubah Pasca Baseline', $this->task->title);

        // Namun jika mencoba memperpanjang tanggal task MELEWATI batas milestone / target proyek, langsung DITOLAK
        $overDeadlineRes = $this->actingAs($this->pm)->put(route('tasks.update', $this->task), [
            'milestone_id' => $this->milestone->id,
            'title' => 'Judul Berubah Pasca Baseline',
            'assigned_to' => $this->anggota1->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(45)->toDateString(),
        ]);
        $overDeadlineRes->assertSessionHasErrors('end_date');

        // 4. Hapus task kedua (bisa dihapus langsung)
        $this->actingAs($this->anggota2)->delete(route('tasks.destroy', $task2));
        $this->assertDatabaseMissing('tasks', ['id' => $task2->id]);

        // 5. Pastikan snapshot baseline tetap TIDAK BERUBAH (immutable)
        $baseline->refresh();
        $this->assertEquals('Membuat Wireframe Dashboard', $baseline->snapshot[0]['tasks'][0]['title']);
        $this->assertCount(1, $baseline->snapshot[0]['tasks']);

        // 6. Pastikan halaman jadwal tetap dapat dirender normal via Inertia dengan data baseline
        $viewRes = $this->actingAs($this->pm)->get(route('schedules.index', $this->project));
        $viewRes->assertOk();
        $viewRes->assertInertia(fn (Assert $page) => $page
            ->component('Schedules/Index')
            ->where('baseline.label', 'Baseline V1')
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Judul Berubah Pasca Baseline')
            ->where('scheduleVersions.0.status_badge.text', fn ($text) => str_contains($text, 'Baseline Aktif'))
        );
    }

    public function test_baseline_does_not_lock_direct_deletion_within_project(): void
    {
        // 1. Simpan Baseline V1
        $this->actingAs($this->pm)->post(route('schedules.save_baseline', $this->project), [
            'label' => 'Baseline V1',
        ]);

        // 2. Edit milestone langsung dalam batas waktu proyek -> Sukses tanpa CR
        $editMsRes = $this->actingAs($this->pm)->put(route('milestones.update', $this->milestone), [
            'title' => 'Milestone Diubah Langsung',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ]);
        $editMsRes->assertSessionHas('success');

        // 3. Hapus task langsung oleh PM -> Sukses (tidak dikunci baseline)
        $delTaskRes = $this->actingAs($this->pm)->delete(route('tasks.destroy', $this->task));
        $delTaskRes->assertSessionHas('success');
        $this->assertDatabaseMissing('tasks', ['id' => $this->task->id]);

        // 4. Hapus milestone langsung oleh PM -> Sukses (tidak dikunci baseline)
        $delMilestoneRes = $this->actingAs($this->pm)->delete(route('milestones.destroy', $this->milestone));
        $delMilestoneRes->assertSessionHas('success');
        $this->assertDatabaseMissing('milestones', ['id' => $this->milestone->id]);
    }

    public function test_cr_submission_and_po_approval_updates_baseline_tied_task(): void
    {
        // 1. Simpan Baseline V1
        $this->actingAs($this->pm)->post(route('schedules.save_baseline', $this->project), [
            'label' => 'Baseline V1',
        ]);

        // 2. Anggota tim ajukan Change Request untuk mengedit task (wajib lampiran dokumen)
        $crRes = $this->actingAs($this->anggota1)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Perlu penyesuaian judul dan tenggat karena kendala teknis',
            'attachment' => UploadedFile::fake()->create('Justifikasi_Teknis.pdf', 150, 'application/pdf'),
            'target_type' => 'task',
            'target_id' => $this->task->id,
            'target_action' => 'edit',
            'target_title' => 'Judul Task Revisi Disetujui PO',
            'target_description' => 'Deskripsi hasil revisi',
            'target_start_date' => now()->toDateString(),
            'target_end_date' => now()->addDays(10)->toDateString(),
            'target_assigned_to' => $this->anggota1->id,
            'target_milestone_id' => $this->milestone->id,
        ]);
        $crRes->assertRedirect();
        $crRes->assertSessionHas('success');

        // Pastikan task BELUM berubah sebelum di-review
        $this->task->refresh();
        $this->assertEquals('Membuat Wireframe Dashboard', $this->task->title);

        // Pastikan snapshot pra-CR otomatis tercipta sebelum disetujui (v2, non-baseline), sedangkan Baseline V1 tetap aktif
        $preCrVersion = ScheduleVersion::where('project_id', $this->project->id)->where('version', 2)->firstOrFail();
        $this->assertFalse((bool) $preCrVersion->is_baseline);
        $this->assertStringContainsString('Snapshot Pra-CR', $preCrVersion->label);
        $this->assertEquals('Membuat Wireframe Dashboard', $preCrVersion->snapshot[0]['tasks'][0]['title']);

        $cr = \App\Models\ChangeRequest::where('project_id', $this->project->id)
            ->where('status', 'pending')
            ->firstOrFail();

        // 3. PO menyetujui CR
        $reviewRes = $this->actingAs($this->po)->post(route('change_requests.review', $cr), [
            'status' => 'approved',
            'review_notes' => 'Disetujui untuk penyesuaian jadwal',
        ]);
        $reviewRes->assertRedirect();
        $reviewRes->assertSessionHas('success');

        // 4. Pastikan task terupdate dengan usulan baru
        $this->task->refresh();
        $this->assertEquals('Judul Task Revisi Disetujui PO', $this->task->title);
        $this->assertEquals('Deskripsi hasil revisi', $this->task->description);

        // 5. Pastikan Baseline baru (v3) tercipta & menggantikan Baseline V1 sebagai baseline aktif
        $newBaseline = ScheduleVersion::where('project_id', $this->project->id)
            ->where('is_baseline', true)
            ->firstOrFail();
        $this->assertStringContainsString('Revisi Jadwal', $newBaseline->label);
        $this->assertEquals(3, $newBaseline->version);
        $this->assertEquals('Judul Task Revisi Disetujui PO', $newBaseline->snapshot[0]['tasks'][0]['title']);

        // 6. Pastikan baseline awal tetap tersimpan di riwayat (is_baseline = false) dengan snapshot aslinya
        $oldBaseline = ScheduleVersion::where('project_id', $this->project->id)->where('version', 1)->firstOrFail();
        $this->assertFalse((bool) $oldBaseline->is_baseline);
        $this->assertEquals('Membuat Wireframe Dashboard', $oldBaseline->snapshot[0]['tasks'][0]['title']);

        // 7. Pastikan fitur Riwayat Baseline mengirimkan versi lama, pra-CR, dan baseline aktif baru ke Inertia
        $schedPage = $this->actingAs($this->pm)->get(route('schedules.index', $this->project));
        $schedPage->assertOk();
        $schedPage->assertInertia(function (Assert $page) {
            $page->component('Schedules/Index')
                ->has('scheduleVersions', 3);

            $versions = collect($page->toArray()['props']['scheduleVersions']);
            $badges = $versions->pluck('status_badge.text')->implode(' | ');
            $this->assertStringContainsString('Baseline Aktif', $badges);
            $this->assertStringContainsString('Baseline Terdahulu', $badges);
            $this->assertStringContainsString('Snapshot Sebelum CR', $badges);
        });
    }

    public function test_cr_submission_and_po_rejection_leaves_task_untouched(): void
    {
        // 1. Simpan Baseline V1
        $this->actingAs($this->pm)->post(route('schedules.save_baseline', $this->project), [
            'label' => 'Baseline V1',
        ]);

        // 2. Anggota tim ajukan CR
        $this->actingAs($this->anggota1)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Ingin menunda tenggat',
            'attachment' => UploadedFile::fake()->create('Lampiran_CR.pdf', 100, 'application/pdf'),
            'target_type' => 'task',
            'target_id' => $this->task->id,
            'target_action' => 'edit',
            'target_title' => 'Judul Task Ditolak',
        ]);

        $cr = \App\Models\ChangeRequest::where('project_id', $this->project->id)
            ->where('status', 'pending')
            ->firstOrFail();

        // 3. PO menolak CR
        $this->actingAs($this->po)->post(route('change_requests.review', $cr), [
            'status' => 'rejected',
            'review_notes' => 'Tidak dapat disetujui, timeline sudah mepet',
        ]);

        // Pastikan task TIDAK berubah
        $this->task->refresh();
        $this->assertEquals('Membuat Wireframe Dashboard', $this->task->title);

        // Snapshot Pra-CR (v2) tersimpan di riwayat, namun Baseline V1 (v1) tetap aktif & tidak terganti
        $this->assertEquals(2, ScheduleVersion::where('project_id', $this->project->id)->count());
        $activeBaseline = ScheduleVersion::where('project_id', $this->project->id)->where('is_baseline', true)->firstOrFail();
        $this->assertEquals(1, $activeBaseline->version);
    }

    public function test_cr_submission_and_po_approval_deletes_baseline_tied_task(): void
    {
        // 1. Simpan Baseline V1
        $this->actingAs($this->pm)->post(route('schedules.save_baseline', $this->project), [
            'label' => 'Baseline V1',
        ]);

        // 2. Ajukan CR penghapusan task
        $this->actingAs($this->pm)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Task ini sudah tidak relevan dengan kebutuhan klien',
            'attachment' => UploadedFile::fake()->create('Lampiran_Hapus.pdf', 100, 'application/pdf'),
            'target_type' => 'task',
            'target_id' => $this->task->id,
            'target_action' => 'delete',
        ]);

        $cr = \App\Models\ChangeRequest::where('project_id', $this->project->id)
            ->where('status', 'pending')
            ->firstOrFail();

        // 3. PO menyetujui penghapusan
        $this->actingAs($this->po)->post(route('change_requests.review', $cr), [
            'status' => 'approved',
            'review_notes' => 'Disetujui penghapusan',
        ]);

        // 4. Pastikan task terhapus dari database
        $this->assertDatabaseMissing('tasks', ['id' => $this->task->id]);

        // 5. Versi baseline baru (v3) tercipta setelah penghapusan disetujui (v2 adalah snapshot pra-CR)
        $newVersion = ScheduleVersion::where('project_id', $this->project->id)->where('version', 3)->firstOrFail();
        $this->assertTrue((bool) $newVersion->is_baseline);
        $this->assertStringContainsString('Hapus Task', $newVersion->label);
    }

    public function test_auto_baseline_on_award_and_duration_change_request_flow(): void
    {
        // 1. Tanpa melampirkan dokumen pendukung -> Ditolak validasi attachment
        $missingDocCrRes = $this->actingAs($this->pm)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Perpanjangan durasi tanpa dokumen pendukung',
            'proposed_duration' => 75,
        ]);
        $missingDocCrRes->assertSessionHasErrors('attachment');

        // Tanpa perlu mengunci baseline terlebih dahulu, PM tetap dapat mengajukan CR perpanjangan durasi dengan dokumen pendukung
        $unblockedCrRes = $this->actingAs($this->pm)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Perpanjangan durasi tanpa perlu lock baseline manual',
            'attachment' => UploadedFile::fake()->create('Justifikasi_Durasi.pdf', 100, 'application/pdf'),
            'proposed_duration' => 75,
        ]);
        $unblockedCrRes->assertSessionHas('success');
        $this->assertDatabaseHas('change_requests', [
            'project_id' => $this->project->id,
            'type' => 'schedule',
        ]);

        // 2. Uji alur pengajuan proposal dengan milestone ke PO -> saat di-award, Baseline V1 otomatis terkunci
        $calonPm = User::factory()->create(['role' => 'user']);
        $awardProject = Project::create([
            'title' => 'Proyek Auto Baseline & CR Durasi',
            'description' => 'Testing auto baseline V1 saat PO approve proposal',
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => now()->addDays(20)->toDateString(),
            'status' => 'open_bidding',
            'po_id' => $this->po->id,
        ]);

        $proposal = \App\Models\Proposal::create([
            'project_id' => $awardProject->id,
            'pm_id' => $calonPm->id,
            'offered_budget' => 10000000,
            'offered_duration' => 10,
            'team_size' => 2,
            'status' => 'submitted',
            'milestones_data' => [
                [
                    'title' => 'Milestone Awal Proposal',
                    'description' => 'Tahap 1',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(10)->toDateString(),
                ],
            ],
        ]);

        $awardRes = $this->actingAs($this->po)->post(route('projects.award', $awardProject), [
            'proposal_id' => $proposal->id,
        ]);
        $awardRes->assertRedirect();

        $awardProject->refresh();
        $this->assertTrue($awardProject->hasBaseline());
        $baselineV1 = ScheduleVersion::where('project_id', $awardProject->id)
            ->where('is_baseline', true)
            ->firstOrFail();
        $this->assertEquals(1, $baselineV1->version);
        $this->assertEquals(now()->addDays(10)->toDateString(), $baselineV1->snapshot[0]['end_date']);

        // 3. Setelah Baseline V1 terkunci, PM dapat mengajukan CR untuk merubah durasi pengerjaan
        $durationCrRes = $this->actingAs($calonPm)->post(route('change_requests.store', $awardProject), [
            'type' => 'schedule',
            'reason' => 'Penambahan ruang lingkup membutuhkan perpanjangan durasi 15 hari',
            'attachment' => UploadedFile::fake()->create('Adendum_Jadwal.pdf', 120, 'application/pdf'),
            'proposed_duration' => 25,
            'schedule_description' => 'Perpanjang durasi dari 10 hari menjadi 25 hari.',
        ]);
        $durationCrRes->assertRedirect();
        $durationCrRes->assertSessionHas('success');

        $cr = \App\Models\ChangeRequest::where('project_id', $awardProject->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $this->assertEquals(10, $cr->old_value['estimated_duration']);
        $this->assertEquals(25, $cr->new_value['estimated_duration']);
        $this->assertEquals(now()->addDays(35)->toDateString(), $cr->new_value['target_end_date']);

        // 4. PO menyetujui CR durasi -> durasi & target_end_date proyek terupdate, snapshot Pra-CR v2 tersimpan, dan v3 menjadi baseline aktif baru menggantikan V1
        $approveRes = $this->actingAs($this->po)->post(route('change_requests.review', $cr), [
            'status' => 'approved',
            'review_notes' => 'Perpanjangan durasi disetujui.',
        ]);
        $approveRes->assertRedirect();
        $approveRes->assertSessionHas('success');

        $awardProject->refresh();
        $this->assertEquals(25, $awardProject->estimated_duration);
        $this->assertEquals(now()->addDays(35)->toDateString(), $awardProject->target_end_date->toDateString());

        $v2PreCr = ScheduleVersion::where('project_id', $awardProject->id)->where('version', 2)->firstOrFail();
        $this->assertFalse((bool) $v2PreCr->is_baseline);
        $this->assertStringContainsString('Snapshot Pra-CR', $v2PreCr->label);

        $v3Baseline = ScheduleVersion::where('project_id', $awardProject->id)->where('version', 3)->firstOrFail();
        $this->assertTrue((bool) $v3Baseline->is_baseline);
        $this->assertStringContainsString('Durasi: 25 Hari', $v3Baseline->label);

        $baselineV1->refresh();
        $this->assertFalse((bool) $baselineV1->is_baseline);

        // 5. CR jadwal cukup dengan milestone_changes (tanpa mengirim proposed_duration/proposed_target_end_date) -> otomatis terhitung dari milestone akhir
        $msAwarded = $awardProject->milestones()->firstOrFail();
        $autoCrRes = $this->actingAs($calonPm)->post(route('change_requests.store', $awardProject), [
            'type' => 'schedule',
            'reason' => 'Perpanjang milestone paling akhir 5 hari lagi',
            'attachment' => UploadedFile::fake()->create('Adendum_Milestone.pdf', 120, 'application/pdf'),
            'milestone_changes' => [
                $msAwarded->id => [
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(40)->toDateString(),
                ],
            ],
        ]);
        $autoCrRes->assertRedirect();
        $autoCrRes->assertSessionHas('success');

        $autoCr = \App\Models\ChangeRequest::where('project_id', $awardProject->id)
            ->where('status', 'pending')
            ->latest('id')
            ->firstOrFail();
        $this->assertEquals(40, $autoCr->new_value['estimated_duration']);
        $this->assertEquals(now()->addDays(40)->toDateString(), $autoCr->new_value['target_end_date']);
    }

    public function test_duplicate_pending_cr_for_same_target_is_blocked(): void
    {
        $this->actingAs($this->pm)->post(route('schedules.save_baseline', $this->project), [
            'label' => 'Baseline V1',
        ]);

        $firstRes = $this->actingAs($this->pm)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Perubahan pertama',
            'attachment' => UploadedFile::fake()->create('Lampiran_1.pdf', 100, 'application/pdf'),
            'target_type' => 'milestone',
            'target_id' => $this->milestone->id,
            'target_action' => 'edit',
            'target_title' => 'Milestone Revisi 1',
            'target_start_date' => now()->toDateString(),
            'target_end_date' => now()->addDays(20)->toDateString(),
        ]);
        $firstRes->assertSessionHas('success');

        $dupRes = $this->actingAs($this->pm)->post(route('change_requests.store', $this->project), [
            'type' => 'schedule',
            'reason' => 'Perubahan kedua saat masih pending',
            'attachment' => UploadedFile::fake()->create('Lampiran_2.pdf', 100, 'application/pdf'),
            'target_type' => 'milestone',
            'target_id' => $this->milestone->id,
            'target_action' => 'edit',
            'target_title' => 'Milestone Revisi 2',
            'target_start_date' => now()->toDateString(),
            'target_end_date' => now()->addDays(25)->toDateString(),
        ]);
        $dupRes->assertSessionHas('error');

        $this->assertEquals(1, \App\Models\ChangeRequest::where('project_id', $this->project->id)->count());
    }

    public function test_unified_milestone_and_duration_change_request_single_approval(): void
    {
        // Siapkan proyek dengan 2 milestone & target selesai +20 hari, durasi 20 hari, Baseline V1 terkunci
        $project = Project::create([
            'title' => 'Proyek Unified CR Jadwal',
            'description' => 'Menguji CR gabungan milestone dan durasi',
            'status' => 'on_going',
            'po_id' => $this->po->id,
            'pm_id' => $this->pm->id,
            'estimated_duration' => 20,
            'target_end_date' => now()->addDays(20)->toDateString(),
        ]);

        $ms1 = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone 1',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'order' => 1,
        ]);
        $ms2 = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone 2',
            'start_date' => now()->addDays(11)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'order' => 2,
        ]);

        $project->createScheduleSnapshot('Baseline V1', 'Lock awal', $this->pm->id, true);

        // 1. PM mengajukan 1 CR gabungan: geser Milestone 1 & perpanjang Milestone 2 hingga +35 hari
        // Tanpa mengisi proposed_duration secara manual -> backend otomatis menghitung 35 hari & target +35 hari!
        $crRes = $this->actingAs($this->pm)->post(route('change_requests.store', $project), [
            'type' => 'schedule',
            'reason' => 'Penyesuaian jadwal integrasi API dan UAT — Geser M1 +5 hari dan M2 berakhir hari ke-35.',
            'attachment' => UploadedFile::fake()->create('Surat_Perubahan_Jadwal.pdf', 150, 'application/pdf'),
            'milestone_changes' => [
                $ms1->id => [
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(15)->toDateString(),
                ],
                $ms2->id => [
                    'start_date' => now()->addDays(16)->toDateString(),
                    'end_date' => now()->addDays(35)->toDateString(),
                ],
            ],
        ]);
        $crRes->assertRedirect();
        $crRes->assertSessionHas('success');

        $cr = \App\Models\ChangeRequest::where('project_id', $project->id)->firstOrFail();
        $this->assertNotNull($cr->attachment_path);
        $this->assertCount(2, $cr->new_value['milestone_changes']);
        $this->assertEquals(35, $cr->new_value['estimated_duration']);
        $this->assertEquals(now()->addDays(35)->toDateString(), $cr->new_value['target_end_date']);

        // 2. Pengajuan ulang target milestone yang sama saat CR gabungan masih pending harus ditolak
        $conflictRes = $this->actingAs($this->pm)->post(route('change_requests.store', $project), [
            'type' => 'schedule',
            'reason' => 'Coba ubah M2 lagi',
            'attachment' => UploadedFile::fake()->create('Konflik.pdf', 100, 'application/pdf'),
            'target_type' => 'milestone',
            'target_id' => $ms2->id,
            'target_action' => 'edit',
            'target_title' => 'Milestone 2 Konflik',
            'target_start_date' => now()->addDays(12)->toDateString(),
            'target_end_date' => now()->addDays(22)->toDateString(),
        ]);
        $conflictRes->assertSessionHas('error');

        // 3. PO cukup 1x approve -> kedua milestone, durasi total proyek, target selesai, dan snapshot v2 langsung terupdate
        $approveRes = $this->actingAs($this->po)->post(route('change_requests.review', $cr), [
            'status' => 'approved',
            'review_notes' => 'Disetujui dalam satu persetujuan.',
        ]);
        $approveRes->assertRedirect();
        $approveRes->assertSessionHas('success');

        $ms1->refresh();
        $ms2->refresh();
        $project->refresh();

        $this->assertEquals(now()->addDays(15)->toDateString(), $ms1->end_date->toDateString());
        $this->assertEquals(now()->addDays(16)->toDateString(), $ms2->start_date->toDateString());
        $this->assertEquals(now()->addDays(35)->toDateString(), $ms2->end_date->toDateString());
        $this->assertEquals(35, $project->estimated_duration);
        $this->assertEquals(now()->addDays(35)->toDateString(), $project->target_end_date->toDateString());

        $v2PreCr = ScheduleVersion::where('project_id', $project->id)->where('version', 2)->firstOrFail();
        $this->assertFalse((bool) $v2PreCr->is_baseline);
        $this->assertStringContainsString('Snapshot Pra-CR', $v2PreCr->label);

        $v3Baseline = ScheduleVersion::where('project_id', $project->id)->where('version', 3)->firstOrFail();
        $this->assertTrue((bool) $v3Baseline->is_baseline);
        $this->assertStringContainsString('2 Milestone', $v3Baseline->label);
        $this->assertStringContainsString('Durasi: 35 Hari', $v3Baseline->label);

        $showPage = $this->actingAs($this->po)->get(route('projects.show', $project));
        $showPage->assertOk();
        $showPage->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->has('scheduleVersions', 3)
            ->where('scheduleVersions.0.is_baseline', true)
        );
    }

    public function test_task_records_and_exposes_completed_at_timestamp(): void
    {
        $this->assertNull($this->task->completed_at);

        // Selesaikan task via updateProgress 100% + lampiran bukti
        $this->actingAs($this->anggota1)->post(route('tasks.update_progress', $this->task), [
            'progress_percent' => 100,
            'progress_notes' => 'Selesai dikerjakan sesuai spesifikasi.',
            'attachment' => UploadedFile::fake()->create('bukti.png', 200, 'image/png'),
        ])->assertRedirect();

        $this->task->refresh();
        $this->assertEquals('done', $this->task->status);
        $this->assertNotNull($this->task->completed_at);

        $expectedLabel = $this->task->completed_at->translatedFormat('d M Y H:i');

        $schedulePage = $this->actingAs($this->pm)->get(route('schedules.index', $this->project));
        $schedulePage->assertOk();
        $schedulePage->assertInertia(fn (Assert $page) => $page
            ->component('Schedules/Index')
            ->where('tasks.0.completed_at_label', $expectedLabel)
        );

        // Kembalikan ke in_progress -> completed_at harus di-reset
        $this->actingAs($this->anggota1)->post(route('tasks.update_status', $this->task), [
            'status' => 'in_progress',
        ])->assertRedirect();

        $this->task->refresh();
        $this->assertEquals('in_progress', $this->task->status);
        $this->assertNull($this->task->completed_at);

        // Tandai selesai kembali via updateStatus -> completed_at terisi kembali
        $this->actingAs($this->anggota1)->post(route('tasks.update_status', $this->task), [
            'status' => 'done',
        ])->assertRedirect();

        $this->task->refresh();
        $this->assertEquals('done', $this->task->status);
        $this->assertNotNull($this->task->completed_at);
    }
}

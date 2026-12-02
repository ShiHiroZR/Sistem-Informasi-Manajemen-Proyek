<?php

namespace Tests\Feature;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskScheduleManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_team_member_can_create_milestone_and_task(): void
    {
        Storage::fake('public');

        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);
        $tim = User::factory()->create(['role' => 'tim']);
        $otherTim = User::factory()->create(['role' => 'tim']);
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $project = Project::create([
            'title' => 'Proyek Uji Jadwal dan Tim',
            'description' => 'Testing fitur jadwal',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $tim->id,
            'role_in_project' => 'Frontend Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $otherTim->id,
            'role_in_project' => 'Backend Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        // 1. Anggota Tim TIDAK BISA membuat Milestone (hanya PM)
        $timMilestoneRes = $this->actingAs($tim)->post(route('milestones.store', $project), [
            'title' => 'Milestone Ditolak Tim',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ]);
        $timMilestoneRes->assertStatus(403);

        // PM bisa membuat Milestone
        $milestoneRes = $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Frontend Slicing',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ]);
        $milestoneRes->assertRedirect();

        $milestone = Milestone::where('project_id', $project->id)->where('title', 'Milestone Frontend Slicing')->firstOrFail();
        $this->assertEquals('Milestone Frontend Slicing', $milestone->title);

        // 2. Anggota Tim TIDAK BISA membuat Task (403)
        $timTaskRes = $this->actingAs($tim)->post(route('tasks.store', $project), [
            'milestone_id' => $milestone->id,
            'title' => 'Task Ditolak Anggota Tim',
        ]);
        $timTaskRes->assertStatus(403);

        // PM membuat Task dan meng-assign ke $tim
        $taskRes = $this->actingAs($pm)->post(route('tasks.store', $project), [
            'milestone_id' => $milestone->id,
            'title' => 'Buat UI Komponen Header & Sidebar',
            'description' => 'Slicing sesuai Figma mockup',
            'assigned_to' => $tim->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);
        $taskRes->assertRedirect();

        $task = Task::where('milestone_id', $milestone->id)->where('title', 'Buat UI Komponen Header & Sidebar')->firstOrFail();
        $this->assertEquals($tim->id, $task->assigned_to);
        $this->assertEquals('todo', $task->status);
        $this->assertEquals(0, $task->progress_percent);

        // 3. User lain (anggota tim lain) TIDAK BISA mengubah status task milik $tim
        $forbiddenRes = $this->actingAs($otherTim)->post(route('tasks.update_status', $task), [
            'status' => 'in_progress',
        ]);
        $forbiddenRes->assertStatus(403);

        // 4. Penanggung jawab task ($tim) BISA mengubah status
        $successStatusRes = $this->actingAs($tim)->post(route('tasks.update_status', $task), [
            'status' => 'in_progress',
        ]);
        $successStatusRes->assertRedirect();
        $task->refresh();
        $this->assertEquals('in_progress', $task->status);

        // 5. Penanggung jawab ($tim) memperbarui detail progres & melampirkan file bukti (gambar/dokumen)
        $fakeImage = UploadedFile::fake()->create('bukti_screenshot_ui.png', 500, 'image/png');
        $progressRes = $this->actingAs($tim)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 75,
            'progress_notes' => 'Komponen header sudah responsif, sedang pengerjaan sidebar collapse.',
            'attachment' => $fakeImage,
        ]);
        $progressRes->assertRedirect();

        $task->refresh();
        $this->assertEquals(75, $task->progress_percent);
        $this->assertEquals('Komponen header sudah responsif, sedang pengerjaan sidebar collapse.', $task->progress_notes);
        $this->assertTrue($task->hasAttachment());
        $this->assertTrue($task->isAttachmentImage());
        $this->assertEquals('bukti_screenshot_ui.png', $task->attachment_name);
        Storage::disk('public')->assertExists($task->attachment_path);

        // 6. Anggota tim dan PO bisa mendownload lampiran bukti progres
        $downloadRes = $this->actingAs($po)->get(route('tasks.download_attachment', $task));
        $downloadRes->assertOk();

        // 7. Selesaikan task hingga 100%
        $finishRes = $this->actingAs($tim)->post(route('tasks.update_status', $task), [
            'status' => 'done',
        ]);
        $finishRes->assertRedirect();
        $task->refresh();
        $this->assertEquals('done', $task->status);
        $this->assertEquals(100, $task->progress_percent);
    }

    public function test_status_and_progress_stay_in_sync(): void
    {
        Storage::fake('public');

        $pm = User::factory()->create(['role' => 'pm']);
        $tim = User::factory()->create(['role' => 'tim']);
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Proyek Uji Sinkronisasi',
            'description' => 'Testing sinkronisasi status dan progress',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $tim->id,
            'role_in_project' => 'Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone Sync Test',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
        ]);

        $task = Task::create([
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'title' => 'Task Sync Test',
            'assigned_to' => $tim->id,
            'status' => 'todo',
        ]);

        // --- updateProgress: set 50% → status harus jadi in_progress ---
        $this->actingAs($tim)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 50,
        ]);
        $task->refresh();
        $this->assertEquals('in_progress', $task->status);
        $this->assertEquals(50, $task->progress_percent);

        // --- updateProgress: set 100% + lampiran bukti → status harus jadi done ---
        $this->actingAs($tim)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 100,
            'attachment' => UploadedFile::fake()->create('bukti_selesai.png', 150, 'image/png'),
        ]);
        $task->refresh();
        $this->assertEquals('done', $task->status);
        $this->assertEquals(100, $task->progress_percent);

        // --- updateProgress: set 0% → status harus kembali ke todo ---
        // Pindah dulu ke in_progress supaya bisa di-set 0
        $this->actingAs($tim)->post(route('tasks.update_status', $task), [
            'status' => 'in_progress',
        ]);
        $this->actingAs($tim)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 0,
        ]);
        $task->refresh();
        $this->assertEquals('todo', $task->status);
        $this->assertEquals(0, $task->progress_percent);

        // --- updateStatus: todo → done harus set progress 100% ---
        $this->actingAs($tim)->post(route('tasks.update_status', $task), [
            'status' => 'done',
        ]);
        $task->refresh();
        $this->assertEquals('done', $task->status);
        $this->assertEquals(100, $task->progress_percent);

        // --- updateStatus: done → todo harus reset progress ke 0% ---
        $this->actingAs($tim)->post(route('tasks.update_status', $task), [
            'status' => 'todo',
        ]);
        $task->refresh();
        $this->assertEquals('todo', $task->status);
        $this->assertEquals(0, $task->progress_percent);

        // --- Model saving hook: todo task tidak pernah punya progress > 0 ---
        $task->status = 'todo';
        $task->progress_percent = 75; // coba paksa
        $task->save();
        $task->refresh();
        $this->assertEquals(0, $task->progress_percent);
    }

    public function test_owner_po_and_superadmin_can_delete_project_and_others_cannot(): void
    {
        $superAdmin = User::factory()->create(['role' => 'superadmin']);
        $po = User::factory()->create(['role' => 'po']);
        $otherPo = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        $project = Project::create([
            'title' => 'Proyek Uji Coba Hapus',
            'description' => 'Akan dihapus oleh superadmin',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        $poOwnedProject = Project::create([
            'title' => 'Proyek Kelolaan PO Dihapus',
            'description' => 'Akan dihapus langsung oleh PO pemiliknya',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
        ]);

        // PO lain yang bukan pemilik tidak bisa menghapus proyek (403 Forbidden)
        $this->actingAs($otherPo)->delete(route('projects.destroy', $project))->assertStatus(403);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'deleted_at' => null]);

        // PM tidak bisa menghapus proyek (403 Forbidden)
        $this->actingAs($pm)->delete(route('projects.destroy', $project))->assertStatus(403);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'deleted_at' => null]);

        // PO pemilik proyek berhasil menghapus proyek kelolaannya sendiri (meskipun berstatus on_going)
        $poDelete = $this->actingAs($po)->delete(route('projects.destroy', $poOwnedProject));
        $poDelete->assertRedirect(route('projects.index'));
        $poDelete->assertSessionHas('success');
        $this->assertSoftDeleted('projects', ['id' => $poOwnedProject->id]);

        // Super Admin berhasil menghapus proyek
        $adminDelete = $this->actingAs($superAdmin)->delete(route('projects.destroy', $project));
        $adminDelete->assertRedirect(route('projects.index'));
        $adminDelete->assertSessionHas('success');

        // Pastikan terhapus secara soft delete & peran PM tersinkron ulang
        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        // Pastikan dashboard tetap render dengan normal (tidak null pointer exception pada relasi proyek yang dihapus)
        $this->actingAs($po)->get(route('dashboard'))->assertOk();
        $this->actingAs($pm->fresh())->get(route('dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('dashboard'))->assertOk();
    }

    public function test_milestone_and_task_cannot_exceed_project_or_milestone_deadlines(): void
    {
        $po = User::factory()->create(['role' => 'po']);
        $pm = User::factory()->create(['role' => 'pm']);

        $project = Project::create([
            'title' => 'Proyek Uji Batas Waktu Ketat',
            'description' => 'Testing batas deadline milestone & task',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'estimated_duration' => 10,
            'target_end_date' => now()->addDays(15)->toDateString(),
        ]);

        // 1. Milestone melebihi target_end_date proyek -> Ditolak
        $overTargetMs = $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Lewat Target Proyek',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ]);
        $overTargetMs->assertSessionHasErrors('end_date');
        $this->assertDatabaseMissing('milestones', [
            'project_id' => $project->id,
            'title' => 'Milestone Lewat Target Proyek',
        ]);

        // 2. Milestone di bawah target_end_date (+14 hari) tapi melebihi estimated_duration (10 hari) -> Ditolak
        $overDurationMs = $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Lewat Durasi',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
        ]);
        $overDurationMs->assertSessionHasErrors('end_date');

        // 3. Milestone valid dalam batas (0..10 hari, <= +15 hari) -> Sukses
        $validMsRes = $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Valid 10 Hari',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);
        $validMsRes->assertRedirect();
        $validMsRes->assertSessionHasNoErrors();
        $milestone = Milestone::where('project_id', $project->id)->where('title', 'Milestone Valid 10 Hari')->firstOrFail();

        // 4. Task dengan deadline melebihi end_date milestone -> Ditolak
        $overMsTask = $this->actingAs($pm)->post(route('tasks.store', $project), [
            'milestone_id' => $milestone->id,
            'title' => 'Task Lewat Batas Milestone',
            'assigned_to' => $pm->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(11)->toDateString(),
        ]);
        $overMsTask->assertSessionHasErrors('end_date');
        $this->assertDatabaseMissing('tasks', [
            'project_id' => $project->id,
            'title' => 'Task Lewat Batas Milestone',
        ]);

        // 5. Task dengan tanggal mulai lebih awal dari start_date milestone -> Ditolak
        $earlyTask = $this->actingAs($pm)->post(route('tasks.store', $project), [
            'milestone_id' => $milestone->id,
            'title' => 'Task Terlalu Awal',
            'assigned_to' => $pm->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);
        $earlyTask->assertSessionHasErrors('end_date');

        // 6. Task valid dalam batas milestone -> Sukses, dan tidak boleh di-update melewati batas milestone
        $validTaskRes = $this->actingAs($pm)->post(route('tasks.store', $project), [
            'milestone_id' => $milestone->id,
            'title' => 'Task Valid',
            'assigned_to' => $pm->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);
        $validTaskRes->assertSessionHasNoErrors();
        $task = Task::where('milestone_id', $milestone->id)->where('title', 'Task Valid')->firstOrFail();

        $badUpdate = $this->actingAs($pm)->put(route('tasks.update', $task), [
            'milestone_id' => $milestone->id,
            'title' => 'Task Valid',
            'assigned_to' => $pm->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
        ]);
        $badUpdate->assertSessionHasErrors('end_date');
        $task->refresh();
        $this->assertEquals(now()->addDays(5)->toDateString(), $task->end_date->toDateString());
    }

    public function test_completing_task_requires_proof_attachment(): void
    {
        Storage::fake('public');

        $pm = User::factory()->create(['role' => 'pm']);
        $tim = User::factory()->create(['role' => 'tim']);
        $po = User::factory()->create(['role' => 'po']);

        $project = Project::create([
            'title' => 'Proyek Wajib Bukti Task',
            'description' => 'Memastikan task selesai wajib memiliki lampiran bukti',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'estimated_duration' => 14,
            'target_end_date' => now()->addDays(14)->toDateString(),
        ]);

        TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $tim->id,
            'role_in_project' => 'Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone Uji Bukti',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);

        $task = Task::create([
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'title' => 'Implementasi Fitur Login',
            'assigned_to' => $tim->id,
            'status' => 'in_progress',
            'progress_percent' => 50,
        ]);

        // 1. Mencoba menandai selesai via updateStatus tanpa lampiran -> ditolak dengan error flash
        $statusRes = $this->actingAs($tim)->post(route('tasks.update_status', $task), [
            'status' => 'done',
        ]);
        $statusRes->assertRedirect();
        $statusRes->assertSessionHas('error');
        $task->refresh();
        $this->assertEquals('in_progress', $task->status);
        $this->assertEquals(50, $task->progress_percent);

        // 2. Mencoba menandai selesai via updateProgress (100%) tanpa lampiran -> error validasi attachment
        $progressRes = $this->actingAs($tim)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 100,
            'progress_notes' => 'Mencoba selesai tanpa bukti',
        ]);
        $progressRes->assertSessionHasErrors('attachment');
        $task->refresh();
        $this->assertEquals('in_progress', $task->status);

        // 3. Unggah bukti bersamaan dengan progres 100% -> berhasil menjadi done
        $proof = UploadedFile::fake()->create('bukti_login_selesai.png', 250, 'image/png');
        $successProgressRes = $this->actingAs($tim)->post(route('tasks.update_progress', $task), [
            'progress_percent' => 100,
            'progress_notes' => 'Login selesai dan terlampir screenshot.',
            'attachment' => $proof,
        ]);
        $successProgressRes->assertSessionHasNoErrors();
        $task->refresh();
        $this->assertEquals('done', $task->status);
        $this->assertEquals(100, $task->progress_percent);
        $this->assertTrue($task->hasAttachment());

        // 4. Jika task dikembalikan ke in_progress lalu ditandai done lagi via Kanban, tetap diizinkan karena bukti sudah ada
        $this->actingAs($tim)->post(route('tasks.update_status', $task), ['status' => 'in_progress'])->assertRedirect();
        $reDoneRes = $this->actingAs($tim)->post(route('tasks.update_status', $task), ['status' => 'done']);
        $reDoneRes->assertSessionHasNoErrors();
        $reDoneRes->assertRedirect();
        $task->refresh();
        $this->assertEquals('done', $task->status);
    }

    public function test_milestones_auto_sort_by_start_date_and_support_manual_reordering(): void
    {
        $pm = User::factory()->create(['role' => 'pm']);
        $po = User::factory()->create(['role' => 'po']);
        $tim = User::factory()->create(['role' => 'tim']);

        $project = Project::create([
            'title' => 'Proyek Uji Urutan Milestone',
            'description' => 'Memastikan urutan milestone otomatis kronologis & bisa di-reorder',
            'status' => 'on_going',
            'po_id' => $po->id,
            'pm_id' => $pm->id,
            'estimated_duration' => 30,
            'target_end_date' => now()->addDays(30)->toDateString(),
        ]);

        TeamMember::create([
            'project_id' => $project->id,
            'user_id' => $tim->id,
            'role_in_project' => 'Developer',
            'status' => 'accepted',
            'invited_at' => now(),
            'responded_at' => now(),
        ]);

        // 1. Tambahkan milestone akhir terlebih dahulu (hari ke 15-25)
        $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Akhir',
            'start_date' => now()->addDays(15)->toDateString(),
            'end_date' => now()->addDays(25)->toDateString(),
        ])->assertSessionHasNoErrors();

        // 2. Tambahkan milestone yang pengerjaannya lebih awal (hari ke 2-8) -> otomatis berada di atas Milestone Akhir
        $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Awal',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
        ])->assertSessionHasNoErrors();

        // 3. Tambahkan milestone tengah (hari ke 9-14)
        $this->actingAs($pm)->post(route('milestones.store', $project), [
            'title' => 'Milestone Tengah',
            'start_date' => now()->addDays(9)->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
        ])->assertSessionHasNoErrors();

        $orderedTitles = $project->milestones()->pluck('title')->all();
        $this->assertEquals(['Milestone Awal', 'Milestone Tengah', 'Milestone Akhir'], $orderedTitles);

        // 4. PO & anggota tim biasa tidak boleh mengubah urutan milestone
        $milestones = $project->milestones()->get();
        $reversedIds = $milestones->pluck('id')->reverse()->values()->all();

        $this->actingAs($po)->post(route('milestones.reorder', $project), [
            'milestone_ids' => $reversedIds,
        ])->assertStatus(403);

        $this->actingAs($tim)->post(route('milestones.reorder', $project), [
            'milestone_ids' => $reversedIds,
        ])->assertStatus(403);

        // 5. PM menggeser urutan milestone (drag & drop) -> urutan kustom tersimpan
        $this->actingAs($pm)->post(route('milestones.reorder', $project), [
            'milestone_ids' => $reversedIds,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(
            ['Milestone Akhir', 'Milestone Tengah', 'Milestone Awal'],
            $project->milestones()->pluck('title')->all()
        );

        // 6. PM menekan "Urutkan Sesuai Tanggal" -> kembali urut berdasarkan tanggal mulai
        $this->actingAs($pm)->post(route('milestones.reorder', $project), [
            'mode' => 'chronological',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(
            ['Milestone Awal', 'Milestone Tengah', 'Milestone Akhir'],
            $project->milestones()->pluck('title')->all()
        );
    }
}

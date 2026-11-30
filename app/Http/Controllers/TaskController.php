<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Milestone;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    /**
     * PM dan Seluruh Anggota Tim membuat task baru di bawah milestone.
     * Hanya PM yang dapat menentukan penanggung jawab (assigned_to) ke anggota lain;
     * jika dibuat oleh anggota tim, penanggung jawab otomatis diarahkan ke dirinya sendiri.
     */
    public function store(Request $request, Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager yang dapat menambahkan task baru.');
        }

        $validated = $request->validate([
            'milestone_id' => 'required|exists:milestones,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'depends_on' => 'nullable|exists:tasks,id',
        ]);

        $milestone = Milestone::where('project_id', $project->id)->findOrFail($validated['milestone_id']);

        $taskScheduleError = $project->validateTaskWithinSchedule(
            $milestone,
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );
        if ($taskScheduleError) {
            return back()->withErrors(['end_date' => $taskScheduleError])->withInput();
        }

        $assignedTo = $validated['assigned_to'] ?? $user->id;

        if ($assignedTo && !$project->isMemberOrPm((int)$assignedTo)) {
            return back()->with('error', 'Penanggung jawab (assignee) task harus merupakan Project Manager atau anggota tim proyek yang aktif.');
        }

        $task = Task::create([
            'project_id' => $project->id,
            'milestone_id' => $validated['milestone_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'assigned_to' => $assignedTo,
            'status' => 'todo',
            'progress_percent' => 0,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'depends_on' => $validated['depends_on'] ?? null,
        ]);

        // Recalculate milestone progress
        $task->milestone->recalculateProgress();

        if ($task->assigned_to && $task->assigned_to !== $user->id) {
            Notification::send(
                $task->assigned_to,
                'Task Baru Ditugaskan',
                "Anda ditugaskan mengerjakan task: '{$task->title}' pada proyek '{$project->title}'.",
                'info',
                route('schedules.index', $project)
            );
        }

        AuditLog::log("Menambahkan task: {$task->title} (PJ: " . ($task->assignee->name ?? '-') . ")", Task::class, $task->id);

        return back()->with('success', 'Task berhasil ditambahkan!');
    }

    /**
     * Edit / Perbarui detail task (Judul, deskripsi, tanggal, milestone, penanggung jawab, dependency)
     */
    public function update(Request $request, Task $task)
    {
        $user = Auth::user();
        $project = $task->project;

        if ($user->isPO()) {
            abort(403, 'Akses ditolak: Product Owner hanya memiliki hak pantau (READ-ONLY).');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        $isOwner = ($task->assigned_to === $user->id);
        $isPM = ($project->pm_id === $user->id);

        if (!$isOwner && !$isPM && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya penanggung jawab task ini, Project Manager, atau Super Admin yang dapat mengubah rincian task.');
        }

        // Batasi edit langsung jika task sudah terikat dalam Baseline Aktif
        if ($task->isTiedToBaseline() && !$user->isSuperAdmin()) {
            return back()->with('error', 'Akses ditolak: Task ini telah terikat dalam Baseline Aktif. Perubahan rincian task wajib melalui persetujuan Product Owner (PO) via Permohonan Perubahan (Change Request).');
        }

        $validated = $request->validate([
            'milestone_id' => 'required|exists:milestones,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'depends_on' => 'nullable|exists:tasks,id',
        ]);

        if (!$isPM && !$user->isSuperAdmin() && !empty($validated['assigned_to']) && (int)$validated['assigned_to'] !== (int)$task->assigned_to) {
            abort(403, 'Akses ditolak: Hanya Project Manager yang dapat mengatur atau mengubah penanggung jawab (assignee) task.');
        }

        if (($isPM || $user->isSuperAdmin()) && !empty($validated['assigned_to']) && !$project->isMemberOrPm((int)$validated['assigned_to'])) {
            return back()->with('error', 'Penanggung jawab (assignee) task harus merupakan Project Manager atau anggota tim proyek yang aktif.');
        }

        if (isset($validated['depends_on']) && (int)$validated['depends_on'] === $task->id) {
            return back()->with('error', 'Task tidak dapat bergantung pada dirinya sendiri.');
        }

        // Pastikan milestone yang dipilih berada dalam proyek yang sama
        $newMilestone = Milestone::where('project_id', $project->id)->findOrFail($validated['milestone_id']);

        $taskScheduleError = $project->validateTaskWithinSchedule(
            $newMilestone,
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );
        if ($taskScheduleError) {
            return back()->withErrors(['end_date' => $taskScheduleError])->withInput();
        }

        $oldMilestoneId = $task->milestone_id;
        $oldAssignedTo = $task->assigned_to;
        $newAssignedTo = ($isPM || $user->isSuperAdmin())
            ? ($validated['assigned_to'] ?? $task->assigned_to)
            : $task->assigned_to;

        $task->update([
            'milestone_id' => $newMilestone->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'assigned_to' => $newAssignedTo,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'depends_on' => $validated['depends_on'] ?? null,
        ]);

        // Rekalkulasi progres jika milestone berpindah
        if ($oldMilestoneId !== $newMilestone->id) {
            Milestone::find($oldMilestoneId)?->recalculateProgress();
            $newMilestone->recalculateProgress();
        }

        // Notifikasi ke penanggung jawab baru jika dialihkan
        if ($task->assigned_to && $task->assigned_to !== $oldAssignedTo && $task->assigned_to !== $user->id) {
            Notification::send(
                $task->assigned_to,
                'Task Dialihkan Kepada Anda',
                "Anda ditugaskan sebagai penanggung jawab baru untuk task: '{$task->title}' pada proyek '{$project->title}'.",
                'info',
                route('schedules.index', $project)
            );
        }

        AuditLog::log("Memperbarui task: '{$task->title}' (Milestone: {$newMilestone->title})", Task::class, $task->id);

        return back()->with('success', "Task '{$task->title}' berhasil diperbarui.");
    }

    /**
     * Hapus task
     */
    public function destroy(Task $task)
    {
        $user = Auth::user();
        $project = $task->project;

        if ($user->isPO()) {
            abort(403, 'Akses ditolak: Product Owner hanya memiliki hak pantau (READ-ONLY).');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        $isOwner = ($task->assigned_to === $user->id);
        $isPM = ($project->pm_id === $user->id);

        if (!$isOwner && !$isPM && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya penanggung jawab task ini, Project Manager, atau Super Admin yang dapat menghapus task.');
        }

        // Batasi hapus langsung jika task sudah terikat dalam Baseline Aktif
        if ($task->isTiedToBaseline() && !$user->isSuperAdmin()) {
            return back()->with('error', 'Akses ditolak: Task ini telah terikat dalam Baseline Aktif. Penghapusan task wajib melalui persetujuan Product Owner (PO) via Permohonan Perubahan (Change Request).');
        }

        // Hapus file lampiran jika ada
        if ($task->attachment_path) {
            Storage::disk('public')->delete($task->attachment_path);
        }

        $milestone = $task->milestone;
        $title = $task->title;
        $taskId = $task->id;

        $task->delete();

        // Rekalkulasi progres milestone setelah task dihapus
        $milestone?->recalculateProgress();

        AuditLog::log("Menghapus task: '{$title}' pada proyek '{$project->title}'", Task::class, $taskId);

        return back()->with('success', "Task '{$title}' berhasil dihapus.");
    }

    /**
     * Update status task (todo, in_progress, done)
     * Hak akses: HANYA penanggung jawab task (pemilik task) dan Super Admin.
     * PO dan anggota tim lain TIDAK BISA mengubah status task orang lain.
     */
    public function updateStatus(Request $request, Task $task)
    {
        $user = Auth::user();

        // Cek PO: TIDAK BISA UBAH TASK (READ-ONLY)
        if ($user->isPO()) {
            abort(403, 'Akses ditolak: Product Owner hanya memiliki hak pantau (READ-ONLY) dan tidak dapat mengubah task.');
        }

        // Hanya penanggung jawab task (atau superadmin) yang berhak mengubah status
        if ($task->assigned_to !== $user->id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya penanggung jawab task ini yang dapat mengubah status.');
        }

        $validated = $request->validate([
            'status' => 'required|in:todo,in_progress,done',
        ]);

        $oldStatus = $task->status;
        $newStatus = $validated['status'];

        $updateData = ['status' => $newStatus];

        // Sinkronisasi otomatis persentase progres dengan status
        if ($newStatus === 'done') {
            $updateData['progress_percent'] = 100;
        } elseif ($newStatus === 'in_progress' && $task->progress_percent === 0) {
            $updateData['progress_percent'] = 10;
        } elseif ($newStatus === 'todo') {
            $updateData['progress_percent'] = 0;
        }

        $task->update($updateData);

        // Kalkulasi ulang progres milestone
        $task->milestone->recalculateProgress();

        AuditLog::log(
            "Update status task '{$task->title}' dari {$oldStatus} ke {$task->status}",
            Task::class,
            $task->id,
            ['old' => $oldStatus, 'new' => $task->status]
        );

        return back()->with('success', "Status task '{$task->title}' berhasil diubah menjadi " . strtoupper($task->status));
    }

    /**
     * Update detail progres task (catatan sejauh mana, persentase, dan bukti dokumen/gambar lampiran)
     */
    public function updateProgress(Request $request, Task $task)
    {
        $user = Auth::user();

        if ($user->isPO()) {
            abort(403, 'Akses ditolak: Product Owner hanya memiliki hak pantau.');
        }

        $isOwner = ($task->assigned_to === $user->id);
        $isPM = ($task->project->pm_id === $user->id);

        if (!$isOwner && !$isPM && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya penanggung jawab task ini atau Project Manager yang dapat memperbarui detail progress.');
        }

        $validated = $request->validate([
            'progress_percent' => 'required|integer|min:0|max:100',
            'progress_notes' => 'nullable|string',
            'attachment' => 'nullable|file|max:25600', // max 25MB
        ]);

        $task->progress_percent = $validated['progress_percent'];
        if (isset($validated['progress_notes'])) {
            $task->progress_notes = $validated['progress_notes'];
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store("tasks/{$task->id}", 'public');
            $task->attachment_path = $path;
            $task->attachment_name = $file->getClientOriginalName();
            $task->attachment_uploaded_at = now();
        }

        // Sinkronisasi status task berdasarkan persentase
        if ($task->progress_percent >= 100) {
            $task->status = 'done';
        } elseif ($task->progress_percent <= 0 && $task->status !== 'done') {
            $task->status = 'todo';
        } elseif ($task->progress_percent > 0 && $task->status === 'todo') {
            $task->status = 'in_progress';
        }

        $task->save();
        $task->milestone->recalculateProgress();

        AuditLog::log(
            "Update detail progres task '{$task->title}': {$task->progress_percent}%",
            Task::class,
            $task->id
        );

        return back()->with('success', "Progres task '{$task->title}' berhasil diperbarui ({$task->progress_percent}%).");
    }

    /**
     * Unduh file lampiran bukti progres task
     */
    public function downloadAttachment(Task $task)
    {
        $user = Auth::user();

        // Hak akses: PO, PM, seluruh anggota tim, atau superadmin
        if ($user->id !== $task->project->po_id && !$task->project->isMemberOrPm($user->id) && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        if (!$task->hasAttachment()) {
            return back()->with('error', 'File lampiran tidak ditemukan di penyimpanan server.');
        }

        return Storage::disk('public')->download($task->attachment_path, $task->attachment_name);
    }
}


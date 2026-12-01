<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Milestone;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ScheduleController extends Controller
{
    /**
     * Tampilan Jadwal & Manajemen Milestone/Task (React + Inertia)
     */
    public function index(Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->po_id && !$project->isMemberOrPm($user->id) && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya pihak yang terlibat dalam proyek ini yang dapat melihat papan jadwal dan kanban.');
        }

        $project->load([
            'po',
            'pm',
            'teamMembers.user',
            'milestones.tasks.assignee',
            'tasks.milestone',
            'tasks.assignee',
            'tasks.dependency',
            'scheduleVersions.creator',
        ]);

        $milestonesCollection = $project->milestones;
        $allTasksCollection = $project->tasks;
        $baselineModel = $project->activeBaseline();

        // Ekstraksi referensi data Baseline aktif untuk perbandingan
        $baselineMilestones = [];
        $baselineTasks = [];
        if ($baselineModel && is_array($baselineModel->snapshot)) {
            foreach ($baselineModel->snapshot as $bm) {
                if (isset($bm['id'])) {
                    $bmStart = !empty($bm['start_date']) ? Carbon::parse($bm['start_date']) : null;
                    $bmEnd = !empty($bm['end_date']) ? Carbon::parse($bm['end_date']) : null;
                    $baselineMilestones[$bm['id']] = [
                        'id' => $bm['id'],
                        'title' => $bm['title'] ?? null,
                        'start_date' => $bmStart?->format('Y-m-d'),
                        'end_date' => $bmEnd?->format('Y-m-d'),
                        'end_date_label' => $bmEnd?->translatedFormat('d M Y'),
                    ];
                }
                if (!empty($bm['tasks']) && is_array($bm['tasks'])) {
                    foreach ($bm['tasks'] as $bt) {
                        if (isset($bt['id'])) {
                            $btStart = !empty($bt['start_date']) ? Carbon::parse($bt['start_date']) : null;
                            $btEnd = !empty($bt['end_date']) ? Carbon::parse($bt['end_date']) : null;
                            $baselineTasks[$bt['id']] = [
                                'id' => $bt['id'],
                                'title' => $bt['title'] ?? null,
                                'start_date' => $btStart?->format('Y-m-d'),
                                'end_date' => $btEnd?->format('Y-m-d'),
                                'start_date_label' => $btStart?->translatedFormat('d M Y'),
                                'end_date_label' => $btEnd?->translatedFormat('d M Y'),
                            ];
                        }
                    }
                }
            }
        }

        $milestones = $milestonesCollection->map(fn ($ms) => [
            'id' => $ms->id,
            'title' => $ms->title,
            'description' => $ms->description,
            'start_date' => $ms->start_date?->format('Y-m-d'),
            'end_date' => $ms->end_date?->format('Y-m-d'),
            'start_date_label' => $ms->start_date?->translatedFormat('d M Y'),
            'end_date_label' => $ms->end_date?->translatedFormat('d M Y'),
            'order' => (int) $ms->order,
            'progress' => (float) $ms->calculateProgress(),
        ])->values()->all();

        $tasks = $allTasksCollection->map(fn ($task) => [
            'id' => $task->id,
            'milestone_id' => $task->milestone_id,
            'milestone_title' => $task->milestone?->title,
            'title' => $task->title,
            'description' => $task->description,
            'assigned_to' => $task->assigned_to,
            'assignee' => $task->assignee ? [
                'id' => $task->assignee->id,
                'name' => $task->assignee->name,
            ] : null,
            'status' => $task->status,
            'progress_percent' => (int) $task->progress_percent,
            'progress_notes' => $task->progress_notes,
            'start_date' => $task->start_date?->format('Y-m-d'),
            'end_date' => $task->end_date?->format('Y-m-d'),
            'start_date_label' => $task->start_date?->translatedFormat('d M Y'),
            'end_date_label' => $task->end_date?->translatedFormat('d M Y'),
            'depends_on' => $task->depends_on,
            'dependency_title' => $task->dependency?->title,
            'is_overdue' => $task->isOverdue(),
            'has_attachment' => $task->hasAttachment(),
            'attachment_name' => $task->attachment_name,
            'attachment_url' => $task->attachmentUrl(),
            'is_attachment_image' => $task->isAttachmentImage(),
            'attachment_uploaded_at_label' => $task->attachment_uploaded_at?->translatedFormat('d M Y H:i'),
            'completed_at_label' => $task->completed_at?->translatedFormat('d M Y H:i'),
        ])->values()->all();

        $teamOptions = [];
        $seenUserIds = [];
        if ($project->pm) {
            $teamOptions[] = [
                'id' => $project->pm->id,
                'name' => $project->pm->name,
                'label' => "{$project->pm->name} (Project Manager)",
            ];
            $seenUserIds[$project->pm->id] = true;
        }
        foreach ($project->teamMembers->where('status', 'accepted') as $tm) {
            if ($tm->user && !isset($seenUserIds[$tm->user->id])) {
                $roleLabel = $tm->role_in_project ?: 'Anggota Tim';
                $teamOptions[] = [
                    'id' => $tm->user->id,
                    'name' => $tm->user->name,
                    'label' => "{$tm->user->name} ({$roleLabel})",
                ];
                $seenUserIds[$tm->user->id] = true;
            }
        }

        $baseline = $baselineModel ? [
            'id' => $baselineModel->id,
            'version' => (int) $baselineModel->version,
            'label' => $baselineModel->label,
            'notes' => $baselineModel->notes,
            'created_at_label' => $baselineModel->created_at?->translatedFormat('d M Y H:i'),
        ] : null;

        $scheduleVersions = $project->scheduleVersions
            ->sortByDesc('version')
            ->values()
            ->map(function ($sv) {
                $snapshot = is_array($sv->snapshot) ? $sv->snapshot : [];
                $tasksCount = 0;
                foreach ($snapshot as $msSnap) {
                    if (!empty($msSnap['tasks']) && is_array($msSnap['tasks'])) {
                        $tasksCount += count($msSnap['tasks']);
                    }
                }

                return [
                    'id' => $sv->id,
                    'version' => (int) $sv->version,
                    'label' => $sv->label,
                    'notes' => $sv->notes,
                    'is_baseline' => (bool) $sv->is_baseline,
                    'status_badge' => $sv->statusBadge(),
                    'creator_name' => $sv->creator?->name,
                    'created_at_label' => $sv->created_at?->translatedFormat('d M Y H:i'),
                    'milestones_count' => count($snapshot),
                    'tasks_count' => $tasksCount,
                    'snapshot' => $snapshot,
                ];
            })
            ->all();

        $projectPayload = [
            'id' => $project->id,
            'title' => $project->title,
            'status' => $project->status,
            'status_badge' => $project->statusBadge(),
            'estimated_duration' => (int) $project->estimated_duration,
            'target_end_date' => $project->target_end_date?->format('Y-m-d'),
            'target_end_date_label' => $project->target_end_date?->translatedFormat('d M Y'),
            'po' => $project->po ? [
                'id' => $project->po->id,
                'name' => $project->po->name,
            ] : null,
            'pm' => $project->pm ? [
                'id' => $project->pm->id,
                'name' => $project->pm->name,
            ] : null,
            'is_read_only' => $project->isReadOnly(),
            'overall_progress' => (float) $project->calculateOverallProgress(),
        ];

        $permissions = [
            'can_manage_tasks' => !$project->isReadOnly() && ($user->id === $project->pm_id || $user->isSuperAdmin()),
            'is_pm' => $user->id === $project->pm_id,
            'is_po' => $user->isPO(),
            'is_superadmin' => $user->isSuperAdmin(),
        ];

        return Inertia::render('Schedules/Index', [
            'project' => $projectPayload,
            'milestones' => $milestones,
            'tasks' => $tasks,
            'teamOptions' => $teamOptions,
            'baseline' => $baseline,
            'baselineMilestones' => $baselineMilestones,
            'baselineTasks' => $baselineTasks,
            'scheduleVersions' => $scheduleVersions,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Tambah Milestone Baru (PM & Anggota Tim Proyek)
     */
    public function storeMilestone(Request $request, Project $project)
    {
        $user = Auth::user();
        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager yang dapat menambahkan milestone.');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'order' => 'nullable|integer',
        ]);

        $scheduleError = $project->validateMilestonesWithinSchedule([
            ['start_date' => $validated['start_date'], 'end_date' => $validated['end_date']],
        ]);
        if ($scheduleError) {
            return back()->withErrors(['end_date' => $scheduleError])->withInput();
        }

        $order = $validated['order'] ?? ($project->milestones()->max('order') + 1);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'order' => $order,
            'progress' => 0,
        ]);

        if (!isset($validated['order'])) {
            $project->sortMilestonesChronologically();
        }

        AuditLog::log("Menambahkan milestone: {$milestone->title}", Project::class, $project->id);

        return back()->with('success', 'Milestone berhasil ditambahkan ke jadwal!');
    }

    /**
     * Edit Milestone yang sudah ada (PM & Super Admin)
     */
    public function updateMilestone(Request $request, Milestone $milestone)
    {
        $user = Auth::user();
        $project = $milestone->project;

        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager atau Super Admin yang dapat mengubah milestone.');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'order' => 'nullable|integer',
        ]);

        $scheduleError = $project->validateMilestonesWithinSchedule([
            ['start_date' => $validated['start_date'], 'end_date' => $validated['end_date']],
        ], null, $milestone->id);
        if ($scheduleError) {
            return back()->withErrors(['end_date' => $scheduleError])->withInput();
        }

        $newStart = Carbon::parse($validated['start_date'])->startOfDay();
        $newEnd = Carbon::parse($validated['end_date'])->startOfDay();
        $taskOutOfRange = $milestone->tasks()->get()->first(function ($task) use ($newStart, $newEnd) {
            return ($task->start_date && $task->start_date->copy()->startOfDay()->lt($newStart))
                || ($task->end_date && $task->end_date->copy()->startOfDay()->gt($newEnd));
        });
        if ($taskOutOfRange) {
            return back()->withErrors([
                'end_date' => "Rentang milestone tidak dapat dipersempit karena task '{$taskOutOfRange->title}' memiliki jadwal di luar rentang tersebut.",
            ])->withInput();
        }

        $dateChanged = ($milestone->start_date?->toDateString() !== $newStart->toDateString())
            || ($milestone->end_date?->toDateString() !== $newEnd->toDateString());

        $milestone->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'order' => $validated['order'] ?? $milestone->order,
        ]);

        if ($dateChanged && !isset($validated['order'])) {
            $project->sortMilestonesChronologically();
        }

        $milestone->recalculateProgress();

        AuditLog::log("Memperbarui milestone: '{$milestone->title}' pada proyek '{$project->title}'", Milestone::class, $milestone->id);

        return back()->with('success', "Milestone '{$milestone->title}' berhasil diperbarui!");
    }

    /**
     * Atur ulang urutan milestone (drag-and-drop atau urutkan otomatis sesuai tanggal mulai)
     */
    public function reorderMilestones(Request $request, Project $project)
    {
        $user = Auth::user();
        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager atau Super Admin yang dapat mengubah urutan milestone.');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        if ($request->input('mode') === 'chronological') {
            $project->sortMilestonesChronologically();
            AuditLog::log("Mengurutkan milestone sesuai tanggal mulai pada proyek '{$project->title}'", Project::class, $project->id);

            return back()->with('success', 'Urutan milestone berhasil diselaraskan sesuai tanggal mulai pengerjaan.');
        }

        $validated = $request->validate([
            'milestone_ids' => 'required|array|min:1',
            'milestone_ids.*' => 'integer|exists:milestones,id',
        ]);

        $projectMilestoneIds = $project->milestones()->pluck('id')->all();
        $requestedIds = array_map('intval', $validated['milestone_ids']);

        $validIds = array_values(array_intersect($requestedIds, $projectMilestoneIds));
        $remainingIds = array_values(array_diff($projectMilestoneIds, $validIds));
        $finalOrder = array_merge($validIds, $remainingIds);

        foreach ($finalOrder as $idx => $msId) {
            Milestone::where('project_id', $project->id)
                ->where('id', $msId)
                ->update(['order' => $idx + 1]);
        }

        AuditLog::log("Mengubah urutan milestone pada proyek '{$project->title}'", Project::class, $project->id);

        return back()->with('success', 'Urutan milestone berhasil diperbarui.');
    }

    /**
     * Hapus Milestone beserta seluruh task di dalamnya (PM & Super Admin)
     */
    public function destroyMilestone(Milestone $milestone)
    {
        $user = Auth::user();
        $project = $milestone->project;

        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager atau Super Admin yang dapat menghapus milestone.');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        // Hapus file lampiran seluruh task di bawah milestone ini jika ada
        foreach ($milestone->tasks as $t) {
            if ($t->attachment_path) {
                Storage::disk('public')->delete($t->attachment_path);
            }
        }

        $title = $milestone->title;
        $milestoneId = $milestone->id;

        $milestone->delete();

        AuditLog::log("Menghapus milestone: '{$title}' pada proyek '{$project->title}'", Milestone::class, $milestoneId);

        return back()->with('success', "Milestone '{$title}' beserta seluruh task di dalamnya berhasil dihapus.");
    }

    /**
     * Simpan snapshot jadwal saat ini sebagai Baseline V1 atau versi baru
     */
    public function saveBaseline(Request $request, Project $project)
    {
        $user = Auth::user();
        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        $request->validate([
            'label' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $scheduleVersion = $project->createScheduleSnapshot(
            $request->label,
            $request->notes,
            $user->id
        );

        AuditLog::log(
            "Menyimpan snapshot jadwal ({$scheduleVersion->label}) versi {$scheduleVersion->version}",
            Project::class,
            $project->id
        );

        return back()->with('success', "Jadwal versi {$scheduleVersion->version} ({$scheduleVersion->label}) berhasil disimpan!");
    }
}


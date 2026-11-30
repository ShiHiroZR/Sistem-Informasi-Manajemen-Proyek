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

class ScheduleController extends Controller
{
    /**
     * Tampilan Jadwal & Manajemen Milestone/Task
     */
    public function index(Project $project)
    {
        $user = Auth::user();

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

        $milestones = $project->milestones;
        $allTasks = $project->tasks;
        $baseline = $project->activeBaseline();

        // Data untuk Kanban Board (3 Kolom)
        $kanban = [
            'todo' => $allTasks->where('status', 'todo'),
            'in_progress' => $allTasks->where('status', 'in_progress'),
            'done' => $allTasks->where('status', 'done'),
        ];

        // Ekstraksi referensi data Baseline aktif untuk perbandingan
        $baselineMilestones = [];
        $baselineTasks = [];
        if ($baseline && is_array($baseline->snapshot)) {
            foreach ($baseline->snapshot as $bm) {
                if (isset($bm['id'])) {
                    if (!empty($bm['start_date'])) {
                        $bm['start_date'] = Carbon::parse($bm['start_date'])->format('Y-m-d');
                    }
                    if (!empty($bm['end_date'])) {
                        $bm['end_date'] = Carbon::parse($bm['end_date'])->format('Y-m-d');
                    }
                    $baselineMilestones[$bm['id']] = $bm;
                }
                if (!empty($bm['tasks']) && is_array($bm['tasks'])) {
                    foreach ($bm['tasks'] as $bt) {
                        if (isset($bt['id'])) {
                            if (!empty($bt['start_date'])) {
                                $bt['start_date'] = Carbon::parse($bt['start_date'])->format('Y-m-d');
                            }
                            if (!empty($bt['end_date'])) {
                                $bt['end_date'] = Carbon::parse($bt['end_date'])->format('Y-m-d');
                            }
                            $baselineTasks[$bt['id']] = $bt;
                        }
                    }
                }
            }
        }

        // Cek permohonan perubahan jadwal (CR) yang berstatus pending untuk item task/milestone
        $pendingCRs = $project->changeRequests()
            ->where('status', 'pending')
            ->where('type', 'schedule')
            ->get();

        $pendingTaskCRs = [];
        $pendingMilestoneCRs = [];
        foreach ($pendingCRs as $pcr) {
            $tType = $pcr->new_value['target_type'] ?? null;
            $tId = $pcr->new_value['target_id'] ?? null;
            if ($tType === 'task' && $tId) {
                $pendingTaskCRs[(int)$tId] = $pcr;
            } elseif ($tType === 'milestone' && $tId) {
                $pendingMilestoneCRs[(int)$tId] = $pcr;
            }
        }

        return view('schedules.index', compact(
            'project',
            'milestones',
            'allTasks',
            'baseline',
            'kanban',
            'baselineMilestones',
            'baselineTasks',
            'pendingTaskCRs',
            'pendingMilestoneCRs'
        ));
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

        // Batasi edit langsung jika milestone sudah terikat dalam Baseline Aktif
        if ($milestone->isTiedToBaseline() && !$user->isSuperAdmin()) {
            return back()->with('error', 'Akses ditolak: Milestone ini telah terikat dalam Baseline Aktif. Perubahan rincian milestone wajib melalui persetujuan Product Owner (PO) via Permohonan Perubahan (Change Request).');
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

        $milestone->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'order' => $validated['order'] ?? $milestone->order,
        ]);

        $milestone->recalculateProgress();

        AuditLog::log("Memperbarui milestone: '{$milestone->title}' pada proyek '{$project->title}'", Milestone::class, $milestone->id);

        return back()->with('success', "Milestone '{$milestone->title}' berhasil diperbarui!");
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

        // Batasi hapus langsung jika milestone sudah terikat dalam Baseline Aktif
        if ($milestone->isTiedToBaseline() && !$user->isSuperAdmin()) {
            return back()->with('error', 'Akses ditolak: Milestone ini telah terikat dalam Baseline Aktif. Penghapusan milestone wajib melalui persetujuan Product Owner (PO) via Permohonan Perubahan (Change Request).');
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


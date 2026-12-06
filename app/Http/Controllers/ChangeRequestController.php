<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BudgetHistory;
use App\Models\ChangeRequest;
use App\Models\Milestone;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChangeRequestController extends Controller
{
    /**
     * PM dan Anggota Tim mengajukan permohonan perubahan jadwal atau dana.
     * Perubahan dana khusus diajukan oleh PM, perubahan jadwal dapat diajukan oleh PM & Anggota Tim.
     */
    public function store(Request $request, Project $project)
    {
        $user = Auth::user();

        if (!$project->isMemberOrPm($user->id) && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager dan anggota tim proyek yang dapat mengajukan perubahan.');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        if ($request->input('type') === 'budget' && $user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager yang dapat mengajukan perubahan anggaran dana.');
        }

        if (($request->filled('proposed_duration') || $request->filled('proposed_target_end_date') || $request->filled('milestone_changes'))
            && $user->id !== $project->pm_id
            && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Project Manager yang dapat mengajukan perubahan durasi, milestone, atau target selesai proyek.');
        }

        $validated = $request->validate([
            'type' => 'required|in:schedule,budget',
            'reason' => 'required|string',
            // Field khusus perubahan dana
            'amount' => 'nullable|required_if:type,budget|numeric|min:1',
            'change_kind' => 'nullable|required_if:type,budget|in:tambah,kurang',
            'attachment' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            // Field perubahan jadwal, durasi & milestone gabungan
            'proposed_duration' => 'nullable|integer|min:1|max:3650',
            'proposed_target_end_date' => 'nullable|date',
            'milestone_changes' => 'nullable|array',
            'milestone_changes.*.start_date' => 'required_with:milestone_changes|date',
            'milestone_changes.*.end_date' => 'required_with:milestone_changes|date',
            'schedule_description' => 'nullable|string',
            'impact' => 'nullable|string',
            // Field target spesifik (Task / Milestone terikat Baseline)
            'target_type' => 'nullable|in:task,milestone',
            'target_id' => 'nullable|integer',
            'target_action' => 'nullable|in:edit,delete',
            'target_title' => 'nullable|string|max:255',
            'target_description' => 'nullable|string',
            'target_start_date' => 'nullable|date',
            'target_end_date' => 'nullable|date',
            'target_assigned_to' => 'nullable|exists:users,id',
            'target_milestone_id' => 'nullable|exists:milestones,id',
        ]);

        if (!empty($validated['target_start_date']) && !empty($validated['target_end_date'])) {
            if (Carbon::parse($validated['target_end_date'])->lt(Carbon::parse($validated['target_start_date']))) {
                return back()->withErrors([
                    'target_end_date' => 'Tanggal selesai usulan tidak boleh lebih awal dari tanggal mulai usulan.',
                ])->withInput();
            }
        }

        // Cek jika sudah ada CR pending untuk target yang sama (termasuk dari CR gabungan milestone)
        if (!empty($validated['target_type']) && !empty($validated['target_id'])) {
            $targetId = (int) $validated['target_id'];
            $hasPending = $this->hasPendingScheduleTarget($project, $validated['target_type'], $targetId);

            if ($hasPending) {
                return $this->redirectAfterAction(
                    $request,
                    $project,
                    'error',
                    'Masih ada permohonan perubahan yang berstatus pending untuk item ini. Harap tunggu persetujuan dari Product Owner.'
                );
            }
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('change_requests/' . $project->id, 'public');
        }

        $oldValue = [];
        $newValue = [];

        if ($validated['type'] === 'budget') {
            $oldValue = ['budget' => (float)$project->budget];
            $delta = (float)$validated['amount'];
            $newBudget = $validated['change_kind'] === 'tambah'
                ? (float)$project->budget + $delta
                : max(0, (float)$project->budget - $delta);

            $newValue = [
                'budget' => $newBudget,
                'delta' => $delta,
                'change_kind' => $validated['change_kind'],
            ];
        } elseif (!empty($validated['target_type']) && $validated['target_type'] === 'task') {
            $task = Task::where('project_id', $project->id)->findOrFail($validated['target_id']);
            $targetAction = $validated['target_action'] ?? 'edit';
            $isPM = ($project->pm_id === $user->id) || $user->isSuperAdmin();

            if (!$isPM && !empty($validated['target_assigned_to']) && (int)$validated['target_assigned_to'] !== (int)$task->assigned_to) {
                abort(403, 'Akses ditolak: Hanya Project Manager yang dapat mengusulkan perubahan penanggung jawab (assignee) task.');
            }

            if ($isPM && !empty($validated['target_assigned_to']) && !$project->isMemberOrPm((int)$validated['target_assigned_to'])) {
                return back()->with('error', 'Penanggung jawab (assignee) task harus merupakan Project Manager atau anggota tim proyek yang aktif.');
            }

            $proposedAssignedTo = $isPM
                ? ($validated['target_assigned_to'] ?? $task->assigned_to)
                : $task->assigned_to;

            $oldValue = [
                'target_type' => 'task',
                'target_id' => $task->id,
                'target_action' => $targetAction,
                'title' => $task->title,
                'description' => $task->description,
                'start_date' => $task->start_date?->format('Y-m-d'),
                'end_date' => $task->end_date?->format('Y-m-d'),
                'assigned_to' => $task->assigned_to,
                'assigned_name' => $task->assignee?->name ?? 'Belum Ditugaskan',
                'milestone_id' => $task->milestone_id,
                'milestone_title' => $task->milestone?->title,
            ];

            $newValue = [
                'target_type' => 'task',
                'target_id' => $task->id,
                'target_action' => $targetAction,
                'title' => $validated['target_title'] ?? $task->title,
                'description' => $validated['target_description'] ?? $task->description,
                'start_date' => $validated['target_start_date'] ?? $task->start_date?->format('Y-m-d'),
                'end_date' => $validated['target_end_date'] ?? $task->end_date?->format('Y-m-d'),
                'assigned_to' => $proposedAssignedTo,
                'milestone_id' => $validated['target_milestone_id'] ?? $task->milestone_id,
                'impact' => $validated['impact'] ?? null,
                'description_notes' => $validated['schedule_description'] ?? $validated['reason'],
            ];
        } elseif (!empty($validated['target_type']) && $validated['target_type'] === 'milestone') {
            $milestone = Milestone::where('project_id', $project->id)->findOrFail($validated['target_id']);
            $targetAction = $validated['target_action'] ?? 'edit';

            $oldValue = [
                'target_type' => 'milestone',
                'target_id' => $milestone->id,
                'target_action' => $targetAction,
                'title' => $milestone->title,
                'description' => $milestone->description,
                'start_date' => $milestone->start_date?->format('Y-m-d'),
                'end_date' => $milestone->end_date?->format('Y-m-d'),
            ];

            $newValue = [
                'target_type' => 'milestone',
                'target_id' => $milestone->id,
                'target_action' => $targetAction,
                'title' => $validated['target_title'] ?? $milestone->title,
                'description' => $validated['target_description'] ?? $milestone->description,
                'start_date' => $validated['target_start_date'] ?? $milestone->start_date?->format('Y-m-d'),
                'end_date' => $validated['target_end_date'] ?? $milestone->end_date?->format('Y-m-d'),
                'impact' => $validated['impact'] ?? null,
                'description_notes' => $validated['schedule_description'] ?? $validated['reason'],
            ];
        } else {
            $unifiedResult = $this->buildUnifiedScheduleChangePayload($project, $validated);
            if ($unifiedResult['error']) {
                return $this->redirectAfterAction($request, $project, 'error', $unifiedResult['error']);
            }
            if ($unifiedResult['validation_error']) {
                return back()->withErrors($unifiedResult['validation_error'])->withInput();
            }

            $oldValue = $unifiedResult['old_value'];
            $newValue = $unifiedResult['new_value'];
        }

        // Simpan snapshot otomatis kondisi jadwal terbaru sebelum CR diajukan ke PO (baseline aktif tetap utuh)
        if ($validated['type'] === 'schedule') {
            $nextPreVer = (int) ($project->scheduleVersions()->max('version') ?? 0) + 1;
            $metaInfo = $project->scheduleMetaText();
            $preNotes = trim(($metaInfo ? "[{$metaInfo}] " : '') . "Otomatis disimpan sebelum pengajuan CR oleh {$user->name}: {$validated['reason']}");

            $project->createScheduleSnapshot(
                "Snapshot Pra-CR v{$nextPreVer} (Sebelum Pengajuan Perubahan)",
                $preNotes,
                $user->id,
                false
            );
        }

        $cr = ChangeRequest::create([
            'project_id' => $project->id,
            'requested_by' => $user->id,
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'amount' => $validated['amount'] ?? null,
            'change_kind' => $validated['change_kind'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        $itemInfo = '';
        if (!empty($newValue['target_type'])) {
            $actionLabel = ($newValue['target_action'] ?? 'edit') === 'delete' ? 'penghapusan' : 'perubahan rincian';
            $itemInfo = " ({$actionLabel} " . ucfirst($newValue['target_type']) . " '{$newValue['title']}')";
        } elseif ($cr->type === 'schedule') {
            $parts = [];
            if (!empty($newValue['milestone_changes'])) {
                $parts[] = count($newValue['milestone_changes']) . ' milestone';
            }
            if (isset($newValue['estimated_duration']) && (int) $newValue['estimated_duration'] !== (int) ($oldValue['estimated_duration'] ?? 0)) {
                $parts[] = 'durasi ' . ($oldValue['estimated_duration'] ?? 0) . " -> {$newValue['estimated_duration']} hari";
            }
            if (!empty($parts)) {
                $itemInfo = ' (' . implode(', ', $parts) . ')';
            }
        }

        Notification::send(
            $project->po_id,
            'Pengajuan Permohonan Perubahan (' . strtoupper($cr->type) . ')',
            "{$user->name} mengajukan perubahan {$cr->type}{$itemInfo} untuk proyek '{$project->title}'. Alasan: {$cr->reason}",
            'warning',
            route('projects.show', $project) . '#changes'
        );

        AuditLog::log(
            "{$user->name} mengajukan perubahan {$cr->type}{$itemInfo} untuk proyek: {$project->title}",
            ChangeRequest::class,
            $cr->id
        );

        return $this->redirectAfterAction(
            $request,
            $project,
            'success',
            'Permohonan perubahan berhasil dikirimkan ke Product Owner untuk direview!'
        );
    }

    /**
     * PO menyetujui atau menolak permohonan perubahan
     */
    public function review(Request $request, ChangeRequest $changeRequest)
    {
        $user = Auth::user();
        $project = $changeRequest->project;

        if ($user->id !== $project->po_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Product Owner yang berhak menyetujui atau menolak permohonan perubahan.');
        }

        if ($changeRequest->status !== 'pending') {
            return $this->redirectAfterAction(
                $request,
                $project,
                'error',
                'Permohonan perubahan ini sudah direview sebelumnya.'
            );
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'review_notes' => 'nullable|string',
        ]);

        $changeRequest->update([
            'status' => $validated['status'],
            'reviewed_by' => $user->id,
            'reviewed_at' => Carbon::now(),
            'review_notes' => $validated['review_notes'],
        ]);

        if ($validated['status'] === 'approved') {
            if ($changeRequest->type === 'budget') {
                $oldBudget = (float)$project->budget;
                $newBudget = (float)($changeRequest->new_value['budget'] ?? $oldBudget);

                // Update project budget
                $project->update(['budget' => $newBudget]);

                // Catat ke BudgetHistory
                BudgetHistory::create([
                    'project_id' => $project->id,
                    'change_request_id' => $changeRequest->id,
                    'old_budget' => $oldBudget,
                    'new_budget' => $newBudget,
                    'notes' => "Perubahan disetujui PO: {$changeRequest->reason} (" . ($validated['review_notes'] ?? '') . ")",
                    'created_by' => $user->id,
                ]);
            } else {
                // Perubahan Jadwal: terapkan usulan target (task/milestone) atau pembaruan durasi proyek
                $newValue = $changeRequest->new_value ?? [];
                $targetType = $newValue['target_type'] ?? null;
                $targetAction = $newValue['target_action'] ?? 'edit';
                $targetId = $newValue['target_id'] ?? null;
                $targetTitle = $newValue['title'] ?? null;

                if ($targetType === 'task' && $targetId) {
                    $task = Task::where('project_id', $project->id)->find($targetId);
                    if ($task) {
                        if ($targetAction === 'delete') {
                            $m = $task->milestone;
                            $task->delete();
                            $m?->recalculateProgress();
                        } else {
                            $oldMilestoneId = $task->milestone_id;
                            $newMilestoneId = $newValue['milestone_id'] ?? $task->milestone_id;
                            $task->update([
                                'title' => $newValue['title'] ?? $task->title,
                                'description' => $newValue['description'] ?? $task->description,
                                'start_date' => $newValue['start_date'] ?? $task->start_date,
                                'end_date' => $newValue['end_date'] ?? $task->end_date,
                                'assigned_to' => $newValue['assigned_to'] ?? $task->assigned_to,
                                'milestone_id' => $newMilestoneId,
                            ]);
                            if ($oldMilestoneId !== $newMilestoneId) {
                                Milestone::find($oldMilestoneId)?->recalculateProgress();
                            }
                            $task->milestone?->recalculateProgress();
                        }
                    }
                } elseif ($targetType === 'milestone' && $targetId) {
                    $milestone = Milestone::where('project_id', $project->id)->find($targetId);
                    if ($milestone) {
                        if ($targetAction === 'delete') {
                            $milestone->delete();
                        } else {
                            $milestone->update([
                                'title' => $newValue['title'] ?? $milestone->title,
                                'description' => $newValue['description'] ?? $milestone->description,
                                'start_date' => $newValue['start_date'] ?? $milestone->start_date,
                                'end_date' => $newValue['end_date'] ?? $milestone->end_date,
                            ]);
                            $milestone->recalculateProgress();
                            $project->syncDurationAndTargetFromMilestones();
                        }
                    }
                } else {
                    if (!empty($newValue['milestone_changes']) && is_array($newValue['milestone_changes'])) {
                        foreach ($newValue['milestone_changes'] as $mc) {
                            $milestone = Milestone::where('project_id', $project->id)->find($mc['id'] ?? null);
                            if ($milestone) {
                                $milestone->update([
                                    'start_date' => $mc['start_date'] ?? $milestone->start_date,
                                    'end_date' => $mc['end_date'] ?? $milestone->end_date,
                                ]);
                                $milestone->recalculateProgress();
                            }
                        }
                    }

                    $projectScheduleUpdates = [];
                    if (!empty($newValue['estimated_duration']) && (int) $newValue['estimated_duration'] > 0) {
                        $projectScheduleUpdates['estimated_duration'] = (int) $newValue['estimated_duration'];
                    }
                    if (!empty($newValue['target_end_date'])) {
                        $projectScheduleUpdates['target_end_date'] = $newValue['target_end_date'];
                    }
                    if (!empty($projectScheduleUpdates)) {
                        $project->update($projectScheduleUpdates);
                    }

                    if (!empty($newValue['milestone_changes'])) {
                        $project->syncDurationAndTargetFromMilestones();
                    }
                }

                // Ganti baseline aktif dengan snapshot jadwal terbaru setelah perubahan disetujui PO
                $project->refresh();
                $nextVer = (int) ($project->scheduleVersions()->max('version') ?? 0) + 1;
                $versionLabel = "Baseline v{$nextVer} — Revisi Jadwal (CR Disetujui)";
                if ($targetType && $targetTitle) {
                    $actionText = ($targetAction === 'delete') ? 'Hapus' : 'Revisi';
                    $versionLabel = "Baseline v{$nextVer} — Revisi Jadwal ({$actionText} " . ucfirst($targetType) . ": {$targetTitle})";
                } elseif (!empty($newValue['milestone_changes'])) {
                    $msCount = count($newValue['milestone_changes']);
                    $durText = !empty($newValue['estimated_duration']) ? " • Durasi: {$newValue['estimated_duration']} Hari" : '';
                    $versionLabel = "Baseline v{$nextVer} — Revisi Jadwal ({$msCount} Milestone{$durText})";
                } elseif (!empty($newValue['estimated_duration']) && (int) $newValue['estimated_duration'] !== (int) ($changeRequest->old_value['estimated_duration'] ?? 0)) {
                    $versionLabel = "Baseline v{$nextVer} — Revisi Jadwal (Durasi: {$newValue['estimated_duration']} Hari)";
                }

                $metaInfo = $project->scheduleMetaText();
                $reviewSuffix = !empty($validated['review_notes']) ? " (Catatan PO: {$validated['review_notes']})" : '';
                $baselineNotes = trim(($metaInfo ? "[{$metaInfo}] " : '') . $changeRequest->reason . $reviewSuffix);

                $project->promoteNewBaseline($versionLabel, $baselineNotes, $user->id);
            }

            Notification::send(
                $changeRequest->requested_by,
                'Pengajuan Perubahan DISETUJUI',
                "Pengajuan perubahan {$changeRequest->type} untuk proyek '{$project->title}' telah DISETUJUI oleh PO.",
                'success',
                route('projects.show', $project) . '#changes'
            );
        } else {
            Notification::send(
                $changeRequest->requested_by,
                'Pengajuan Perubahan DITOLAK',
                "Pengajuan perubahan {$changeRequest->type} untuk proyek '{$project->title}' DITOLAK oleh PO. Catatan: {$validated['review_notes']}",
                'warning',
                route('projects.show', $project) . '#changes'
            );
        }

        AuditLog::log(
            "PO {$user->name} me-review permohonan perubahan ({$changeRequest->status})",
            ChangeRequest::class,
            $changeRequest->id
        );

        return $this->redirectAfterAction(
            $request,
            $project,
            'success',
            'Keputusan review permohonan perubahan berhasil disimpan.'
        );
    }

    /**
     * Cek apakah item target (milestone/task) sudah memiliki CR schedule yang masih pending,
     * baik pengajuan satuan maupun pengajuan gabungan beberapa milestone sekaligus.
     */
    private function hasPendingScheduleTarget(Project $project, string $targetType, int $targetId): bool
    {
        $pendingScheduleCRs = ChangeRequest::where('project_id', $project->id)
            ->where('status', 'pending')
            ->where('type', 'schedule')
            ->get(['new_value']);

        foreach ($pendingScheduleCRs as $pcr) {
            $nv = $pcr->new_value ?? [];
            if (($nv['target_type'] ?? null) === $targetType && (int) ($nv['target_id'] ?? 0) === $targetId) {
                return true;
            }
            if ($targetType === 'milestone' && !empty($nv['milestone_changes']) && is_array($nv['milestone_changes'])) {
                foreach ($nv['milestone_changes'] as $mc) {
                    if ((int) ($mc['id'] ?? 0) === $targetId) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Susun payload old_value & new_value untuk pengajuan perubahan jadwal terpadu
     * (perubahan 1 atau banyak milestone + penghitungan otomatis durasi & target selesai proyek).
     */
    private function buildUnifiedScheduleChangePayload(Project $project, array $validated): array
    {
        $projectMilestones = $project->milestones()->orderBy('order')->get()->keyBy('id');
        $changedMilestones = [];
        $resultingRanges = [];

        foreach ($projectMilestones as $ms) {
            $resultingRanges[$ms->id] = [
                'start_date' => $ms->start_date?->format('Y-m-d'),
                'end_date' => $ms->end_date?->format('Y-m-d'),
            ];
        }

        foreach ($validated['milestone_changes'] ?? [] as $milestoneId => $change) {
            $ms = $projectMilestones->get((int) $milestoneId);
            if (!$ms) {
                continue;
            }

            $newStart = Carbon::parse($change['start_date'])->format('Y-m-d');
            $newEnd = Carbon::parse($change['end_date'])->format('Y-m-d');

            if ($newEnd < $newStart) {
                return [
                    'error' => null,
                    'validation_error' => ['milestone_changes' => "Tanggal selesai usulan untuk milestone '{$ms->title}' tidak boleh lebih awal dari tanggal mulai."],
                ];
            }

            $resultingRanges[$ms->id] = [
                'start_date' => $newStart,
                'end_date' => $newEnd,
            ];

            $oldStart = $ms->start_date?->format('Y-m-d');
            $oldEnd = $ms->end_date?->format('Y-m-d');

            if ($newStart !== $oldStart || $newEnd !== $oldEnd) {
                if ($this->hasPendingScheduleTarget($project, 'milestone', $ms->id)) {
                    return [
                        'error' => "Masih ada permohonan perubahan yang berstatus pending untuk milestone '{$ms->title}'. Harap tunggu persetujuan dari Product Owner.",
                        'validation_error' => null,
                    ];
                }

                $changedMilestones[] = [
                    'id' => $ms->id,
                    'title' => $ms->title,
                    'old_start_date' => $oldStart,
                    'old_end_date' => $oldEnd,
                    'start_date' => $newStart,
                    'end_date' => $newEnd,
                ];
            }
        }

        $proposedDuration = isset($validated['proposed_duration']) ? (int) $validated['proposed_duration'] : null;
        $proposedTargetEndDate = !empty($validated['proposed_target_end_date'])
            ? Carbon::parse($validated['proposed_target_end_date'])->format('Y-m-d')
            : null;

        if ($proposedDuration !== null && $proposedTargetEndDate === null && $project->target_end_date && (int) $project->estimated_duration > 0) {
            $deltaDays = $proposedDuration - (int) $project->estimated_duration;
            if ($deltaDays !== 0) {
                $proposedTargetEndDate = $project->target_end_date->copy()->addDays($deltaDays)->format('Y-m-d');
            }
        }

        $effectiveDuration = $proposedDuration ?? (int) $project->estimated_duration;
        $effectiveTargetEnd = $proposedTargetEndDate ?? $project->target_end_date?->format('Y-m-d');

        // Jika ada milestone yang diubah, hitung otomatis total durasi & target selesai proyek dari tanggal selesai milestone paling akhir
        if (!empty($changedMilestones)) {
            $validRanges = collect($resultingRanges)->filter(fn ($r) => !empty($r['start_date']) && !empty($r['end_date']));
            if ($validRanges->isNotEmpty()) {
                $minStart = $validRanges->map(fn ($r) => Carbon::parse($r['start_date'])->startOfDay())->min();
                $maxEnd = $validRanges->map(fn ($r) => Carbon::parse($r['end_date'])->startOfDay())->max();
                if ($minStart && $maxEnd) {
                    $refStart = $minStart;
                    if ($project->target_end_date && (int) $project->estimated_duration > 0) {
                        $baselineStart = $project->target_end_date->copy()->startOfDay()->subDays((int) $project->estimated_duration);
                        if ($baselineStart->lt($refStart)) {
                            $refStart = $baselineStart;
                        }
                    }

                    $computedDuration = max(1, (int) $refStart->diffInDays($maxEnd));
                    $spanDays = max(1, (int) $minStart->diffInDays($maxEnd));
                    $maxEndStr = $maxEnd->format('Y-m-d');

                    if ($proposedDuration === null) {
                        $effectiveDuration = $computedDuration;
                    } elseif ($spanDays > $effectiveDuration) {
                        $effectiveDuration = $spanDays;
                    }

                    if ($proposedTargetEndDate === null) {
                        $effectiveTargetEnd = $maxEndStr;
                    } elseif (!$effectiveTargetEnd || $maxEndStr > $effectiveTargetEnd) {
                        $effectiveTargetEnd = $maxEndStr;
                    }
                }
            }
        }

        return [
            'error' => null,
            'validation_error' => null,
            'old_value' => [
                'baseline_version' => $project->activeBaseline()?->version ?? $project->scheduleVersions()->max('version') ?? 1,
                'estimated_duration' => (int) $project->estimated_duration,
                'target_end_date' => $project->target_end_date?->format('Y-m-d'),
                'milestones' => collect($changedMilestones)->map(fn ($cm) => [
                    'id' => $cm['id'],
                    'title' => $cm['title'],
                    'start_date' => $cm['old_start_date'],
                    'end_date' => $cm['old_end_date'],
                ])->values()->all(),
            ],
            'new_value' => [
                'estimated_duration' => $effectiveDuration,
                'target_end_date' => $effectiveTargetEnd,
                'milestone_changes' => $changedMilestones,
                'description' => $validated['schedule_description'] ?? null,
                'impact' => $validated['impact'] ?? null,
            ],
        ];
    }

    /**
     * Redirect kembali ke halaman asal (mempertahankan tab #changes pada detail proyek).
     */
    private function redirectAfterAction(Request $request, Project $project, string $flashKey, string $message): RedirectResponse
    {
        $previous = url()->previous();
        $projectUrl = route('projects.show', $project);

        if ($previous && str_contains($previous, $projectUrl) && !str_contains($previous, '/schedules')) {
            return redirect()->to($projectUrl . '#changes')->with($flashKey, $message);
        }

        return back()->with($flashKey, $message);
    }
}


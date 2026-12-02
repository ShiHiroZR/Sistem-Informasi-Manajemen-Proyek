<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\DocumentTemplate;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Sinkronisasi peran dinamis sesuai proyek aktif
        $user->syncDynamicRole();
        $user->refresh();

        if ($user->isSuperAdmin()) {
            return $this->superAdminDashboard();
        } elseif ($user->isPO()) {
            return $this->poDashboard();
        } elseif ($user->isPM()) {
            return $this->pmDashboard();
        } elseif ($user->isTim()) {
            return $this->timDashboard();
        } else {
            return $this->userDashboard();
        }
    }

    private function superAdminDashboard()
    {
        $totalProjects = Project::count();
        $activeProjects = Project::whereIn('status', ['open_bidding', 'planning', 'on_going', 'handover'])->count();
        $completedProjects = Project::where('status', 'selesai')->count();
        $totalUsers = User::count();
        $usersByRole = User::selectRaw('role, count(*) as count')->groupBy('role')->pluck('count', 'role')->all();
        $recentProjects = Project::with(['po', 'pm'])->latest()->take(6)->get()->map(fn ($proj) => [
            'id' => $proj->id,
            'title' => $proj->title,
            'po_name' => $proj->po?->name ?? '-',
            'pm_name' => $proj->pm?->name ?? 'Belum Ada',
            'budget' => (float) $proj->budget,
            'status_badge' => $proj->statusBadge(),
        ])->values()->all();
        $recentAuditLogs = AuditLog::with('user')->latest()->take(8)->get()->map(fn ($log) => [
            'id' => $log->id,
            'action' => $log->action,
            'user_name' => $log->user?->name ?? 'Sistem',
            'created_at_human' => $log->created_at?->diffForHumans(),
        ])->values()->all();
        $templatesCount = DocumentTemplate::where('is_active', true)->count();

        return Inertia::render('Dashboards/Superadmin', [
            'totalProjects' => $totalProjects,
            'activeProjects' => $activeProjects,
            'completedProjects' => $completedProjects,
            'totalUsers' => $totalUsers,
            'usersByRole' => $usersByRole,
            'recentProjects' => $recentProjects,
            'recentAuditLogs' => $recentAuditLogs,
            'templatesCount' => $templatesCount,
        ]);
    }

    private function poDashboard()
    {
        $user = Auth::user();
        $myProjectsCollection = Project::where('po_id', $user->id)->with(['pm', 'milestones'])->latest()->get();

        $openBiddingCount = $myProjectsCollection->where('status', 'open_bidding')->count();
        $onGoingCount = $myProjectsCollection->whereIn('status', ['planning', 'on_going', 'handover'])->count();
        $completedCount = $myProjectsCollection->where('status', 'selesai')->count();

        $pendingProposals = Proposal::whereIn('project_id', $myProjectsCollection->pluck('id'))
            ->where('status', 'submitted')
            ->with(['project', 'pm', 'latestDocument'])
            ->latest()
            ->get()
            ->map(fn ($prop) => [
                'id' => $prop->id,
                'project_id' => $prop->project_id,
                'project_title' => $prop->project?->title ?? 'Proyek',
                'pm_name' => $prop->pm?->name ?? '-',
                'created_at_label' => $prop->created_at?->translatedFormat('d M Y, H:i'),
                'latest_document' => $prop->latestDocument ? [
                    'id' => $prop->latestDocument->id,
                    'version' => $prop->latestDocument->version,
                ] : null,
            ])->values()->all();

        $pendingChangeRequests = ChangeRequest::whereIn('project_id', $myProjectsCollection->pluck('id'))
            ->where('status', 'pending')
            ->with(['project', 'requester'])
            ->latest()
            ->get()
            ->map(fn ($cr) => [
                'id' => $cr->id,
                'type' => $cr->type,
                'project_id' => $cr->project_id,
                'project_title' => $cr->project?->title ?? 'Proyek',
                'reason' => $cr->reason,
                'requester_name' => $cr->requester?->name ?? '-',
            ])->values()->all();

        $myProjects = $myProjectsCollection->map(fn ($proj) => [
            'id' => $proj->id,
            'title' => $proj->title,
            'status' => $proj->status,
            'status_badge' => $proj->statusBadge(),
            'budget' => (float) $proj->budget,
            'pm_name' => $proj->pm?->name ?? 'Belum Ditentukan',
            'estimated_duration' => (int) $proj->estimated_duration,
            'overall_progress' => (float) $proj->calculateOverallProgress(),
        ])->values()->all();

        return Inertia::render('Dashboards/Po', [
            'stats' => [
                'total' => $myProjectsCollection->count(),
                'open_bidding' => $openBiddingCount,
                'on_going' => $onGoingCount,
                'completed' => $completedCount,
            ],
            'myProjects' => $myProjects,
            'pendingProposals' => $pendingProposals,
            'pendingChangeRequests' => $pendingChangeRequests,
        ]);
    }

    private function pmDashboard()
    {
        $user = Auth::user();

        $myLedProjects = Project::where('pm_id', $user->id)
            ->whereIn('status', Project::ACTIVE_STATUSES)
            ->with(['po', 'milestones', 'tasks', 'charterApproval', 'scheduleVersions'])
            ->latest()
            ->get()
            ->map(function ($proj) use ($user) {
                $charterOk = $proj->charterApproval && $proj->charterApproval->status === 'approved';
                $teamCount = $proj->acceptedTeamCount();
                $teamMax = $proj->maxTeamSize();
                $teamOk = !$proj->isRecruitingTeam();
                $teamLabel = $teamMax !== null ? "Tim: {$teamCount}/{$teamMax} orang" : "Tim: {$teamCount} orang";
                $baselineOk = $proj->scheduleVersions->count() > 0;
                $bastOk = $proj->status === 'selesai';

                return [
                    'id' => $proj->id,
                    'title' => $proj->title,
                    'status_badge' => $proj->statusBadge(),
                    'budget' => (float) $proj->budget,
                    'po_name' => $proj->po?->name ?? '-',
                    'overall_progress' => (float) $proj->calculateOverallProgress(),
                    'checklist' => [
                        ['ok' => $charterOk, 'label' => 'Charter'],
                        ['ok' => $teamOk, 'label' => $teamLabel],
                        ['ok' => $baselineOk, 'label' => 'Jadwal Baseline'],
                        ['ok' => $bastOk, 'label' => 'BAST Selesai'],
                    ],
                    'smart_action' => $proj->smartAction($user),
                ];
            })->values()->all();

        $availableBiddings = Project::where('status', 'open_bidding')
            ->whereDoesntHave('proposals', function ($q) use ($user) {
                $q->where('pm_id', $user->id);
            })
            ->with('po')
            ->latest()
            ->get()
            ->map(function ($bidding) use ($user) {
                $bidDays = $bidding->bidding_deadline
                    ? now()->startOfDay()->diffInDays($bidding->bidding_deadline->copy()->startOfDay(), false)
                    : null;

                return [
                    'id' => $bidding->id,
                    'title' => $bidding->title,
                    'po_name' => $bidding->po?->name ?? '-',
                    'budget' => (float) $bidding->budget,
                    'bidding_deadline_label' => $bidding->bidding_deadline?->translatedFormat('d M Y'),
                    'bid_days' => $bidDays,
                    'can_submit_bidding' => $user->canSubmitBidding($bidding),
                ];
            })->values()->all();

        $myProposals = Proposal::where('pm_id', $user->id)
            ->whereHas('project', fn ($q) => $q->whereNotIn('status', ['selesai', 'cancelled']))
            ->with(['project.po', 'latestDocument', 'latestApproval', 'latestReview'])
            ->latest()
            ->get()
            ->map(fn ($prop) => [
                'id' => $prop->id,
                'project_id' => $prop->project_id,
                'project_title' => $prop->project?->title ?? 'Proyek',
                'po_name' => $prop->project?->po?->name ?? '-',
                'score' => $prop->score,
                'notes' => $prop->notes,
                'po_notes' => $prop->poReviewNotes(),
                'status' => $prop->status,
            ])->values()->all();

        return Inertia::render('Dashboards/Pm', [
            'myLedProjects' => $myLedProjects,
            'availableBiddings' => $availableBiddings,
            'myProposals' => $myProposals,
            'canSubmitAnyBidding' => $user->canSubmitBidding(),
        ]);
    }

    private function timDashboard()
    {
        $user = Auth::user();

        $pendingInvites = TeamMember::where('user_id', $user->id)
            ->where('status', 'invited')
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->with(['project.po', 'project.pm'])
            ->latest()
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'role_in_project' => $inv->role_in_project,
                'contract_url' => $inv->contract_url,
                'project_title' => $inv->project?->title ?? 'Proyek',
                'pm_name' => $inv->project?->pm?->name ?? '-',
                'po_name' => $inv->project?->po?->name ?? '-',
            ])->values()->all();

        $activeMemberships = TeamMember::where('user_id', $user->id)
            ->where('status', 'accepted')
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->with(['project.po', 'project.pm', 'project.milestones'])
            ->get()
            ->map(function ($membership) use ($user) {
                $proj = $membership->project;
                return [
                    'id' => $membership->id,
                    'role_in_project' => $membership->role_in_project,
                    'project' => [
                        'id' => $proj->id,
                        'title' => $proj->title,
                        'status_badge' => $proj->statusBadge(),
                        'pm_name' => $proj->pm?->name ?? '-',
                        'po_name' => $proj->po?->name ?? '-',
                        'overall_progress' => (float) $proj->calculateOverallProgress(),
                        'smart_action' => $proj->smartAction($user),
                    ],
                ];
            })->values()->all();

        $myTasks = Task::where('assigned_to', $user->id)
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->with(['project', 'milestone'])
            ->orderByRaw("FIELD(status, 'todo', 'in_progress', 'done')")
            ->orderBy('end_date')
            ->get()
            ->map(fn ($task) => [
                'id' => $task->id,
                'project_id' => $task->project_id,
                'project_title' => $task->project?->title ?? 'Proyek',
                'milestone_title' => $task->milestone?->title ?? '-',
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'end_date_label' => $task->end_date?->translatedFormat('d M Y'),
                'completed_at_label' => $task->completed_at?->translatedFormat('d M Y H:i'),
                'is_overdue' => $task->isOverdue(),
                'has_attachment' => $task->hasAttachment(),
            ])->values()->all();

        return Inertia::render('Dashboards/Tim', [
            'pendingInvites' => $pendingInvites,
            'activeMemberships' => $activeMemberships,
            'myTasks' => $myTasks,
        ]);
    }

    private function userDashboard()
    {
        $user = Auth::user();

        $openBiddings = Project::where('status', 'open_bidding')
            ->with('po')
            ->latest()
            ->get()
            ->map(fn ($bidding) => [
                'id' => $bidding->id,
                'title' => $bidding->title,
                'po_name' => $bidding->po?->name ?? '-',
                'budget' => (float) $bidding->budget,
                'bidding_deadline_label' => $bidding->bidding_deadline?->translatedFormat('d M Y'),
            ])->values()->all();

        $myProposals = Proposal::where('pm_id', $user->id)
            ->whereHas('project', fn ($q) => $q->whereNotIn('status', ['selesai', 'cancelled']))
            ->with(['project.po', 'latestDocument', 'latestApproval', 'latestReview'])
            ->latest()
            ->get()
            ->map(fn ($prop) => [
                'id' => $prop->id,
                'project_id' => $prop->project_id,
                'project_title' => $prop->project?->title ?? 'Proyek',
                'po_name' => $prop->project?->po?->name ?? '-',
                'score' => $prop->score,
                'notes' => $prop->notes,
                'po_notes' => $prop->poReviewNotes(),
                'status' => $prop->status,
            ])->values()->all();

        $pendingInvites = TeamMember::where('user_id', $user->id)
            ->where('status', 'invited')
            ->whereHas('project')
            ->with(['project.po', 'project.pm'])
            ->latest()
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'role_in_project' => $inv->role_in_project,
                'contract_url' => $inv->contract_url,
                'project_title' => $inv->project?->title ?? 'Proyek',
                'pm_name' => $inv->project?->pm?->name ?? '-',
                'po_name' => $inv->project?->po?->name ?? '-',
            ])->values()->all();

        $completedProjects = Project::where('status', 'selesai')
            ->where(function ($q) use ($user) {
                $q->where('pm_id', $user->id)
                  ->orWhereHas('teamMembers', fn ($tm) => $tm->where('user_id', $user->id)->where('status', 'accepted'));
            })
            ->latest()
            ->get()
            ->map(fn ($cp) => [
                'id' => $cp->id,
                'title' => $cp->title,
                'role_label' => $cp->pm_id === $user->id ? 'Project Manager' : 'Anggota Tim',
            ])->values()->all();

        return Inertia::render('Dashboards/User', [
            'openBiddings' => $openBiddings,
            'myProposals' => $myProposals,
            'pendingInvites' => $pendingInvites,
            'completedProjects' => $completedProjects,
        ]);
    }
}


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
        $usersByRole = User::selectRaw('role, count(*) as count')->groupBy('role')->pluck('count', 'role');
        $recentProjects = Project::with(['po', 'pm'])->latest()->take(6)->get();
        $recentAuditLogs = AuditLog::with('user')->latest()->take(8)->get();
        $templatesCount = DocumentTemplate::where('is_active', true)->count();

        return view('dashboards.superadmin', compact(
            'totalProjects',
            'activeProjects',
            'completedProjects',
            'totalUsers',
            'usersByRole',
            'recentProjects',
            'recentAuditLogs',
            'templatesCount'
        ));
    }

    private function poDashboard()
    {
        $user = Auth::user();
        $myProjects = Project::where('po_id', $user->id)->with(['pm', 'milestones'])->latest()->get();

        $openBiddingProjects = $myProjects->where('status', 'open_bidding');
        $onGoingProjects = $myProjects->whereIn('status', ['planning', 'on_going', 'handover']);
        $completedProjects = $myProjects->where('status', 'selesai');

        // Proposal masuk yang butuh review
        $pendingProposals = Proposal::whereIn('project_id', $myProjects->pluck('id'))
            ->where('status', 'submitted')
            ->with(['project', 'pm', 'latestDocument'])
            ->latest()
            ->get();

        // Change Request yang butuh persetujuan
        $pendingChangeRequests = ChangeRequest::whereIn('project_id', $myProjects->pluck('id'))
            ->where('status', 'pending')
            ->with(['project', 'requester'])
            ->latest()
            ->get();

        // Approvals (charter & bast) yang butuh review
        $pendingCharterApprovals = Project::where('po_id', $user->id)
            ->whereHas('approvals', function ($q) {
                $q->where('document_type', 'charter')->where('status', 'submitted');
            })
            ->with(['pm', 'latestCharterDocument'])
            ->get();

        $pendingBastApprovals = Project::where('po_id', $user->id)
            ->whereHas('approvals', function ($q) {
                $q->where('document_type', 'bast')->where('status', 'submitted');
            })
            ->with(['pm', 'latestBastDocument'])
            ->get();

        return view('dashboards.po', compact(
            'myProjects',
            'openBiddingProjects',
            'onGoingProjects',
            'completedProjects',
            'pendingProposals',
            'pendingChangeRequests',
            'pendingCharterApprovals',
            'pendingBastApprovals'
        ));
    }

    private function pmDashboard()
    {
        $user = Auth::user();

        // Proyek aktif yang dipimpin (tidak termasuk proyek selesai/arsip)
        $myLedProjects = Project::where('pm_id', $user->id)
            ->whereIn('status', Project::ACTIVE_STATUSES)
            ->with(['po', 'milestones', 'tasks'])
            ->latest()
            ->get();

        // Proyek open bidding yang tersedia untuk diajukan proposal
        $availableBiddings = Project::where('status', 'open_bidding')
            ->whereDoesntHave('proposals', function ($q) use ($user) {
                $q->where('pm_id', $user->id);
            })
            ->with('po')
            ->latest()
            ->get();

        // Proposal yang diajukan oleh PM ini (hanya untuk proyek yang belum selesai/arsip)
        $myProposals = Proposal::where('pm_id', $user->id)
            ->whereHas('project', fn ($q) => $q->whereNotIn('status', ['selesai', 'cancelled']))
            ->with(['project.po', 'latestDocument', 'latestApproval'])
            ->latest()
            ->get();

        // Task pada proyek yang dipimpin
        $activeProjectIds = $myLedProjects->whereIn('status', ['planning', 'on_going', 'handover'])->pluck('id');
        $allTasksCount = Task::whereIn('project_id', $activeProjectIds)->count();
        $doneTasksCount = Task::whereIn('project_id', $activeProjectIds)->where('status', 'done')->count();
        $overallProgress = $allTasksCount > 0 ? round(($doneTasksCount / $allTasksCount) * 100, 1) : 0;

        $pendingChangeRequests = ChangeRequest::where('requested_by', $user->id)
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->where('status', 'pending')
            ->with('project')
            ->latest()
            ->get();

        return view('dashboards.pm', compact(
            'myLedProjects',
            'availableBiddings',
            'myProposals',
            'overallProgress',
            'pendingChangeRequests'
        ));
    }

    private function timDashboard()
    {
        $user = Auth::user();

        // Undangan tim baru yang belum direspons (hanya proyek yang masih aktif)
        $pendingInvites = TeamMember::where('user_id', $user->id)
            ->where('status', 'invited')
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->with(['project.po', 'project.pm'])
            ->latest()
            ->get();

        // Proyek aktif tempat user tergabung (tidak termasuk proyek selesai/arsip)
        $activeMemberships = TeamMember::where('user_id', $user->id)
            ->where('status', 'accepted')
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->with(['project.po', 'project.pm', 'project.milestones'])
            ->get();

        // Task milik anggota tim ini (hanya dari proyek aktif)
        $myTasks = Task::where('assigned_to', $user->id)
            ->whereHas('project', fn ($q) => $q->whereIn('status', Project::ACTIVE_STATUSES))
            ->with(['project', 'milestone'])
            ->orderByRaw("FIELD(status, 'todo', 'in_progress', 'done')")
            ->orderBy('end_date')
            ->get();

        $todoTasks = $myTasks->where('status', 'todo');
        $inProgressTasks = $myTasks->where('status', 'in_progress');
        $doneTasks = $myTasks->where('status', 'done');

        return view('dashboards.tim', compact(
            'pendingInvites',
            'activeMemberships',
            'myTasks',
            'todoTasks',
            'inProgressTasks',
            'doneTasks'
        ));
    }

    private function userDashboard()
    {
        $user = Auth::user();

        // Proyek open bidding yang tersedia untuk diajukan proposal & menjadi PM
        $openBiddings = Project::where('status', 'open_bidding')
            ->with('po')
            ->latest()
            ->get();

        // Proposal yang diajukan oleh user ini (hanya untuk proyek yang belum selesai/arsip)
        $myProposals = Proposal::where('pm_id', $user->id)
            ->whereHas('project', fn ($q) => $q->whereNotIn('status', ['selesai', 'cancelled']))
            ->with(['project.po', 'latestDocument', 'latestApproval'])
            ->latest()
            ->get();

        // Undangan tim baru yang belum direspons
        $pendingInvites = TeamMember::where('user_id', $user->id)
            ->where('status', 'invited')
            ->whereHas('project')
            ->with(['project.po', 'project.pm'])
            ->latest()
            ->get();

        // Riwayat proyek yang pernah diselesaikan oleh user ini
        $completedProjects = Project::where('status', 'selesai')
            ->where(function ($q) use ($user) {
                $q->where('pm_id', $user->id)
                  ->orWhereHas('teamMembers', fn($tm) => $tm->where('user_id', $user->id)->where('status', 'accepted'));
            })
            ->latest()
            ->get();

        return view('dashboards.user', compact(
            'openBiddings',
            'myProposals',
            'pendingInvites',
            'completedProjects'
        ));
    }
}


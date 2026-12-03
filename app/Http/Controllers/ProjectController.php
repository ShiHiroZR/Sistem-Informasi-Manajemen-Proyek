<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DocumentTemplate;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ApprovalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function __construct(
        protected ApprovalService $approvalService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Project::with(['po', 'pm', 'proposals', 'teamMembers'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($user->isPO()) {
            $query->where(function ($q) use ($user) {
                $q->where('po_id', $user->id)
                  ->orWhere('status', 'open_bidding');
            });
        } elseif ($user->isPM()) {
            $query->where(function ($q) use ($user) {
                $q->where('status', 'open_bidding')
                  ->orWhere('pm_id', $user->id)
                  ->orWhereHas('proposals', function ($p) use ($user) {
                      $p->where('pm_id', $user->id);
                  });
            });
        } elseif ($user->isTim()) {
            $query->where(function ($q) use ($user) {
                $q->where('status', 'open_bidding')
                  ->orWhereHas('teamMembers', function ($t) use ($user) {
                      $t->where('user_id', $user->id)->where('status', 'accepted');
                  });
            });
        } elseif ($user->isUser()) {
            $query->where(function ($q) use ($user) {
                $q->where('status', 'open_bidding')
                  ->orWhereHas('proposals', function ($p) use ($user) {
                      $p->where('pm_id', $user->id);
                  })
                  ->orWhereHas('teamMembers', function ($t) use ($user) {
                      $t->where('user_id', $user->id)->where('status', 'accepted');
                  });
            });
        }

        $projects = $query->paginate(9)
            ->withQueryString()
            ->through(function ($proj) use ($user) {
                $isInvolved = $user->isSuperAdmin() || $user->id === $proj->po_id || $proj->isMemberOrPm($user->id);
                $daysLeft = $proj->target_end_date
                    ? (int) now()->startOfDay()->diffInDays($proj->target_end_date->copy()->startOfDay(), false)
                    : null;
                $bidDaysLeft = ($proj->status === 'open_bidding' && $proj->bidding_deadline)
                    ? (int) now()->startOfDay()->diffInDays($proj->bidding_deadline->copy()->startOfDay(), false)
                    : null;

                return [
                    'id' => $proj->id,
                    'title' => $proj->title,
                    'description' => $proj->description,
                    'status' => $proj->status,
                    'status_badge' => $proj->statusBadge(),
                    'budget' => (float) $proj->budget,
                    'estimated_duration' => (int) $proj->estimated_duration,
                    'po_name' => $proj->po?->name ?? '-',
                    'pm_name' => $proj->pm?->name ?? 'Belum Ditentukan',
                    'target_end_date_label' => $proj->target_end_date?->translatedFormat('d M Y'),
                    'days_left' => $daysLeft,
                    'is_terminal' => in_array($proj->status, ['selesai', 'cancelled']),
                    'bidding_deadline_label' => $proj->bidding_deadline?->translatedFormat('d M Y'),
                    'bid_days_left' => $bidDaysLeft,
                    'is_involved' => $isInvolved,
                    'overall_progress' => $isInvolved ? (float) $proj->calculateOverallProgress() : 0.0,
                    'smart_action' => $proj->smartAction($user),
                    'can_edit_draft' => $proj->status === 'draft' && ($user->id === $proj->po_id || $user->isSuperAdmin()),
                    'can_delete' => $user->isSuperAdmin() || ($user->isPO() && $user->id === $proj->po_id),
                ];
            });

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $request->input('status', ''),
            ],
            'canCreate' => $user->isPO() || $user->isSuperAdmin(),
        ]);
    }

    public function create()
    {
        $templates = DocumentTemplate::where('type', 'proposal')
            ->where('is_active', true)
            ->get(['id', 'name', 'original_name'])
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'original_name' => $t->original_name,
            ])
            ->values()
            ->all();

        return Inertia::render('Projects/Create', [
            'templates' => $templates,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'requirements' => 'nullable|string',
            'target_end_date' => 'required|date|after:today',
            'bidding_deadline' => 'nullable|date',
            'template_id' => 'nullable|exists:document_templates,id',
            'proposal_template_file' => 'nullable|file|mimes:pdf,doc,docx|max:20480',
            'action' => 'required|in:draft,open_bidding',
        ]);

        $templateId = $validated['template_id'] ?? null;

        // Jika PO mengunggah file template proposal sendiri secara langsung
        if ($request->hasFile('proposal_template_file')) {
            $file = $request->file('proposal_template_file');
            $storedPath = $file->store('templates', 'public');

            $newTemplate = DocumentTemplate::create([
                'name' => 'Template Proposal: ' . $validated['title'],
                'description' => 'Template proposal resmi yang diunggah oleh PO ' . Auth::user()->name . ' untuk proyek ini.',
                'type' => 'proposal',
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'uploaded_by' => Auth::id(),
                'is_active' => true,
            ]);

            $templateId = $newTemplate->id;
        }

        $project = Project::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'requirements' => $validated['requirements'] ?? null,
            'budget' => 0,
            'estimated_duration' => 0,
            'target_end_date' => $validated['target_end_date'],
            'bidding_deadline' => $validated['bidding_deadline'] ?? null,
            'template_id' => $templateId,
            'status' => $validated['action'],
            'po_id' => Auth::id(),
        ]);

        AuditLog::log(
            "Membuat proyek baru: '{$project->title}' dengan status: {$project->status}",
            Project::class,
            $project->id,
            $project->toArray()
        );

        if ($project->status === 'open_bidding') {
            // Beritahu semua PM yang ada bahwa ada bidding baru
            $pms = User::where('role', 'pm')->get();
            foreach ($pms as $pm) {
                Notification::send(
                    $pm->id,
                    'Bidding Proyek Baru Dibuka',
                    "PO {$project->po->name} telah membuka bidding untuk proyek '{$project->title}'.",
                    'info',
                    route('projects.show', $project)
                );
            }
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyek berhasil dibuat dengan status: ' . $project->statusBadge()['text']);
    }

    public function edit(Project $project)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && ($project->po_id !== $user->id || !$user->isPO())) {
            abort(403, 'Akses ditolak: Hanya Project Owner pemilik proyek atau Super Admin yang dapat mengakses halaman ini.');
        }

        if ($project->status !== 'draft') {
            return redirect()->route('projects.show', $project)
                ->with('error', 'Hanya proyek berstatus draf yang dapat diedit.');
        }

        $templates = DocumentTemplate::where('type', 'proposal')
            ->where('is_active', true)
            ->get(['id', 'name', 'original_name'])
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'original_name' => $t->original_name,
            ])
            ->values()
            ->all();

        $project->load('template');

        return Inertia::render('Projects/Edit', [
            'project' => [
                'id' => $project->id,
                'title' => $project->title,
                'description' => $project->description,
                'requirements' => $project->requirements ?? '',
                'target_end_date' => $project->target_end_date?->format('Y-m-d') ?? '',
                'bidding_deadline' => $project->bidding_deadline?->format('Y-m-d\TH:i') ?? '',
                'template_id' => $project->template_id ? (string) $project->template_id : '',
                'template' => $project->template ? [
                    'id' => $project->template->id,
                    'name' => $project->template->name,
                    'original_name' => $project->template->original_name,
                ] : null,
            ],
            'templates' => $templates,
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && ($project->po_id !== $user->id || !$user->isPO())) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah proyek ini.');
        }

        if ($project->status !== 'draft') {
            return redirect()->route('projects.show', $project)
                ->with('error', 'Hanya proyek berstatus draf yang dapat diubah.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'requirements' => 'nullable|string',
            'target_end_date' => 'required|date|after:today',
            'bidding_deadline' => 'nullable|date',
            'template_id' => 'nullable|exists:document_templates,id',
            'proposal_template_file' => 'nullable|file|mimes:pdf,doc,docx|max:20480',
            'action' => 'required|in:draft,open_bidding',
        ]);

        $templateId = $validated['template_id'] ?? $project->template_id;

        // Jika PO mengunggah file template proposal baru
        if ($request->hasFile('proposal_template_file')) {
            $file = $request->file('proposal_template_file');
            $storedPath = $file->store('templates', 'public');

            $newTemplate = DocumentTemplate::create([
                'name' => 'Template Proposal: ' . $validated['title'],
                'description' => 'Template proposal resmi yang diunggah oleh PO ' . Auth::user()->name . ' untuk proyek ini.',
                'type' => 'proposal',
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'uploaded_by' => Auth::id(),
                'is_active' => true,
            ]);

            $templateId = $newTemplate->id;
        }

        $oldStatus = $project->status;
        $newStatus = $validated['action'];

        $project->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'requirements' => $validated['requirements'] ?? null,
            'target_end_date' => $validated['target_end_date'],
            'bidding_deadline' => $validated['bidding_deadline'] ?? null,
            'template_id' => $templateId,
            'status' => $newStatus,
        ]);

        AuditLog::log(
            "Memperbarui draf proyek: '{$project->title}' dengan status: {$project->status}",
            Project::class,
            $project->id,
            $project->toArray()
        );

        if ($oldStatus !== 'open_bidding' && $newStatus === 'open_bidding') {
            // Beritahu semua PM yang ada bahwa bidding baru dibuka
            $pms = User::where('role', 'pm')->get();
            foreach ($pms as $pm) {
                Notification::send(
                    $pm->id,
                    'Bidding Proyek Baru Dibuka',
                    "PO {$project->po->name} telah membuka bidding untuk proyek '{$project->title}'.",
                    'info',
                    route('projects.show', $project)
                );
            }
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Draf proyek berhasil diperbarui' . ($newStatus === 'open_bidding' ? ' dan langsung dibuka untuk bidding!' : '.'));
    }

    public function show(Project $project)
    {
        $user = Auth::user();
        $isPrivileged = $user->isSuperAdmin() || $user->id === $project->po_id;
        $isInvolved = $isPrivileged || $project->isMemberOrPm($user->id);
        $hasSubmittedProposal = $project->proposals()->where('pm_id', $user->id)->exists();

        if ($project->status === 'draft' && !$isPrivileged) {
            abort(403, 'Akses ditolak: Draf proyek hanya dapat diakses oleh Product Owner atau Super Admin.');
        }

        if ($project->status !== 'open_bidding' && !$isInvolved && !$hasSubmittedProposal) {
            abort(403, 'Akses ditolak: Hanya pihak yang terlibat secara aktif dalam proyek ini yang dapat melihat detail proyek.');
        }

        // Load relasi sesuai keterlibatan user
        $project->load([
            'po',
            'pm',
            'template',
        ]);

        if ($isInvolved) {
            $project->load([
                'milestones.tasks.assignee',
                'tasks.assignee',
                'teamMembers.user',
                'changeRequests.requester',
                'changeRequests.reviewer',
                'budgetHistories.creator',
                'comments.user',
                'scheduleVersions.creator',
                'documents.uploader',
                'approvals.reviewer',
            ]);
        }

        // Proposal PRIVAT:
        // Jika PO atau Superadmin: lihat semua proposal
        // Selain itu (PM, Tim, User): hanya lihat proposal miliknya sendiri jika pernah mengajukan
        $proposalsQuery = $project->proposals()->with(['pm', 'latestDocument', 'latestApproval', 'latestReview', 'documents']);
        if (!$isPrivileged) {
            $proposalsQuery->where('pm_id', $user->id);
        }
        $proposals = $proposalsQuery->get();

        // Template dokumen default untuk referensi unduhan
        $charterTemplate = DocumentTemplate::where('type', 'charter')->where('is_active', true)->first();
        $kontrakTemplate = $isInvolved ? DocumentTemplate::where('type', 'kontrak')->where('is_active', true)->first() : null;
        $bastTemplate = $isInvolved ? DocumentTemplate::where('type', 'bast')->where('is_active', true)->first() : null;
        $allProposalTpls = $isPrivileged
            ? DocumentTemplate::where('type', 'proposal')->where('is_active', true)->get()
            : collect();

        // Daftar calon anggota tim untuk dropdown invite (hanya untuk PM / Super Admin)
        $availableUsersForTeam = ($user->id === $project->pm_id || $user->isSuperAdmin())
            ? User::getAvailableForTeam($project)->map(fn ($au) => [
                'id' => $au->id,
                'name' => $au->name,
                'email' => $au->email,
                'role_label' => $au->roleLabel(),
            ])->values()->all()
            : [];

        $overallProgress = $isInvolved ? (float) $project->calculateOverallProgress() : 0.0;
        $isBiddingOpen = $project->status === 'open_bidding';
        $isProjectMemberOrPm = $project->isMemberOrPm($user->id);
        $showFullTabs = $isInvolved && (!$isBiddingOpen || $isPrivileged);

        $formatProposal = function ($prop) {
            $milestonesData = collect($prop->milestones_data ?? [])->map(fn ($ms) => [
                'title' => $ms['title'] ?? '',
                'description' => $ms['description'] ?? null,
                'start_date' => $ms['start_date'] ?? null,
                'end_date' => $ms['end_date'] ?? null,
                'date_range_label' => (!empty($ms['start_date']) && !empty($ms['end_date']))
                    ? Carbon::parse($ms['start_date'])->translatedFormat('d M') . ' s/d ' . Carbon::parse($ms['end_date'])->translatedFormat('d M Y')
                    : '-',
            ])->values()->all();

            return [
                'id' => $prop->id,
                'pm_id' => $prop->pm_id,
                'pm_name' => $prop->pm?->name ?? '-',
                'pm_email' => $prop->pm?->email ?? '-',
                'status' => $prop->status,
                'score' => $prop->score,
                'offered_budget' => (float) $prop->offered_budget,
                'offered_duration' => (int) $prop->offered_duration,
                'team_size' => (int) $prop->team_size,
                'notes' => $prop->notes,
                'po_notes' => $prop->poReviewNotes(),
                'created_at_label' => $prop->created_at?->translatedFormat('d M Y, H:i'),
                'latest_document_version' => $prop->latestDocument?->version ?? 1,
                'documents' => $prop->documents->map(fn ($d) => [
                    'id' => $d->id,
                    'document_type' => $d->document_type,
                    'version' => $d->version,
                    'original_name' => $d->original_name,
                ])->values()->all(),
                'milestones_data' => $milestonesData,
            ];
        };

        $serializedProposals = $proposals->map($formatProposal)->values()->all();
        $myProposal = $proposals->firstWhere('pm_id', $user->id);
        $serializedMyProposal = $myProposal ? $formatProposal($myProposal) : null;

        $projDaysLeft = $project->target_end_date
            ? (int) now()->startOfDay()->diffInDays($project->target_end_date->copy()->startOfDay(), false)
            : null;
        $maxDaysUntilTarget = $project->target_end_date
            ? max(1, (int) now()->startOfDay()->diffInDays($project->target_end_date->copy()->startOfDay(), false))
            : null;

        $headerAction = ($project->status !== 'open_bidding' && $isInvolved)
            ? $project->smartAction($user)
            : null;

        $activeDocSection = 'bast';
        if (in_array($project->status, ['draft', 'open_bidding', 'closed'])) {
            $activeDocSection = 'proposal';
        } elseif (in_array($project->status, ['awarded', 'planning']) || ($project->charterApproval?->status !== 'approved' && $project->status === 'on_going')) {
            $activeDocSection = 'charter';
        } elseif ($project->status === 'on_going' && $overallProgress < 100) {
            $activeDocSection = 'kontrak';
        }

        $activeBaseline = $isInvolved ? $project->activeBaseline() : null;
        $scheduleVersions = $isInvolved
            ? $project->scheduleVersions->sortByDesc('version')->values()->map(function ($sv) {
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
            })->all()
            : [];

        $changeRequests = $isInvolved
            ? $project->changeRequests->map(function ($cr) {
                $assigneeName = null;
                if (!empty($cr->new_value['assigned_to'])) {
                    $assigneeName = User::find($cr->new_value['assigned_to'])?->name;
                }
                $milestoneChanges = collect($cr->new_value['milestone_changes'] ?? [])->map(fn ($mc) => [
                    'title' => $mc['title'] ?? 'Milestone',
                    'old_range' => (!empty($mc['old_start_date']) && !empty($mc['old_end_date']))
                        ? Carbon::parse($mc['old_start_date'])->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($mc['old_end_date'])->translatedFormat('d M Y')
                        : '-',
                    'new_range' => (!empty($mc['start_date']) && !empty($mc['end_date']))
                        ? Carbon::parse($mc['start_date'])->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($mc['end_date'])->translatedFormat('d M Y')
                        : '-',
                ])->values()->all();

                return [
                    'id' => $cr->id,
                    'type' => $cr->type,
                    'status' => $cr->status,
                    'reason' => $cr->reason,
                    'change_kind' => $cr->change_kind,
                    'amount' => (float) $cr->amount,
                    'old_value' => $cr->old_value,
                    'new_value' => $cr->new_value,
                    'old_budget' => (float) ($cr->old_value['budget'] ?? 0),
                    'new_budget' => (float) ($cr->new_value['budget'] ?? 0),
                    'target_type' => $cr->new_value['target_type'] ?? null,
                    'target_title' => $cr->old_value['title'] ?? ($cr->new_value['title'] ?? '-'),
                    'target_action' => $cr->new_value['target_action'] ?? 'edit',
                    'target_new_title' => $cr->new_value['title'] ?? '-',
                    'target_range' => (!empty($cr->new_value['start_date']) && !empty($cr->new_value['end_date']))
                        ? Carbon::parse($cr->new_value['start_date'])->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($cr->new_value['end_date'])->translatedFormat('d M Y')
                        : '-',
                    'target_assignee_name' => $assigneeName,
                    'target_description' => $cr->new_value['description'] ?? null,
                    'milestone_changes' => $milestoneChanges,
                    'old_duration' => (int) ($cr->old_value['estimated_duration'] ?? 0),
                    'new_duration' => (int) ($cr->new_value['estimated_duration'] ?? 0),
                    'old_target_end_label' => !empty($cr->old_value['target_end_date'])
                        ? Carbon::parse($cr->old_value['target_end_date'])->translatedFormat('d M Y')
                        : '-',
                    'new_target_end_label' => !empty($cr->new_value['target_end_date'])
                        ? Carbon::parse($cr->new_value['target_end_date'])->translatedFormat('d M Y')
                        : '-',
                    'description_note' => $cr->new_value['description'] ?? null,
                    'impact_note' => $cr->new_value['impact'] ?? null,
                    'requester_name' => $cr->requester?->name ?? '-',
                    'created_at_label' => $cr->created_at?->translatedFormat('d M Y, H:i'),
                    'attachment_url' => $cr->attachment_url,
                    'review_notes' => $cr->review_notes,
                ];
            })->values()->all()
            : [];

        $formatApproval = fn ($app) => $app ? [
            'status' => $app->status,
            'status_badge' => $app->statusBadge(),
            'notes' => $app->notes,
            'reviewer_name' => $app->reviewer?->name,
            'reviewed_at_label' => $app->reviewed_at?->translatedFormat('d M Y, H:i'),
        ] : null;

        $formatDoc = fn ($doc) => $doc ? [
            'id' => $doc->id,
            'version' => $doc->version,
            'original_name' => $doc->original_name,
            'created_at_label' => $doc->created_at?->translatedFormat('d M Y, H:i'),
        ] : null;

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => $project->id,
                'title' => $project->title,
                'description' => $project->description,
                'requirements' => $project->requirements,
                'status' => $project->status,
                'status_badge' => $project->statusBadge(),
                'budget' => (float) $project->budget,
                'estimated_duration' => (int) $project->estimated_duration,
                'target_end_date' => $project->target_end_date?->format('Y-m-d'),
                'target_end_date_label' => $project->target_end_date?->translatedFormat('d M Y'),
                'days_left' => $projDaysLeft,
                'max_days_until_target' => $maxDaysUntilTarget,
                'bidding_deadline_label' => $project->bidding_deadline?->translatedFormat('d M Y, H:i'),
                'is_read_only' => $project->isReadOnly(),
                'is_recruiting_team' => $isInvolved ? $project->isRecruitingTeam() : false,
                'is_team_full' => $isInvolved ? $project->isTeamFull() : false,
                'max_team_size' => $isInvolved ? $project->maxTeamSize() : null,
                'accepted_team_count' => $isInvolved ? $project->acceptedTeamCount() : 0,
                'pending_invite_count' => $isInvolved ? $project->pendingInviteCount() : 0,
                'overall_progress' => $overallProgress,
                'po' => [
                    'id' => $project->po?->id,
                    'name' => $project->po?->name ?? '-',
                    'email' => $project->po?->email ?? '-',
                ],
                'pm' => ($isInvolved && $project->pm) ? [
                    'id' => $project->pm->id,
                    'name' => $project->pm->name,
                    'email' => $project->pm->email,
                ] : null,
                'template' => $project->template ? [
                    'id' => $project->template->id,
                    'name' => $project->template->name,
                    'original_name' => $project->template->original_name,
                ] : null,
                'charter_approval' => $isInvolved ? $formatApproval($project->charterApproval) : null,
                'latest_charter_document' => $isInvolved ? $formatDoc($project->latestCharterDocument) : null,
                'charter_documents' => $isInvolved ? $project->charterDocuments->map($formatDoc)->values()->all() : [],
                'bast_approval' => $isInvolved ? $formatApproval($project->bastApproval) : null,
                'latest_bast_document' => $isInvolved ? $formatDoc($project->latestBastDocument) : null,
                'bast_documents' => $isInvolved ? $project->bastDocuments->map($formatDoc)->values()->all() : [],
                'team_members' => $isInvolved ? $project->teamMembers
                    ->whereIn('status', ['accepted', 'invited'])
                    ->map(fn ($tm) => [
                        'id' => $tm->id,
                        'user_id' => $tm->user_id,
                        'user_name' => $tm->user?->name ?? '-',
                        'user_email' => $tm->user?->email ?? '-',
                        'role_in_project' => $tm->role_in_project,
                        'status' => $tm->status,
                        'contract_url' => $tm->contract_url,
                    ])->values()->all() : [],
                'milestones' => $isInvolved ? $project->milestones->map(fn ($ms) => [
                    'id' => $ms->id,
                    'title' => $ms->title,
                    'start_date' => $ms->start_date?->format('Y-m-d') ?? '',
                    'end_date' => $ms->end_date?->format('Y-m-d') ?? '',
                    'start_date_label' => $ms->start_date?->translatedFormat('d M Y') ?? '-',
                    'end_date_label' => $ms->end_date?->translatedFormat('d M Y') ?? '-',
                    'end_date_full_label' => $ms->end_date?->translatedFormat('d F Y') ?? '-',
                    'tasks_count' => $ms->tasks->count(),
                    'progress' => (float) $ms->calculateProgress(),
                ])->values()->all() : [],
                'comments' => $isInvolved ? $project->comments->map(fn ($c) => [
                    'id' => $c->id,
                    'user_name' => $c->user?->name ?? '-',
                    'user_role_label' => $c->user?->roleLabel() ?? '-',
                    'body' => $c->body,
                    'created_at_human' => $c->created_at?->diffForHumans(),
                    'attachment_url' => $c->attachment_url,
                    'attachment_name' => $c->attachment_name,
                ])->values()->all() : [],
            ],
            'proposals' => $serializedProposals,
            'myProposal' => $serializedMyProposal,
            'changeRequests' => $changeRequests,
            'scheduleVersions' => $scheduleVersions,
            'activeBaselineLabel' => $activeBaseline?->label,
            'activeDocSection' => $activeDocSection,
            'headerAction' => $headerAction,
            'charterTemplate' => $charterTemplate ? ['id' => $charterTemplate->id, 'name' => $charterTemplate->name] : null,
            'kontrakTemplate' => $kontrakTemplate ? ['id' => $kontrakTemplate->id, 'name' => $kontrakTemplate->name] : null,
            'bastTemplate' => $bastTemplate ? ['id' => $bastTemplate->id, 'name' => $bastTemplate->name] : null,
            'allProposalTemplates' => $allProposalTpls->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'original_name' => $t->original_name,
            ])->values()->all(),
            'availableUsersForTeam' => $availableUsersForTeam,
            'permissions' => [
                'is_privileged' => $isPrivileged,
                'is_involved' => $isInvolved,
                'is_member_or_pm' => $isProjectMemberOrPm,
                'show_full_tabs' => $showFullTabs,
                'is_pm' => $user->id === $project->pm_id,
                'is_po' => $user->isPO(),
                'is_superadmin' => $user->isSuperAdmin(),
                'can_submit_bidding' => $user->canSubmitBidding($project),
                'can_delete_project' => $user->isSuperAdmin() || ($user->isPO() && $user->id === $project->po_id),
            ],
        ]);
    }

    public function openBidding(Project $project)
    {
        if (Auth::id() !== $project->po_id && !Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        $project->update(['status' => 'open_bidding']);

        AuditLog::log("Membuka bidding untuk proyek: {$project->title}", Project::class, $project->id);

        $pms = User::where('role', 'pm')->get();
        foreach ($pms as $pm) {
            Notification::send(
                $pm->id,
                'Bidding Proyek Dibuka',
                "Bidding untuk proyek '{$project->title}' telah resmi dibuka.",
                'info',
                route('projects.show', $project)
            );
        }

        return back()->with('success', 'Bidding proyek berhasil dibuka!');
    }

    public function closeBidding(Project $project)
    {
        if (Auth::id() !== $project->po_id && !Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        $project->update(['status' => 'closed']);
        AuditLog::log("Menutup bidding proyek: {$project->title}", Project::class, $project->id);

        return back()->with('info', 'Bidding proyek telah ditutup untuk pengajuan proposal baru.');
    }

    /**
     * PO Memilih PM Pemenang dari proposal
     */
    public function award(Request $request, Project $project)
    {
        if (Auth::id() !== $project->po_id && !Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'proposal_id' => 'required|exists:proposals,id',
        ]);

        $winningProposal = Proposal::where('project_id', $project->id)->findOrFail($validated['proposal_id']);

        // Update pemenang & otomatis setujui proposal bila belum di-approve sebelumnya
        $winningProposal->update(['status' => 'accepted']);
        if ($winningProposal->latestApproval?->status !== 'approved') {
            $this->approvalService->review(
                $winningProposal,
                'proposal',
                'approved',
                Auth::id(),
                'Proposal disetujui otomatis saat penetapan PM pemenang.'
            );
        }

        $projectUpdateData = [
            'pm_id' => $winningProposal->pm_id,
            'status' => 'on_going',
        ];
        if (!empty($winningProposal->offered_budget) && $winningProposal->offered_budget > 0) {
            $projectUpdateData['budget'] = $winningProposal->offered_budget;
        }
        if (!empty($winningProposal->offered_duration) && $winningProposal->offered_duration > 0) {
            $projectUpdateData['estimated_duration'] = $winningProposal->offered_duration;
        }
        $project->update($projectUpdateData);

        // Upgrade user pemenang bidding menjadi Project Manager (role 'pm')
        $winnerUser = $winningProposal->pm;
        if ($winnerUser && in_array($winnerUser->role, ['user', 'tim'])) {
            $winnerUser->update(['role' => 'pm']);
        }

        // Adopsi rancangan milestone yang diajukan PM saat bidding ke jadwal resmi proyek
        if (!empty($winningProposal->milestones_data) && is_array($winningProposal->milestones_data)) {
            if ($project->milestones()->count() === 0) {
                foreach ($winningProposal->milestones_data as $idx => $m) {
                    \App\Models\Milestone::create([
                        'project_id' => $project->id,
                        'title' => $m['title'],
                        'description' => $m['description'] ?? null,
                        'start_date' => $m['start_date'],
                        'end_date' => $m['end_date'],
                        'order' => $idx + 1,
                        'progress' => 0,
                    ]);
                }

                $project->sortMilestonesChronologically();

                // Auto-create Baseline V1 setelah milestone diadopsi
                $this->createAutoBaselineV1($project, $winnerUser);
            }
        }

        // Adopsi & otomatis setujui dokumen Project Charter yang diunggah saat bidding
        $proposalCharter = $winningProposal->documents()->where('document_type', 'charter')->latest('version')->first();
        if ($proposalCharter && $project->charterDocuments()->count() === 0) {
            \App\Models\DocumentVersion::create([
                'documentable_type' => \App\Models\Project::class,
                'documentable_id' => $project->id,
                'document_type' => 'charter',
                'version' => 1,
                'file_path' => $proposalCharter->file_path,
                'original_name' => $proposalCharter->original_name,
                'mime_type' => $proposalCharter->mime_type,
                'file_size' => $proposalCharter->file_size,
                'uploaded_by' => $winningProposal->pm_id,
            ]);
        }

        if (($proposalCharter || $project->charterDocuments()->exists()) && $project->charterApproval?->status !== 'approved') {
            $this->approvalService->review(
                $project,
                'charter',
                'approved',
                Auth::id(),
                'Project Charter disetujui otomatis bersama penetapan PM pemenang.'
            );
        }

        // Proposal lainnya ditolak
        Proposal::where('project_id', $project->id)
            ->where('id', '!=', $winningProposal->id)
            ->update(['status' => 'rejected']);

        // Notifikasi ke PM Pemenang
        Notification::send(
            $winningProposal->pm_id,
            'Selamat! Proposal Anda Diterima (Pemenang Bidding)',
            "Selamat! Anda terpilih sebagai Project Manager untuk proyek '{$project->title}'. Seluruh berkas terlampir (Proposal, Project Charter, dan Baseline V1) telah disetujui otomatis. Silakan lanjut membentuk tim dan menjalankan proyek.",
            'success',
            route('projects.show', $project)
        );

        // Notifikasi ke PM lainnya yang tidak terpilih
        $otherProposals = Proposal::where('project_id', $project->id)
            ->where('id', '!=', $winningProposal->id)
            ->get();

        foreach ($otherProposals as $op) {
            Notification::send(
                $op->pm_id,
                'Hasil Seleksi Bidding Proyek',
                "Terima kasih atas partisipasi Anda pada proyek '{$project->title}'. Saat ini PO telah memilih proposal lain sebagai pemenang.",
                'info',
                route('projects.show', $project)
            );
        }

        AuditLog::log(
            "Memilih PM Pemenang: {$winningProposal->pm->name} untuk proyek: {$project->title}",
            Project::class,
            $project->id,
            ['pm_id' => $winningProposal->pm_id, 'proposal_id' => $winningProposal->id]
        );

        return back()->with('success', "PM {$winningProposal->pm->name} berhasil dipilih sebagai pemenang! Seluruh berkas lampiran (Proposal, Project Charter, dan Baseline V1) telah disetujui otomatis.");
    }

    /**
     * PO mengunggah atau mengganti template proposal untuk proyek
     */
    public function updateTemplate(Request $request, Project $project)
    {
        if (Auth::id() !== $project->po_id && !Auth::user()->isSuperAdmin()) {
            abort(403, 'Hanya Product Owner proyek ini yang dapat mengatur template proposal.');
        }

        $request->validate([
            'proposal_template_file' => 'nullable|file|mimes:pdf,doc,docx|max:20480',
            'template_id' => 'nullable|exists:document_templates,id',
        ]);

        if ($request->hasFile('proposal_template_file')) {
            $file = $request->file('proposal_template_file');
            $storedPath = $file->store('templates', 'public');

            $newTemplate = DocumentTemplate::create([
                'name' => 'Template Proposal: ' . $project->title,
                'description' => 'Template proposal resmi yang diunggah oleh PO ' . Auth::user()->name . ' untuk proyek ini.',
                'type' => 'proposal',
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'uploaded_by' => Auth::id(),
                'is_active' => true,
            ]);

            $project->update(['template_id' => $newTemplate->id]);

            AuditLog::log("PO {$project->po->name} mengunggah template proposal baru untuk proyek: {$project->title}", Project::class, $project->id);

            return back()->with('success', 'File template proposal proyek berhasil diperbarui!');
        } elseif ($request->filled('template_id')) {
            $project->update(['template_id' => $request->template_id]);
            return back()->with('success', 'Template proposal proyek berhasil dihubungkan!');
        }

        return back()->with('error', 'Silakan pilih file atau template dokumen.');
    }

    /**
     * Hapus proyek (Soft Delete) - Super Admin atau Project Owner pemilik proyek
     */
    public function destroy(Project $project)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && (!$user->isPO() || $project->po_id !== $user->id)) {
            abort(403, 'Akses ditolak: Hanya Project Owner pemilik proyek atau Super Admin yang berhak menghapus proyek.');
        }

        $title = $project->title;
        $projectId = $project->id;
        $pmUser = $project->pm;
        $teamMembers = $project->teamMembers()->get();

        $project->delete();

        // Kembalikan peran PM dan anggota tim ke 'user' jika tidak lagi memiliki proyek aktif
        $pmUser?->syncDynamicRole();
        foreach ($teamMembers as $member) {
            $member->user?->syncDynamicRole();
        }

        $actor = $user->isSuperAdmin() ? 'Super Admin' : 'Project Owner';
        AuditLog::log("{$actor} menghapus proyek: {$title}", Project::class, $projectId);

        return redirect()->route('projects.index')->with('success', "Proyek '{$title}' berhasil dihapus.");
    }

    /**
     * Auto-create Baseline V1 setelah milestone pertama diadopsi ke proyek.
     * Dipanggil oleh award() setelah milestone dari proposal diadopsi.
     */
    private function createAutoBaselineV1(Project $project, ?User $winnerUser = null): void
    {
        if ($project->hasBaseline() || $project->milestones()->count() === 0) {
            return;
        }

        $winnerName = $winnerUser?->name ?? 'PM';

        $project->createScheduleSnapshot(
            'Baseline V1 (Otomatis)',
            "Baseline awal dikunci otomatis saat proposal & rancangan milestone dari {$winnerName} disetujui PO.",
            Auth::id(),
            true
        );
    }
}


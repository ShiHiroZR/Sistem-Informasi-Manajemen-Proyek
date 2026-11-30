<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DocumentTemplate;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    public function __construct(
        protected ApprovalService $approvalService
    ) {}
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Project::with(['po', 'pm', 'proposals', 'teamMembers'])->latest();

        // Filter berdasarkan status jika ada
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter pencarian judul
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Restriksi tampilan sesuai role jika diperlukan
        if ($user->isPO()) {
            // PO melihat proyek yang ia buat atau open bidding
            $query->where(function ($q) use ($user) {
                $q->where('po_id', $user->id)
                  ->orWhere('status', 'open_bidding');
            });
        } elseif ($user->isPM()) {
            // PM melihat proyek yang open bidding atau yang ia pegang/ikuti
            $query->where(function ($q) use ($user) {
                $q->where('status', 'open_bidding')
                  ->orWhere('pm_id', $user->id)
                  ->orWhereHas('proposals', function ($p) use ($user) {
                      $p->where('pm_id', $user->id);
                  });
            });
        } elseif ($user->isTim()) {
            // Anggota tim melihat proyek tempat mereka tergabung atau open bidding
            $query->where(function ($q) use ($user) {
                $q->where('status', 'open_bidding')
                  ->orWhereHas('teamMembers', function ($t) use ($user) {
                      $t->where('user_id', $user->id);
                  });
            });
        } elseif ($user->isUser()) {
            // User biasa (Mahasiswa) melihat open bidding, proyek tempat dia submit proposal, atau undangan tim
            $query->where(function ($q) use ($user) {
                $q->where('status', 'open_bidding')
                  ->orWhereHas('proposals', function ($p) use ($user) {
                      $p->where('pm_id', $user->id);
                  })
                  ->orWhereHas('teamMembers', function ($t) use ($user) {
                      $t->where('user_id', $user->id);
                  });
            });
        }

        $projects = $query->paginate(9)->withQueryString();

        return view('projects.index', compact('projects'));
    }

    public function create()
    {
        $templates = DocumentTemplate::where('type', 'proposal')->where('is_active', true)->get();
        return view('projects.create', compact('templates'));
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

        $templates = DocumentTemplate::where('type', 'proposal')->where('is_active', true)->get();
        return view('projects.edit', compact('project', 'templates'));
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

        // Load relasi lengkap
        $project->load([
            'po',
            'pm',
            'template',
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

        // Proposal PRIVAT:
        // Jika PO atau Superadmin: lihat semua proposal
        // Selain itu (PM, Tim, User): hanya lihat proposal miliknya sendiri jika pernah mengajukan
        $proposalsQuery = $project->proposals()->with(['pm', 'latestDocument', 'latestApproval']);
        if (!$user->isPO() && !$user->isSuperAdmin()) {
            $proposalsQuery->where('pm_id', $user->id);
        }
        $proposals = $proposalsQuery->get();

        // Template dokumen default untuk referensi unduhan
        $charterTemplate = DocumentTemplate::where('type', 'charter')->where('is_active', true)->first();
        $kontrakTemplate = DocumentTemplate::where('type', 'kontrak')->where('is_active', true)->first();
        $bastTemplate = DocumentTemplate::where('type', 'bast')->where('is_active', true)->first();

        // Daftar calon anggota tim untuk dropdown invite (hanya user yang available / tidak sedang aktif di proyek lain)
        $availableUsersForTeam = User::getAvailableForTeam($project);

        return view('projects.show', compact(
            'project',
            'proposals',
            'charterTemplate',
            'kontrakTemplate',
            'bastTemplate',
            'availableUsersForTeam'
        ));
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
     * Hapus proyek (Soft Delete) - Super Admin atau Project Owner (khusus draf miliknya)
     */
    public function destroy(Project $project)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin()) {
            if (!$user->isPO() || $project->po_id !== $user->id || $project->status !== 'draft') {
                abort(403, 'Akses ditolak: Hanya Project Owner pemilik draf atau Super Admin yang berhak menghapus proyek.');
            }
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


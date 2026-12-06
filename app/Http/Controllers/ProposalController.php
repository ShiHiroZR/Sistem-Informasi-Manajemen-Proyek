<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Proposal;
use App\Services\ApprovalService;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProposalController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
        protected ApprovalService $approvalService
    ) {}

    /**
     * PM mengirimkan proposal baru untuk suatu proyek
     */
    public function store(Request $request, Project $project)
    {
        $user = Auth::user();

        // Product Owner dan user yang sedang berada dalam proyek aktif (PM / Anggota Tim) tidak dapat mengajukan proposal
        if ($user->isPO()) {
            abort(403, 'Product Owner pemilik proyek tidak dapat mengajukan proposal.');
        }

        if (!$user->canSubmitBidding($project)) {
            abort(403, 'Akses ditolak: Anda sedang terlibat dalam proyek aktif sebagai ' . $user->roleLabel() . ' dan tidak dapat mengajukan bidding.');
        }

        if ($project->status !== 'open_bidding') {
            return back()->with('error', 'Bidding untuk proyek ini tidak sedang dibuka.');
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx|max:20480', // max 20MB
            'charter_file' => 'required|file|mimes:pdf,doc,docx|max:20480',
            'offered_budget' => 'nullable|numeric|min:0',
            'offered_duration' => 'nullable|integer|min:1',
            'team_size' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:1000',
            'milestones' => 'nullable|array',
            'milestones.*.title' => 'required|string|max:255',
            'milestones.*.start_date' => 'required|date',
            'milestones.*.end_date' => 'required|date|after_or_equal:milestones.*.start_date',
            'milestones.*.description' => 'nullable|string',
        ]);

        $cleanedMilestones = [];
        if (!empty($validated['milestones']) && is_array($validated['milestones'])) {
            foreach ($validated['milestones'] as $m) {
                if (!empty($m['title'])) {
                    $cleanedMilestones[] = [
                        'title' => trim($m['title']),
                        'description' => $m['description'] ?? null,
                        'start_date' => $m['start_date'],
                        'end_date' => $m['end_date'],
                    ];
                }
            }
        }

        $offeredDuration = isset($validated['offered_duration']) ? (int) $validated['offered_duration'] : 0;
        if ($offeredDuration <= 0 && !empty($cleanedMilestones)) {
            $minStart = collect($cleanedMilestones)->map(fn ($m) => \Carbon\Carbon::parse($m['start_date'])->startOfDay())->min();
            $maxEnd = collect($cleanedMilestones)->map(fn ($m) => \Carbon\Carbon::parse($m['end_date'])->startOfDay())->max();
            if ($minStart && $maxEnd) {
                $offeredDuration = max(1, (int) $minStart->diffInDays($maxEnd));
            }
        }

        if ($project->target_end_date && $offeredDuration > 0) {
            $maxAllowedDays = max(0, (int) now()->startOfDay()->diffInDays($project->target_end_date->copy()->startOfDay(), false));
            if ($offeredDuration > $maxAllowedDays) {
                return back()->withErrors([
                    'offered_duration' => "Estimasi durasi ({$offeredDuration} hari) melebihi sisa waktu hingga target selesai proyek ({$project->target_end_date->translatedFormat('d M Y')}, maksimal {$maxAllowedDays} hari).",
                ])->withInput();
            }
        }

        $milestoneScheduleError = $project->validateMilestonesWithinSchedule(
            $cleanedMilestones,
            $offeredDuration > 0 ? $offeredDuration : null,
            null,
            false
        );
        if ($milestoneScheduleError) {
            return back()->withErrors(['milestones' => $milestoneScheduleError])->withInput();
        }

        // Simpan / perbarui proposal penawaran
        $proposal = Proposal::updateOrCreate(
            ['project_id' => $project->id, 'pm_id' => $user->id],
            [
                'status' => 'submitted',
                'notes' => $validated['notes'] ?? null,
                'offered_budget' => $validated['offered_budget'] ?? 0,
                'offered_duration' => $offeredDuration,
                'team_size' => $validated['team_size'] ?? 1,
                'milestones_data' => $cleanedMilestones,
            ]
        );

        // Upload dokumen versi proposal
        $doc = $this->documentService->uploadVersion(
            $proposal,
            $request->file('file'),
            'proposal',
            $user->id,
            'proposals'
        );

        // Upload dokumen charter jika disertakan
        if ($request->hasFile('charter_file')) {
            $this->documentService->uploadVersion(
                $proposal,
                $request->file('charter_file'),
                'charter',
                $user->id,
                'charter'
            );
        }

        // Approval workflow record
        $this->approvalService->submitForReview($proposal, 'proposal', $request->notes);

        // Notifikasi ke PO proyek
        Notification::send(
            $project->po_id,
            'Proposal Baru Diterima',
            "PM {$user->name} telah mengirimkan proposal untuk proyek '{$project->title}'.",
            'info',
            route('projects.show', $project)
        );

        AuditLog::log(
            "PM {$user->name} mengirim proposal v{$doc->version} untuk proyek: {$project->title}",
            Proposal::class,
            $proposal->id,
            ['file' => $doc->original_name, 'version' => $doc->version]
        );

        return back()->with('success', 'Proposal berhasil diunggah dan diajukan ke Product Owner!');
    }

    /**
     * PM mengunggah dokumen revisi proposal (versi baru)
     */
    public function uploadRevision(Request $request, Proposal $proposal)
    {
        $user = Auth::user();

        if ($user->id !== $proposal->pm_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        if (!$user->canSubmitBidding($proposal->project)) {
            abort(403, 'Akses ditolak: Anda sedang terlibat dalam proyek aktif dan tidak dapat mengunggah revisi bidding.');
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx|max:20480',
            'notes' => 'nullable|string',
        ]);

        $proposal->update(['status' => 'submitted']);

        $doc = $this->documentService->uploadVersion(
            $proposal,
            $request->file('file'),
            'proposal',
            $user->id,
            'proposals'
        );

        $this->approvalService->submitForReview($proposal, 'proposal', 'Revisi proposal diunggah: ' . $request->notes);

        Notification::send(
            $proposal->project->po_id,
            'Revisi Proposal Masuk',
            "PM {$user->name} telah mengunggah revisi proposal (v{$doc->version}) untuk proyek '{$proposal->project->title}'.",
            'info',
            route('projects.show', $proposal->project)
        );

        AuditLog::log(
            "PM {$user->name} mengunggah revisi proposal v{$doc->version} untuk proyek: {$proposal->project->title}",
            Proposal::class,
            $proposal->id,
            ['file' => $doc->original_name, 'version' => $doc->version]
        );

        return back()->with('success', "Revisi proposal (Versi {$doc->version}) berhasil diunggah!");
    }

    /**
     * PO me-review proposal (berikan skor, catatan, status: accepted/revision/rejected)
     */
    public function review(Request $request, Proposal $proposal)
    {
        $user = Auth::user();

        if ($user->id !== $proposal->project->po_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya PO pemilik proyek yang dapat mereview proposal.');
        }

        $validated = $request->validate([
            'score' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:submitted,revision,rejected,accepted',
        ]);

        $proposal->update([
            'score' => $validated['score'] ?? $proposal->score,
            'status' => $validated['status'],
        ]);

        $this->approvalService->review(
            $proposal,
            'proposal',
            $validated['status'] === 'accepted' ? 'approved' : ($validated['status'] === 'revision' ? 'revision' : 'rejected'),
            $user->id,
            $validated['notes']
        );

        // Notifikasi ke PM
        $statusMsg = match ($validated['status']) {
            'accepted' => 'Proposal Anda telah disetujui oleh PO.',
            'revision' => 'PO meminta Anda melakukan revisi proposal: ' . $validated['notes'],
            'rejected' => 'Proposal Anda ditolak oleh PO.',
            default => 'Proposal Anda telah dinilai oleh PO.',
        };

        Notification::send(
            $proposal->pm_id,
            'Hasil Review Proposal',
            "Proyek '{$proposal->project->title}': {$statusMsg}",
            $validated['status'] === 'accepted' ? 'success' : ($validated['status'] === 'revision' ? 'warning' : 'info'),
            route('projects.show', $proposal->project)
        );

        return back()->with('success', 'Review dan skor proposal berhasil disimpan.');
    }
}


<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Project;
use App\Services\ApprovalService;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CharterController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
        protected ApprovalService $approvalService
    ) {}

    /**
     * PM mengunggah file Project Charter (versi 1 atau revisi)
     */
    public function store(Request $request, Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Project Manager proyek ini yang dapat mengunggah Project Charter.');
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx|max:20480',
            'notes' => 'nullable|string',
        ]);

        $doc = $this->documentService->uploadVersion(
            $project,
            $request->file('file'),
            'charter',
            $user->id,
            'charters'
        );

        $this->approvalService->submitForReview(
            $project,
            'charter',
            $request->notes ?? "Pengajuan Project Charter Versi {$doc->version}"
        );

        // Jika status masih awarded, pindah ke planning
        if ($project->status === 'awarded') {
            $project->update(['status' => 'planning']);
        }

        Notification::send(
            $project->po_id,
            'Pengajuan Project Charter',
            "PM {$user->name} telah mengunggah Project Charter (v{$doc->version}) untuk proyek '{$project->title}'. Menunggu persetujuan Anda.",
            'info',
            route('projects.show', $project)
        );

        AuditLog::log(
            "PM {$user->name} mengunggah Project Charter v{$doc->version} untuk proyek: {$project->title}",
            Project::class,
            $project->id,
            ['file' => $doc->original_name, 'version' => $doc->version]
        );

        return back()->with('success', "Project Charter (Versi {$doc->version}) berhasil diunggah dan diajukan ke PO!");
    }

    /**
     * PO menyetujui atau meminta revisi Project Charter
     */
    public function review(Request $request, Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->po_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya PO pemilik proyek yang dapat mereview Charter.');
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,revision,rejected',
            'notes' => 'nullable|string',
        ]);

        $this->approvalService->review(
            $project,
            'charter',
            $validated['status'],
            $user->id,
            $validated['notes']
        );

        if ($validated['status'] === 'approved') {
            // Jika charter disetujui, proyek resmi lanjut ke on_going (atau planning jika jadwal belum ada)
            if (in_array($project->status, ['awarded', 'planning'])) {
                $project->update(['status' => 'on_going']);
            }

            Notification::send(
                $project->pm_id,
                'Project Charter Disetujui!',
                "Selamat! Project Charter untuk proyek '{$project->title}' telah disetujui oleh PO {$user->name}. Proyek sekarang resmi berstatus On Going.",
                'success',
                route('projects.show', $project)
            );
        } else {
            Notification::send(
                $project->pm_id,
                'Catatan Review Project Charter',
                "PO {$user->name} memberikan catatan pada Project Charter: {$validated['notes']}",
                'warning',
                route('projects.show', $project)
            );
        }

        return back()->with('success', 'Keputusan review Project Charter berhasil disimpan.');
    }
}


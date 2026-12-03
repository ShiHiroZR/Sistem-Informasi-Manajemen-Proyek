<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Project;
use App\Services\ApprovalService;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BastController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
        protected ApprovalService $approvalService
    ) {}

    /**
     * PM mengunggah dokumen BAST (PDF/DOCX) dan mengajukan penyelesaian proyek
     */
    public function uploadBast(Request $request, Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Project Manager yang dapat mengunggah BAST.');
        }

        // BAST hanya dapat diajukan jika progres pengerjaan proyek benar-benar telah 100% tuntas
        if ($project->calculateOverallProgress() < 100) {
            return back()->with('error', 'Akses ditolak: Pengajuan Berita Acara Serah Terima (BAST) dan penyelesaian proyek hanya dapat dilakukan setelah seluruh progres pengerjaan proyek mencapai 100% tuntas.');
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx|max:20480',
            'notes' => 'nullable|string',
        ]);

        $doc = $this->documentService->uploadVersion(
            $project,
            $request->file('file'),
            'bast',
            $user->id,
            'bast'
        );

        $this->approvalService->submitForReview(
            $project,
            'bast',
            $request->notes ?? "Pengajuan Berita Acara Serah Terima (BAST) Versi {$doc->version}"
        );

        // Ubah status proyek menjadi handover
        $project->update(['status' => 'handover']);

        Notification::send(
            $project->po_id,
            'Pengajuan BAST & Penyelesaian Proyek',
            "PM {$user->name} telah mengunggah dokumen BAST (v{$doc->version}) untuk proyek '{$project->title}'. Silakan lakukan review serah terima.",
            'warning',
            route('projects.show', $project)
        );

        AuditLog::log(
            "PM {$user->name} mengunggah BAST v{$doc->version} untuk proyek: {$project->title}",
            Project::class,
            $project->id,
            ['file' => $doc->original_name, 'version' => $doc->version]
        );

        return back()->with('success', "Dokumen BAST (Versi {$doc->version}) berhasil diunggah! Status proyek kini: Handover.");
    }

    /**
     * PO me-review BAST (setujui atau minta revisi)
     * Jika disetujui, proyek resmi menjadi Selesai (arsip read-only)
     */
    public function reviewBast(Request $request, Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->po_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Product Owner yang berhak menyetujui BAST.');
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,revision,rejected',
            'notes' => 'nullable|string',
            'signed_file' => 'nullable|required_if:status,approved|file|mimes:pdf,doc,docx|max:20480',
        ], [
            'signed_file.required_if' => 'Harap unggah dokumen BAST yang sudah ditandatangani oleh PO sebelum menyetujui BAST.',
        ]);

        if ($validated['status'] === 'approved' && $request->hasFile('signed_file')) {
            $signedBastDoc = $this->documentService->uploadVersion(
                $project,
                $request->file('signed_file'),
                'bast',
                $user->id,
                'bast'
            );
        }

        $this->approvalService->review(
            $project,
            'bast',
            $validated['status'],
            $user->id,
            $validated['notes'] ?? null
        );

        if ($validated['status'] === 'approved') {
            // Pastikan seluruh task & milestone tercatat tuntas 100% saat proyek diarsipkan
            $project->tasks()->where('status', '!=', 'done')->update([
                'status' => 'done',
                'progress_percent' => 100,
                'completed_at' => now(),
            ]);
            $project->milestones()->update(['progress' => 100]);

            // Proyek resmi dinyatakan Selesai dan menjadi arsip read-only
            $project->update(['status' => 'selesai']);

            // Kembalikan peran PM dan seluruh anggota tim ke 'user' biasa jika tidak memiliki proyek aktif lain
            $project->pm?->syncDynamicRole();
            foreach ($project->teamMembers as $member) {
                $member->user?->syncDynamicRole();
            }

            // Notifikasi ke seluruh stakeholder (PO, PM, Tim)
            Notification::send(
                $project->pm_id,
                'PROYEK RESMI SELESAI & BAST DISETUJUI!',
                "Selamat! PO {$user->name} telah menyetujui BAST untuk proyek '{$project->title}'. Proyek telah resmi selesai dan diarsipkan.",
                'success',
                route('projects.show', $project)
            );

            foreach ($project->teamMembers as $member) {
                Notification::send(
                    $member->user_id,
                    'Proyek Telah Resmi Selesai',
                    "Proyek '{$project->title}' telah selesai dan diserahterimakan ke PO dengan sukses.",
                    'success',
                    route('projects.show', $project)
                );
            }

            AuditLog::log(
                "PO {$user->name} menyetujui BAST. Proyek '{$project->title}' resmi berstatus: SELESAI (Arsip)",
                Project::class,
                $project->id
            );

            return back()->with('success', 'BAST berhasil disetujui! Proyek kini resmi berstatus SELESAI dan menjadi arsip read-only.');
        } else {
            Notification::send(
                $project->pm_id,
                'Catatan Revisi Dokumen BAST',
                "PO {$user->name} meminta revisi pada dokumen BAST: {$validated['notes']}",
                'warning',
                route('projects.show', $project)
            );

            return back()->with('warning', 'Catatan revisi BAST berhasil dikirimkan ke PM.');
        }
    }
}


<?php

namespace App\Http\Controllers;

use App\Models\DocumentVersion;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\TeamMember;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentDownloadController extends Controller
{
    public function download(DocumentVersion $document)
    {
        $user = Auth::user();

        // Cek jika dokumen milik Proposal (PRIVAT)
        if ($document->documentable_type === Proposal::class) {
            $proposal = Proposal::find($document->documentable_id);
            if ($proposal) {
                $isOwner = ($user->id === $proposal->pm_id);
                $isPO = ($user->id === $proposal->project->po_id);
                if (!$isOwner && !$isPO && !$user->isSuperAdmin()) {
                    abort(403, 'Akses ditolak: Proposal ini bersifat privat.');
                }
            }
        } elseif ($document->documentable_type === Project::class) {
            $project = Project::find($document->documentable_id);
            if ($project) {
                if ($user->id !== $project->po_id && !$project->isMemberOrPm($user->id) && !$user->isSuperAdmin()) {
                    abort(403, 'Akses ditolak: Dokumen proyek ini hanya dapat diakses oleh pihak yang terlibat.');
                }
            }
        } elseif ($document->documentable_type === TeamMember::class) {
            $tm = TeamMember::with('project')->find($document->documentable_id);
            if ($tm && $tm->project) {
                $isInvitee = ($user->id === $tm->user_id);
                if (!$isInvitee && $user->id !== $tm->project->po_id && !$tm->project->isMemberOrPm($user->id) && !$user->isSuperAdmin()) {
                    abort(403, 'Akses ditolak: Kontrak kerja ini hanya dapat diakses oleh pihak yang terkait.');
                }
            }
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            return back()->with('error', 'File tidak ditemukan di server penyimpanan.');
        }

        return Storage::disk('public')->download($document->file_path, $document->original_name);
    }
}


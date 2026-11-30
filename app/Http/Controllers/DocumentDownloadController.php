<?php

namespace App\Http\Controllers;

use App\Models\DocumentVersion;
use App\Models\Proposal;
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
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            return back()->with('error', 'File tidak ditemukan di server penyimpanan.');
        }

        return Storage::disk('public')->download($document->file_path, $document->original_name);
    }
}


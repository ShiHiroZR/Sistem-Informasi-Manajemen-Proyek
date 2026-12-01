<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    public function store(Request $request, Project $project)
    {
        $user = Auth::user();
        if ($user->id !== $project->po_id && !$project->isMemberOrPm($user->id) && !$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya pihak yang terlibat dalam proyek ini yang dapat menambahkan diskusi.');
        }

        $request->validate([
            'body' => 'required|string',
            'attachment' => 'nullable|file|max:10240',
        ]);

        $attachmentPath = null;
        $attachmentName = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store('comments/' . $project->id, 'public');
        }

        ProjectComment::create([
            'project_id' => $project->id,
            'user_id' => Auth::id(),
            'body' => $request->body,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        AuditLog::log("Menambahkan komentar pada proyek: {$project->title}", Project::class, $project->id);

        return back()->with('success', 'Komentar/catatan berhasil ditambahkan!');
    }
}


<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DocumentTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class TemplateController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isPO() && !$user->isPM()) {
            abort(403, 'Akses ditolak: Menu template dokumen hanya dapat diakses oleh Project Manager, Product Owner, atau Super Admin.');
        }

        $templates = DocumentTemplate::with('uploader')
            ->latest()
            ->paginate(10)
            ->through(fn ($tpl) => [
                'id' => $tpl->id,
                'name' => $tpl->name,
                'description' => $tpl->description,
                'type' => $tpl->type,
                'type_label' => $tpl->typeLabel(),
                'file_size_kb' => round(($tpl->file_size ?? 0) / 1024, 1),
                'uploaded_by' => $tpl->uploaded_by,
                'uploader_name' => $tpl->uploader?->name ?? 'Sistem',
                'can_delete' => $user->isSuperAdmin() || ($user->isPO() && $tpl->uploaded_by === $user->id),
            ]);

        return Inertia::render('Templates/Index', [
            'templates' => $templates,
            'canUpload' => $user->isSuperAdmin() || $user->isPO(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isPO()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:proposal,charter,kontrak,bast,other',
            'file' => 'required|file|mimes:pdf,doc,docx,xlsx,xls|max:20480',
        ]);

        $file = $request->file('file');
        $storedPath = $file->store('templates', 'public');

        $tpl = DocumentTemplate::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'file_path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => $user->id,
            'is_active' => true,
        ]);

        AuditLog::log("Mengunggah template dokumen baru: {$tpl->name}", DocumentTemplate::class, $tpl->id);

        return back()->with('success', "Template '{$tpl->name}' berhasil diunggah!");
    }

    public function download(DocumentTemplate $template)
    {
        if (!Storage::disk('public')->exists($template->file_path)) {
            return back()->with('error', 'File template tidak ditemukan di storage server.');
        }

        return Storage::disk('public')->download($template->file_path, $template->original_name);
    }

    public function destroy(DocumentTemplate $template)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !($user->isPO() && $template->uploaded_by === $user->id)) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus template ini.');
        }

        $name = $template->name;
        Storage::disk('public')->delete($template->file_path);
        $template->delete();

        AuditLog::log("Menghapus template dokumen: {$name}");

        return back()->with('success', "Template '{$name}' berhasil dihapus.");
    }
}


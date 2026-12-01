<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest('created_at');

        if ($request->filled('search')) {
            $query->where('action', 'like', '%' . $request->search . '%');
        }

        $logs = $query->paginate(20)
            ->withQueryString()
            ->through(fn ($log) => [
                'id' => $log->id,
                'created_at_label' => $log->created_at?->translatedFormat('d M Y, H:i:s'),
                'user_name' => $log->user?->name ?? 'Sistem Otomatis',
                'action' => $log->action,
                'model_label' => class_basename($log->model_type ?? '-') . ' #' . ($log->model_id ?? '-'),
                'ip_address' => $log->ip_address ?? '127.0.0.1',
            ]);

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'search' => $request->input('search', ''),
            ],
        ]);
    }
}


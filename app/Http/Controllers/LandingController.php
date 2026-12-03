<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;

class LandingController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $openProjects = Project::with('po')
            ->where('status', 'open_bidding')
            ->latest()
            ->take(3)
            ->get()
            ->map(function ($project) use ($user) {
                $bidDays = $project->bidding_deadline
                    ? now()->startOfDay()->diffInDays($project->bidding_deadline->copy()->startOfDay(), false)
                    : null;

                return [
                    'id' => $project->id,
                    'title' => $project->title,
                    'description' => $project->description,
                    'bidding_deadline_label' => $project->bidding_deadline?->format('d M Y'),
                    'is_deadline_urgent' => $bidDays !== null && $bidDays >= 0 && $bidDays <= 3,
                    'po_name' => $project->po?->name ?? 'Dosen / Mitra',
                    'target_end_date_label' => $project->target_end_date?->format('d M Y'),
                    'can_submit_bidding' => $user ? $user->canSubmitBidding($project) : false,
                ];
            })
            ->values()
            ->all();

        $stats = [
            'total_projects' => Project::count(),
            'open_bidding' => Project::where('status', 'open_bidding')->count(),
            'on_going' => Project::whereIn('status', ['planning', 'on_going', 'handover'])->count(),
            'completed' => Project::where('status', 'selesai')->count(),
            'total_users' => User::count(),
        ];

        $slideMeta = [
            'slide-1' => [
                'badge' => '01 • Open Bidding',
                'title' => 'Tender Terbuka & Proposal Charter',
            ],
            'slide-2' => [
                'badge' => '02 • Eksekusi WBS',
                'title' => 'Papan Jadwal Tugas & Progres Real-time',
            ],
            'slide-3' => [
                'badge' => '03 • Serah Terima',
                'title' => 'Pengajuan & Pengesahan BAST Final',
            ],
        ];
        $landingDir = public_path('images/landing');
        $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
        $slideFiles = [];
        if (is_dir($landingDir)) {
            foreach (scandir($landingDir) as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExt, true) && is_file($landingDir . DIRECTORY_SEPARATOR . $entry)) {
                    $slideFiles[] = $entry;
                }
            }
            sort($slideFiles, SORT_NATURAL | SORT_FLAG_CASE);
        }
        $heroSlides = collect($slideFiles)->map(function ($filename, $index) use ($slideMeta) {
            $stem = pathinfo($filename, PATHINFO_FILENAME);
            $meta = $slideMeta[$stem] ?? [
                'badge' => 'Pratinjau #' . ($index + 1),
                'title' => Str::headline(str_replace(['-', '_'], ' ', $stem)),
            ];

            return [
                'src' => asset('images/landing/' . $filename),
                'alt' => $meta['title'],
                'badge' => $meta['badge'],
                'title' => $meta['title'],
            ];
        })->values()->all();

        return Inertia::render('Landing', [
            'openProjects' => $openProjects,
            'stats' => $stats,
            'heroSlides' => $heroSlides,
        ]);
    }
}

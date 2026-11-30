<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;

class LandingController extends Controller
{
    public function index()
    {
        $openProjects = Project::with('po')
            ->where('status', 'open_bidding')
            ->latest()
            ->take(3)
            ->get();

        $stats = [
            'total_projects' => Project::count(),
            'open_bidding' => Project::where('status', 'open_bidding')->count(),
            'on_going' => Project::whereIn('status', ['planning', 'on_going', 'handover'])->count(),
            'completed' => Project::where('status', 'selesai')->count(),
            'total_users' => User::count(),
        ];

        return view('landing', compact('openProjects', 'stats'));
    }
}

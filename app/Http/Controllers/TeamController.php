<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\DocumentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TeamController extends Controller
{
    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * PM mengundang anggota tim dan melampirkan kontrak kerja
     */
    public function invite(Request $request, Project $project)
    {
        $user = Auth::user();

        if ($user->id !== $project->pm_id && !$user->isSuperAdmin()) {
            abort(403, 'Hanya Project Manager yang dapat mengundang anggota tim.');
        }

        if ($project->isReadOnly()) {
            abort(403, 'Akses ditolak: Proyek telah selesai dan berstatus read-only.');
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'role_in_project' => 'required|string|max:100',
            'contract_file' => 'required|file|mimes:pdf,doc,docx|max:20480',
        ]);

        $invitedUser = User::findOrFail($validated['user_id']);

        $contractFile = $request->file('contract_file');
        $fileName = 'kontrak_' . $project->id . '_' . $invitedUser->id . '_' . time() . '.' . $contractFile->getClientOriginalExtension();
        $storedPath = $contractFile->storeAs('contracts/' . $project->id, $fileName, 'public');

        $inviteResult = DB::transaction(function () use ($project, $invitedUser, $validated, $storedPath, $contractFile, $user) {
            $lockedProject = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();

            $maxTeamSize = $lockedProject->maxTeamSize();
            $acceptedCount = TeamMember::where('project_id', $lockedProject->id)->where('status', 'accepted')->count();
            if ($maxTeamSize !== null && $acceptedCount >= $maxTeamSize) {
                return [
                    'ok' => false,
                    'message' => "Gagal mengundang {$invitedUser->name}: Kuota anggota tim proyek ini sudah penuh ({$acceptedCount}/{$maxTeamSize} orang sesuai batas pengajuan bidding).",
                ];
            }

            // Pastikan calon anggota tim available (tidak sedang aktif di proyek lain)
            if (!$invitedUser->isAvailableForTeam($lockedProject)) {
                return [
                    'ok' => false,
                    'message' => "User {$invitedUser->name} sedang aktif bertugas di dalam proyek lain dan belum tersedia untuk direkrut.",
                ];
            }

            $teamMember = TeamMember::updateOrCreate(
                ['project_id' => $lockedProject->id, 'user_id' => $invitedUser->id],
                [
                    'role_in_project' => $validated['role_in_project'],
                    'status' => 'invited',
                    'contract_file_path' => $storedPath,
                    'contract_original_name' => $contractFile->getClientOriginalName(),
                    'invited_at' => Carbon::now(),
                    'responded_at' => null,
                ]
            );

            // Upload polymorphic document version
            $this->documentService->uploadVersion(
                $teamMember,
                $contractFile,
                'kontrak',
                $user->id,
                'contracts'
            );

            return [
                'ok' => true,
                'team_member' => $teamMember,
            ];
        });

        if (!$inviteResult['ok']) {
            return back()->with('error', $inviteResult['message']);
        }

        $teamMember = $inviteResult['team_member'];

        // Notifikasi ke calon anggota tim
        Notification::send(
            $invitedUser->id,
            'Undangan Bergabung ke Proyek & Kontrak Kerja',
            "PM {$user->name} mengundang Anda bergabung sebagai '{$validated['role_in_project']}' pada proyek '{$project->title}'. Silakan periksa dokumen kontrak dan tentukan persetujuan Anda.",
            'info',
            route('team.show_invite', $teamMember)
        );

        AuditLog::log(
            "PM {$user->name} mengundang {$invitedUser->name} ({$validated['role_in_project']}) ke proyek: {$project->title}",
            TeamMember::class,
            $teamMember->id
        );

        return back()->with('success', "Undangan dan draf kontrak kerja berhasil dikirimkan ke {$invitedUser->name}!");
    }

    /**
     * Tampilan detail undangan & kontrak kerja untuk anggota tim
     */
    public function showInvite(TeamMember $teamMember)
    {
        $user = Auth::user();

        if ($user->id !== $teamMember->user_id && $user->id !== $teamMember->project->pm_id && !$user->isSuperAdmin() && $user->id !== $teamMember->project->po_id) {
            abort(403);
        }

        $teamMember->load(['project.po', 'project.pm', 'user']);
        $project = $teamMember->project;

        return Inertia::render('Team/Invite', [
            'teamMember' => [
                'id' => $teamMember->id,
                'user_id' => $teamMember->user_id,
                'role_in_project' => $teamMember->role_in_project,
                'status' => $teamMember->status,
                'contract_url' => $teamMember->contract_url,
                'project' => [
                    'id' => $project->id,
                    'title' => $project->title,
                    'description' => $project->description,
                    'pm_name' => $project->pm?->name ?? '-',
                    'po_name' => $project->po?->name ?? '-',
                    'is_team_full' => $project->isTeamFull(),
                    'max_team_size' => $project->maxTeamSize(),
                    'accepted_team_count' => $project->acceptedTeamCount(),
                ],
            ],
        ]);
    }

    /**
     * Anggota tim merespons undangan (terima atau tolak)
     */
    public function respond(Request $request, TeamMember $teamMember)
    {
        $user = Auth::user();

        if ($user->id !== $teamMember->user_id) {
            abort(403, 'Hanya anggota yang diundang yang dapat merespons.');
        }

        $validated = $request->validate([
            'response' => 'required|in:accepted,rejected',
            'signed_contract' => 'nullable|required_if:response,accepted|file|mimes:pdf,doc,docx|max:20480',
        ], [
            'signed_contract.required_if' => 'Harap unggah dokumen kontrak kerja yang sudah ditandatangani sebelum menyetujui bergabung ke tim.',
        ]);

        $requestedStatus = $validated['response'];
        $signedContractFile = $request->file('signed_contract');

        $result = DB::transaction(function () use ($teamMember, $user, $requestedStatus, $signedContractFile) {
            $lockedProject = Project::whereKey($teamMember->project_id)->lockForUpdate()->firstOrFail();
            $lockedMember = TeamMember::whereKey($teamMember->id)->lockForUpdate()->firstOrFail();

            if ($lockedMember->status !== 'invited') {
                return [
                    'ok' => false,
                    'message' => 'Undangan ini sudah direspons sebelumnya atau tidak lagi berlaku.',
                ];
            }

            if ($requestedStatus === 'accepted') {
                $maxTeamSize = $lockedProject->maxTeamSize();
                $acceptedCount = TeamMember::where('project_id', $lockedProject->id)
                    ->where('status', 'accepted')
                    ->count();

                if ($maxTeamSize !== null && $acceptedCount >= $maxTeamSize) {
                    $lockedMember->update([
                        'status' => 'rejected',
                        'responded_at' => Carbon::now(),
                    ]);

                    return [
                        'ok' => false,
                        'full' => true,
                        'project' => $lockedProject,
                        'max_team_size' => $maxTeamSize,
                        'message' => "Gagal bergabung ke tim proyek '{$lockedProject->title}': Kuota anggota tim ({$maxTeamSize} orang) sudah penuh karena anggota lain telah bergabung lebih dulu.",
                    ];
                }

                $signedDoc = $this->documentService->uploadVersion(
                    $lockedMember,
                    $signedContractFile,
                    'kontrak',
                    $user->id,
                    'contracts'
                );

                $lockedMember->update([
                    'status' => 'accepted',
                    'contract_file_path' => $signedDoc->file_path,
                    'contract_original_name' => $signedDoc->original_name,
                    'responded_at' => Carbon::now(),
                ]);

                // Jika user sebelumnya adalah user biasa (belum ber-role tim), upgrade rolenya menjadi tim
                if ($user->role === 'user') {
                    $user->update(['role' => 'tim']);
                }

                return [
                    'ok' => true,
                    'status' => 'accepted',
                    'project' => $lockedProject,
                ];
            }

            $lockedMember->update([
                'status' => 'rejected',
                'responded_at' => Carbon::now(),
            ]);

            return [
                'ok' => true,
                'status' => 'rejected',
                'project' => $lockedProject,
            ];
        });

        if (!$result['ok']) {
            if (!empty($result['full']) && !empty($result['project'])) {
                $proj = $result['project'];
                AuditLog::log(
                    "{$user->name} gagal bergabung ke proyek '{$proj->title}' karena kuota tim ({$result['max_team_size']} orang) sudah penuh",
                    TeamMember::class,
                    $teamMember->id
                );
            }

            return redirect()->route('dashboard')->with('error', $result['message']);
        }

        $status = $result['status'];
        $project = $result['project'];
        $statusLabel = $status === 'accepted' ? 'Menerima (Menyetujui Kontrak)' : 'Menolak';

        // Notifikasi ke PM
        Notification::send(
            $project->pm_id,
            'Respons Undangan Tim',
            "{$user->name} telah {$statusLabel} undangan bergabung pada proyek '{$project->title}'.",
            $status === 'accepted' ? 'success' : 'warning',
            route('projects.show', $project)
        );

        AuditLog::log(
            "{$user->name} {$statusLabel} undangan tim proyek: {$project->title}",
            TeamMember::class,
            $teamMember->id
        );

        return redirect()->route('dashboard')
            ->with('success', "Anda telah berhasil {$statusLabel} undangan proyek tersebut.");
    }
}


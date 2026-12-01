<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::latest();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $currentId = Auth::id();

        $users = $query->paginate(12)
            ->withQueryString()
            ->through(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'role_label' => $u->roleLabel(),
                'created_at_label' => $u->created_at?->translatedFormat('d M Y'),
                'can_delete' => $u->id !== $currentId && !$u->isSuperAdmin(),
            ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $request->input('search', ''),
                'role' => $request->input('role', ''),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:superadmin,po,pm,tim,user',
            'phone' => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
        ]);

        AuditLog::log("Superadmin membuat user baru: {$user->name} ({$user->role})", User::class, $user->id);

        return back()->with('success', "User '{$user->name}' berhasil didaftarkan sebagai " . $user->roleLabel());
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|in:superadmin,po,pm,tim,user',
        ]);

        $oldRole = $user->role;
        $user->update(['role' => $validated['role']]);

        AuditLog::log("Superadmin mengubah role user {$user->name} dari {$oldRole} ke {$user->role}", User::class, $user->id);

        return back()->with('success', "Role user {$user->name} berhasil diubah menjadi " . $user->roleLabel());
    }

    public function destroy(User $user)
    {
        // Tidak bisa hapus diri sendiri
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Tidak bisa hapus superadmin lain
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dihapus melalui panel ini.');
        }

        // Cek keterlibatan di proyek aktif
        $activeStatuses = ['awarded', 'planning', 'on_going', 'handover'];

        $hasActiveProject = Project::whereIn('status', $activeStatuses)
            ->where(function ($q) use ($user) {
                $q->where('pm_id', $user->id)
                  ->orWhere('po_id', $user->id);
            })->exists();

        $hasActiveTeam = TeamMember::where('user_id', $user->id)
            ->where('status', 'accepted')
            ->whereHas('project', fn ($q) => $q->whereIn('status', $activeStatuses))
            ->exists();

        if ($hasActiveProject || $hasActiveTeam) {
            return back()->with('error', "Pengguna '{$user->name}' masih terlibat dalam proyek aktif dan tidak dapat dihapus.");
        }

        $name   = $user->name;
        $userId = $user->id;

        $user->delete();

        AuditLog::log("Superadmin menghapus pengguna: {$name}", User::class, $userId);

        return back()->with('success', "Pengguna '{$name}' berhasil dihapus dari sistem.");
    }
}


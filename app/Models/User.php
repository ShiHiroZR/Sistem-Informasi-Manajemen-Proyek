<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isPO(): bool
    {
        return $this->role === 'po';
    }

    public function isPM(): bool
    {
        return $this->role === 'pm';
    }

    public function isTim(): bool
    {
        return $this->role === 'tim';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'superadmin' => 'Super Admin',
            'po' => 'Project Owner',
            'pm' => 'Project Manager',
            'tim' => 'Anggota Tim',
            'user' => 'User',
            default => ucfirst($this->role ?? ''),
        };
    }

    // Projects managed as PO
    public function poProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'po_id');
    }

    // Projects led as PM
    public function pmProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'pm_id');
    }

    public function ledProjects(): HasMany
    {
        return $this->pmProjects();
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'pm_id');
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class, 'user_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id')->latest();
    }

    public function unreadNotificationsCount(): int
    {
        return $this->hasMany(Notification::class, 'user_id')->where('is_read', false)->count();
    }

    /**
     * Sinkronkan role dinamis berdasarkan siklus hidup proyek:
     * - Jika bukan Super Admin / PO, dan sedang memimpin proyek aktif (awarded/planning/on_going/handover) -> role 'pm'
     * - Jika sedang menjadi anggota tim aktif di proyek yang berjalan -> role 'tim'
     * - Jika proyek sudah selesai atau belum ada proyek -> kembali menjadi 'user' biasa
     */
    public function syncDynamicRole(): void
    {
        // Role Super Admin dan PO permanen, tidak diubah
        if ($this->isSuperAdmin() || $this->isPO()) {
            return;
        }

        $activeStatuses = Project::ACTIVE_STATUSES;

        // 1. Cek apakah memimpin proyek yang sedang aktif sebagai PM
        $hasActivePmProject = Project::where('pm_id', $this->id)
            ->whereIn('status', $activeStatuses)
            ->exists();

        if ($hasActivePmProject) {
            if ($this->role !== 'pm') {
                $this->update(['role' => 'pm']);
            }
            return;
        }

        // 2. Cek apakah tergabung sebagai anggota tim aktif di proyek yang sedang berjalan
        $hasActiveTeamProject = TeamMember::where('user_id', $this->id)
            ->where('status', 'accepted')
            ->whereHas('project', function ($q) use ($activeStatuses) {
                $q->whereIn('status', $activeStatuses);
            })
            ->exists();

        if ($hasActiveTeamProject) {
            if ($this->role !== 'tim') {
                $this->update(['role' => 'tim']);
            }
            return;
        }

        // 3. Jika tidak ada proyek aktif berjalan, kembalikan ke role 'user' (Mahasiswa / User Biasa)
        if ($this->role !== 'user') {
            $this->update(['role' => 'user']);
        }
    }

    /**
     * Dapatkan daftar mahasiswa/user yang tersedia (available) untuk direkrut ke dalam tim proyek:
     * - Bukan Super Admin dan bukan PO
     * - Bukan PM atau PO dari proyek target
     * - Belum terdaftar di proyek target
     * - Tidak sedang memimpin proyek aktif manapun
     * - Tidak sedang aktif di dalam tim proyek lain yang sedang berjalan (status accepted/invited)
     */
    public static function getAvailableForTeam(Project $project)
    {
        $activeStatuses = ['on_going', 'handover'];

        return self::whereIn('role', ['user', 'tim'])
            ->whereNotIn('id', array_filter([$project->po_id, $project->pm_id]))
            ->whereNotIn('id', $project->teamMembers->whereIn('status', ['accepted', 'invited'])->pluck('user_id'))
            ->whereDoesntHave('ledProjects', function ($q) {
                $q->whereIn('status', ['open_bidding', 'on_going', 'handover']);
            })
            ->whereDoesntHave('teamMembers', function ($q) use ($activeStatuses, $project) {
                $q->where('project_id', '!=', $project->id)
                  ->whereIn('status', ['accepted', 'invited'])
                  ->whereHas('project', function ($pq) use ($activeStatuses) {
                      $pq->whereIn('status', $activeStatuses);
                  });
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Cek apakah user ini available untuk direkrut ke dalam tim
     */
    public function isAvailableForTeam(?Project $targetProject = null): bool
    {
        if ($this->isSuperAdmin() || $this->isPO()) {
            return false;
        }

        if ($targetProject) {
            if ($this->id === $targetProject->po_id || $this->id === $targetProject->pm_id) {
                return false;
            }
            if ($targetProject->teamMembers()->where('user_id', $this->id)->whereIn('status', ['accepted', 'invited'])->exists()) {
                return false;
            }
        }

        // Cek apakah memimpin proyek aktif
        $isLeadingActive = Project::where('pm_id', $this->id)
            ->whereIn('status', ['open_bidding', 'on_going', 'handover'])
            ->exists();
        if ($isLeadingActive) {
            return false;
        }

        // Cek apakah sedang dalam tim proyek aktif lain
        $query = TeamMember::where('user_id', $this->id)
            ->whereIn('status', ['accepted', 'invited'])
            ->whereHas('project', function ($q) {
                $q->whereIn('status', ['on_going', 'handover']);
            });

        if ($targetProject) {
            $query->where('project_id', '!=', $targetProject->id);
        }

        return !$query->exists();
    }

    /**
     * Cek apakah user sedang berada di dalam proyek aktif (sebagai PM atau Anggota Tim)
     */
    public function isInActiveProject(): bool
    {
        if ($this->isPM() || $this->isTim()) {
            return true;
        }

        $activeStatuses = Project::ACTIVE_STATUSES;

        $isActivePm = Project::where('pm_id', $this->id)
            ->whereIn('status', $activeStatuses)
            ->exists();

        if ($isActivePm) {
            return true;
        }

        return TeamMember::where('user_id', $this->id)
            ->where('status', 'accepted')
            ->whereHas('project', function ($q) use ($activeStatuses) {
                $q->whereIn('status', $activeStatuses);
            })
            ->exists();
    }

    /**
     * Cek apakah user diperbolehkan mengajukan proposal bidding.
     * User yang sedang aktif di dalam proyek (PM atau Anggota Tim) hanya dapat melihat daftar open bidding.
     */
    public function canSubmitBidding(?Project $project = null): bool
    {
        if ($this->isPO()) {
            return false;
        }

        if ($project && $this->id === $project->po_id) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return !$this->isInActiveProject();
    }
}

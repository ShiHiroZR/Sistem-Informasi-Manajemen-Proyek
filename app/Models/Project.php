<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Status proyek yang dianggap sedang aktif dikerjakan (bukan draf, open bidding, selesai/arsip, atau batal).
     */
    public const ACTIVE_STATUSES = ['awarded', 'planning', 'on_going', 'handover'];

    protected $fillable = [
        'title',
        'description',
        'requirements',
        'budget',
        'estimated_duration',
        'bidding_deadline',
        'target_end_date',
        'status',
        'po_id',
        'pm_id',
        'template_id',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'estimated_duration' => 'integer',
            'bidding_deadline' => 'datetime',
            'target_end_date' => 'date',
        ];
    }

    public function po(): BelongsTo
    {
        return $this->belongsTo(User::class, 'po_id');
    }

    public function pm(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pm_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('order')->orderBy('start_date')->orderBy('end_date');
    }

    /**
     * Urutkan ulang kolom `order` seluruh milestone proyek secara kronologis berdasarkan tanggal mulai pengerjaan.
     */
    public function sortMilestonesChronologically(): void
    {
        $ordered = $this->hasMany(Milestone::class)
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        foreach ($ordered as $idx => $ms) {
            $newOrder = $idx + 1;
            if ((int) $ms->order !== $newOrder) {
                $ms->update(['order' => $newOrder]);
            }
        }
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function scheduleVersions(): HasMany
    {
        return $this->hasMany(ScheduleVersion::class)->orderByDesc('version');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class)->latest();
    }

    public function budgetHistories(): HasMany
    {
        return $this->hasMany(BudgetHistory::class)->latest();
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProjectComment::class)->latest();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentVersion::class, 'documentable')->orderByDesc('version');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->latest();
    }

    public function charterDocuments()
    {
        return $this->documents()->where('document_type', 'charter');
    }

    public function latestCharterDocument()
    {
        return $this->morphOne(DocumentVersion::class, 'documentable')->ofMany(
            ['version' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('document_type', 'charter')
        );
    }

    public function charterApproval()
    {
        return $this->morphOne(Approval::class, 'approvable')->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('document_type', 'charter')
        );
    }

    public function bastDocuments()
    {
        return $this->documents()->where('document_type', 'bast');
    }

    public function latestBastDocument()
    {
        return $this->morphOne(DocumentVersion::class, 'documentable')->ofMany(
            ['version' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('document_type', 'bast')
        );
    }

    public function bastApproval()
    {
        return $this->morphOne(Approval::class, 'approvable')->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('document_type', 'bast')
        );
    }

    public function isReadOnly(): bool
    {
        return in_array($this->status, ['selesai', 'cancelled']);
    }

    public function isMemberOrPm(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }

        if ($this->pm_id === $userId) {
            return true;
        }

        return $this->teamMembers()->where('user_id', $userId)->where('status', 'accepted')->exists();
    }

    public function calculateOverallProgress(): float
    {
        if ($this->status === 'selesai') {
            return 100.0;
        }

        $totalTasks = $this->tasks()->count();
        if ($totalTasks === 0) {
            return 0.0;
        }

        $doneTasks = $this->tasks()->where('status', 'done')->count();
        return round(($doneTasks / $totalTasks) * 100, 1);
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'draft' => ['text' => 'Draft', 'class' => 'bg-slate-100 text-text-muted border-border rounded-full font-medium'],
            'open_bidding' => ['text' => 'Open Bidding', 'class' => 'bg-amber-50 text-amber-800 border-warning/30 rounded-full font-medium'],
            'closed' => ['text' => 'Bidding Closed', 'class' => 'bg-slate-100 text-text-muted border-border rounded-full font-medium'],
            'awarded' => ['text' => 'PM Dipilih (Awarded)', 'class' => 'bg-emerald-50 text-emerald-700 border-success/30 rounded-full font-medium'],
            'planning' => ['text' => 'Planning', 'class' => 'bg-[#0554F2]/[0.08] text-primary border-primary/25 rounded-full font-medium'],
            'on_going' => ['text' => 'On Going', 'class' => 'bg-[#0554F2]/[0.08] text-primary border-primary/25 rounded-full font-medium'],
            'handover' => ['text' => 'Handover (BAST)', 'class' => 'bg-amber-50 text-amber-800 border-warning/30 rounded-full font-medium'],
            'selesai' => ['text' => 'Selesai (Arsip)', 'class' => 'bg-emerald-50 text-emerald-700 border-success/30 rounded-full font-medium'],
            'on_hold' => ['text' => 'On Hold', 'class' => 'bg-amber-50 text-amber-800 border-warning/30 rounded-full font-medium'],
            'cancelled' => ['text' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-error/30 rounded-full font-medium'],
            default => ['text' => ucfirst(str_replace('_', ' ', $this->status)), 'class' => 'bg-slate-100 text-text-muted border-border rounded-full font-medium'],
        };
    }

    /**
     * Tombol aksi tunggal cerdas (Smart Action CTA) yang mengarahkan user (PM / Tim / PO / User)
     * langsung ke tahapan proyek yang saat ini sedang aktif berjalan.
     */
    public function smartAction(?\App\Models\User $user = null): array
    {
        $user = $user ?? \Illuminate\Support\Facades\Auth::user();
        $overallProgress = $this->calculateOverallProgress();

        // 1. Aksi untuk Project Manager (PM)
        if ($user && $user->id === $this->pm_id) {
            if ($this->status === 'on_going') {
                // Tahap 1: Seluruh anggota tim yang dibutuhkan belum terisi (accepted) -> Arahkan ke rekrut tim
                if ($this->isRecruitingTeam()) {
                    $maxTeam = $this->maxTeamSize();
                    $acceptedTeam = $this->acceptedTeamCount();
                    $hint = $maxTeam !== null
                        ? "Tahap 1: Lengkapi anggota tim ({$acceptedTeam}/{$maxTeam} terisi)"
                        : 'Tahap 1: Rekrut user/anggota tim pengembang';

                    return [
                        'label' => '👥 Rekrut Anggota Tim',
                        'url' => route('projects.show', $this) . '#section-kontrak',
                        'stage' => 'rekrut_tim',
                        'class' => 'genesis-btn-primary',
                        'hint' => $hint,
                    ];
                }

                // Tahap 3: Progres sudah 100% -> Arahkan ke Serah Terima
                if ($overallProgress >= 100) {
                    return [
                        'label' => '🎓 Serah Terima',
                        'url' => route('projects.show', $this) . '#section-bast',
                        'stage' => 'bast',
                        'class' => 'genesis-btn-primary',
                        'hint' => 'Tahap 3: Pengerjaan 100% tuntas, ajukan BAST',
                    ];
                }

                // Tahap 2: Tim sudah ada dan progres berjalan -> Langsung ke Papan Jadwal
                return [
                    'label' => '📋 Papan Jadwal',
                    'url' => route('schedules.index', $this),
                    'stage' => 'kanban',
                    'class' => 'genesis-btn-primary',
                    'hint' => 'Tahap 2: Pengerjaan task & papan jadwal',
                ];
            }

            if ($this->status === 'handover') {
                if (in_array($this->bastApproval?->status, ['revision', 'rejected'])) {
                    return [
                        'label' => '⚠️ Revisi Dokumen BAST',
                        'url' => route('projects.show', $this) . '#section-bast',
                        'stage' => 'handover',
                        'class' => 'border border-error/40 text-error bg-rose-50 hover:bg-rose-100 rounded-[6px] font-medium',
                        'hint' => 'PO meminta revisi BAST — lihat catatan & unggah ulang',
                    ];
                }

                return [
                    'label' => '📄 Pantau Pengesahan BAST',
                    'url' => route('projects.show', $this) . '#section-bast',
                    'stage' => 'handover',
                    'class' => 'border border-border bg-surface hover:bg-page text-text-main rounded-[6px] font-medium',
                    'hint' => 'Menunggu verifikasi BAST oleh Product Owner',
                ];
            }

            if ($this->isReadOnly()) {
                return [
                    'label' => '📁 Lihat Arsip Proyek',
                    'url' => route('projects.show', $this),
                    'stage' => 'arsip',
                    'class' => 'border border-border bg-surface hover:bg-page text-text-main rounded-[6px] font-medium',
                    'hint' => 'Proyek telah selesai & diarsipkan',
                ];
            }
        }

        // 2. Aksi untuk Anggota Tim
        if ($user && $this->isMemberOrPm($user->id) && $user->id !== $this->pm_id) {
            if ($this->status === 'on_going') {
                return [
                    'label' => '📋 Papan Jadwal',
                    'url' => route('schedules.index', $this),
                    'stage' => 'kanban',
                    'class' => 'genesis-btn-primary',
                    'hint' => 'Buka papan jadwal untuk melihat & memperbarui task',
                ];
            }

            return [
                'label' => 'Lihat Detail Proyek',
                'url' => route('projects.show', $this),
                'stage' => 'detail',
                'class' => 'border border-border bg-surface hover:bg-page text-text-main rounded-[6px] font-medium',
                'hint' => 'Buka detail proyek',
            ];
        }

        // 3. Aksi untuk Product Owner (PO)
        if ($user && ($user->id === $this->po_id || $user->isSuperAdmin())) {
            if ($this->status === 'draft') {
                return [
                    'label' => '🚀 Kelola & Buka Bidding',
                    'url' => route('projects.show', $this),
                    'stage' => 'draft',
                    'class' => 'genesis-btn-primary',
                    'hint' => 'Periksa draf & buka bidding ke user',
                ];
            }

            if (in_array($this->status, ['open_bidding', 'closed'])) {
                return [
                    'label' => '📥 Evaluasi Proposal Bidding',
                    'url' => route('projects.show', $this) . '#po-tender-board',
                    'stage' => 'bidding',
                    'class' => 'genesis-btn-primary',
                    'hint' => 'Tinjau proposal calon PM & tetapkan pemenang',
                ];
            }

            if ($this->status === 'on_going') {
                return [
                    'label' => '📋 Pantau Papan Jadwal',
                    'url' => route('schedules.index', $this),
                    'stage' => 'kanban',
                    'class' => 'genesis-btn-primary',
                    'hint' => 'Pantau kemajuan pengerjaan proyek',
                ];
            }

            if ($this->status === 'handover') {
                return [
                    'label' => '🎓 Periksa & Sahkan BAST',
                    'url' => route('projects.show', $this) . '#section-bast',
                    'stage' => 'bast',
                    'class' => 'genesis-btn-primary',
                    'hint' => 'Verifikasi serah terima BAST',
                ];
            }
        }

        // 4. Aksi untuk User / Calon PM
        if ($this->status === 'open_bidding') {
            if ($user && !$user->canSubmitBidding($this)) {
                return [
                    'label' => 'Lihat Detail Proyek',
                    'url' => route('projects.show', $this),
                    'stage' => 'detail',
                    'class' => 'border border-border bg-surface hover:border-primary hover:text-primary text-text-main rounded-[6px] font-medium',
                    'hint' => 'Mode pantau — Anda sedang berada di proyek aktif',
                ];
            }

            return [
                'label' => '🚀 Ajukan Proposal Bidding',
                'url' => route('projects.show', $this) . '#bidding-form-wrapper',
                'stage' => 'bidding',
                'class' => 'genesis-btn-primary',
                'hint' => 'Pelajari kebutuhan & ajukan proposal',
            ];
        }

        return [
            'label' => 'Lihat Detail Proyek',
            'url' => route('projects.show', $this),
            'stage' => 'detail',
            'class' => 'border border-border bg-surface hover:border-primary hover:text-primary text-text-main rounded-[6px] font-medium',
            'hint' => 'Buka detail proyek',
        ];
    }

    /**
     * Validasi bahwa rentang tanggal milestone tidak melampaui target_end_date maupun durasi pengerjaan proyek.
     *
     * @param array<int, array{start_date: string, end_date: string}> $candidateMilestones
     */
    public function validateMilestonesWithinSchedule(array $candidateMilestones, ?int $durationDays = null, ?int $ignoreMilestoneId = null, bool $includeExisting = true): ?string
    {
        if (empty($candidateMilestones)) {
            return null;
        }

        if ($this->target_end_date) {
            $targetEnd = $this->target_end_date->copy()->startOfDay();
            foreach ($candidateMilestones as $ms) {
                $msStart = Carbon::parse($ms['start_date'])->startOfDay();
                $msEnd = Carbon::parse($ms['end_date'])->startOfDay();
                if ($msStart->gt($targetEnd) || $msEnd->gt($targetEnd)) {
                    return "Tanggal milestone tidak boleh melewati target selesai proyek ({$this->target_end_date->translatedFormat('d M Y')}).";
                }
            }
        }

        $effectiveDuration = $durationDays ?? (int) $this->estimated_duration;
        if ($effectiveDuration > 0) {
            $ranges = collect($candidateMilestones);
            if ($includeExisting) {
                $existing = $this->milestones()
                    ->when($ignoreMilestoneId, fn ($q) => $q->where('id', '!=', $ignoreMilestoneId))
                    ->get(['start_date', 'end_date'])
                    ->map(fn ($m) => [
                        'start_date' => $m->start_date?->format('Y-m-d'),
                        'end_date' => $m->end_date?->format('Y-m-d'),
                    ])
                    ->filter(fn ($m) => !empty($m['start_date']) && !empty($m['end_date']));

                $ranges = $ranges->merge($existing);
            }

            $minStart = $ranges->map(fn ($m) => Carbon::parse($m['start_date'])->startOfDay())->min();
            $maxEnd = $ranges->map(fn ($m) => Carbon::parse($m['end_date'])->startOfDay())->max();

            if ($minStart && $maxEnd) {
                $spanDays = (int) $minStart->diffInDays($maxEnd);
                if ($spanDays > $effectiveDuration) {
                    return "Total rentang jadwal milestone ({$spanDays} hari) melebihi waktu pengerjaan yang ditentukan ({$effectiveDuration} hari).";
                }
            }
        }

        return null;
    }

    /**
     * Validasi bahwa tanggal task berada dalam rentang milestone induk dan tidak melebihi target proyek.
     */
    public function validateTaskWithinSchedule(Milestone $milestone, ?string $startDate, ?string $endDate): ?string
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : null;
        $end = $endDate ? Carbon::parse($endDate)->startOfDay() : null;

        if ($this->target_end_date) {
            $targetEnd = $this->target_end_date->copy()->startOfDay();
            if (($start && $start->gt($targetEnd)) || ($end && $end->gt($targetEnd))) {
                return "Deadline/tanggal task tidak boleh melewati target selesai proyek ({$this->target_end_date->translatedFormat('d M Y')}).";
            }
        }

        if ($milestone->end_date) {
            $msEnd = $milestone->end_date->copy()->startOfDay();
            if (($start && $start->gt($msEnd)) || ($end && $end->gt($msEnd))) {
                return "Deadline/tanggal task tidak boleh melebihi batas selesai milestone '{$milestone->title}' ({$milestone->end_date->translatedFormat('d M Y')}).";
            }
        }

        if ($milestone->start_date) {
            $msStart = $milestone->start_date->copy()->startOfDay();
            if (($start && $start->lt($msStart)) || ($end && $end->lt($msStart))) {
                return "Tanggal task tidak boleh lebih awal dari tanggal mulai milestone '{$milestone->title}' ({$milestone->start_date->translatedFormat('d M Y')}).";
            }
        }

        return null;
    }

    /**
     * Cek apakah proyek sudah memiliki snapshot Baseline yang terkunci.
     */
    public function hasBaseline(): bool
    {
        return $this->scheduleVersions()->where('is_baseline', true)->exists();
    }

    /**
     * Ambil snapshot Baseline yang saat ini sedang aktif.
     */
    public function activeBaseline(): ?ScheduleVersion
    {
        return $this->scheduleVersions()->where('is_baseline', true)->first();
    }

    /**
     * Ringkasan metadata durasi & target selesai proyek untuk catatan snapshot.
     */
    public function scheduleMetaText(): string
    {
        $durInfo = (int) $this->estimated_duration > 0 ? "Durasi {$this->estimated_duration} Hari" : null;
        $endInfo = $this->target_end_date ? 'Target ' . $this->target_end_date->translatedFormat('d M Y') : null;

        return implode(' • ', array_filter([$durInfo, $endInfo]));
    }

    /**
     * Ganti baseline aktif dengan snapshot jadwal terbaru setelah disetujui PO,
     * sambil tetap menjaga baseline terdahulu dalam riwayat versi.
     */
    public function promoteNewBaseline(string $label, ?string $notes = null, ?int $createdBy = null): ScheduleVersion
    {
        return DB::transaction(function () use ($label, $notes, $createdBy) {
            $this->scheduleVersions()->where('is_baseline', true)->update(['is_baseline' => false]);

            return $this->createScheduleSnapshot($label, $notes, $createdBy, true);
        });
    }

    /**
     * Susun array snapshot milestone & task dengan format tanggal YYYY-MM-DD yang konsisten.
     */
    public function buildScheduleSnapshot(): array
    {
        return $this->milestones()->with('tasks')->get()->map(fn (Milestone $m) => [
            'id' => $m->id,
            'title' => $m->title,
            'description' => $m->description,
            'start_date' => $m->start_date?->format('Y-m-d'),
            'end_date' => $m->end_date?->format('Y-m-d'),
            'order' => $m->order,
            'progress' => $m->progress,
            'tasks' => $m->tasks->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'description' => $t->description,
                'start_date' => $t->start_date?->format('Y-m-d'),
                'end_date' => $t->end_date?->format('Y-m-d'),
                'assigned_to' => $t->assigned_to,
                'status' => $t->status,
            ])->toArray(),
        ])->toArray();
    }

    /**
     * Simpan versi snapshot jadwal baru (otomatis menghitung nomor versi berikutnya).
     */
    public function createScheduleSnapshot(string $label, ?string $notes = null, ?int $createdBy = null, ?bool $isBaseline = null): ScheduleVersion
    {
        $latestVer = (int) ($this->scheduleVersions()->max('version') ?? 0);
        $nextVer = $latestVer + 1;

        return ScheduleVersion::create([
            'project_id' => $this->id,
            'version' => $nextVer,
            'label' => $label,
            'notes' => $notes,
            'is_baseline' => $isBaseline ?? ($latestVer === 0),
            'snapshot' => $this->buildScheduleSnapshot(),
            'created_by' => $createdBy ?? $this->pm_id ?? $this->po_id,
        ]);
    }

    /**
     * Perluas target_end_date dan estimated_duration proyek bila jadwal milestone yang disetujui PO melampaui batas awal.
     */
    public function syncDurationAndTargetFromMilestones(): void
    {
        $milestones = $this->milestones()->whereNotNull('start_date')->whereNotNull('end_date')->get();
        if ($milestones->isEmpty()) {
            return;
        }

        $minStart = $milestones->map(fn (Milestone $m) => $m->start_date->copy()->startOfDay())->min();
        $maxEnd = $milestones->map(fn (Milestone $m) => $m->end_date->copy()->startOfDay())->max();
        $updates = [];

        if ($maxEnd && $this->target_end_date && $maxEnd->gt($this->target_end_date->copy()->startOfDay())) {
            $updates['target_end_date'] = $maxEnd->format('Y-m-d');
        }

        if ($minStart && $maxEnd) {
            $spanDays = (int) $minStart->diffInDays($maxEnd);
            if ((int) $this->estimated_duration > 0 && $spanDays > (int) $this->estimated_duration) {
                $updates['estimated_duration'] = $spanDays;
            }
        }

        if (!empty($updates)) {
            $this->update($updates);
        }
    }

    /**
     * Batas maksimal jumlah anggota tim (di luar PM) berdasarkan proposal pemenang bidding.
     * Mengembalikan null jika proyek dibuat tanpa proposal bidding yang menentukan team_size.
     */
    public function maxTeamSize(): ?int
    {
        $proposal = $this->proposals()
            ->where(function ($q) {
                $q->where('status', 'accepted');
                if ($this->pm_id) {
                    $q->orWhere('pm_id', $this->pm_id);
                }
            })
            ->latest('id')
            ->first();

        if ($proposal && (int) $proposal->team_size > 0) {
            return (int) $proposal->team_size;
        }

        return null;
    }

    /**
     * Jumlah anggota tim yang sudah resmi bergabung (status accepted).
     */
    public function acceptedTeamCount(): int
    {
        return $this->teamMembers()->where('status', 'accepted')->count();
    }

    /**
     * Jumlah undangan anggota tim yang masih menunggu konfirmasi (status invited).
     */
    public function pendingInviteCount(): int
    {
        return $this->teamMembers()->where('status', 'invited')->count();
    }

    /**
     * Cek apakah kuota anggota tim proyek sudah penuh sesuai batas pengajuan bidding.
     */
    public function isTeamFull(): bool
    {
        $max = $this->maxTeamSize();

        return $max !== null && $this->acceptedTeamCount() >= $max;
    }

    /**
     * Cek apakah proyek masih berada pada tahap rekrutmen anggota tim.
     * Jika kuota tim ditentukan oleh proposal pemenang, tahap ini selesai hanya setelah seluruh kuota terisi (accepted).
     */
    public function isRecruitingTeam(): bool
    {
        $max = $this->maxTeamSize();
        $accepted = $this->acceptedTeamCount();

        if ($max !== null) {
            return $accepted < $max;
        }

        return $accepted === 0;
    }
}


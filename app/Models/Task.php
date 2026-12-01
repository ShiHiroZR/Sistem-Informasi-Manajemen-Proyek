<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'milestone_id',
        'project_id',
        'title',
        'description',
        'assigned_to',
        'status',
        'progress_percent',
        'progress_notes',
        'attachment_path',
        'attachment_name',
        'attachment_uploaded_at',
        'completed_at',
        'start_date',
        'end_date',
        'depends_on',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'progress_percent' => 'integer',
            'attachment_uploaded_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($task) {
            if ($task->status === 'done') {
                $task->attributes['progress_percent'] = 100;
                if (empty($task->attributes['completed_at'])) {
                    $task->completed_at = now();
                }
            } elseif ($task->status === 'todo') {
                $task->attributes['progress_percent'] = 0;
                $task->completed_at = null;
            } else {
                $task->completed_at = null;
            }
        });
    }

    public function getProgressPercentAttribute($value): int
    {
        if ($this->status === 'done') {
            return 100;
        }

        return (int) ($value ?? 0);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function dependency(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'depends_on');
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'done' && $this->end_date && $this->end_date->isPast();
    }

    public function hasAttachment(): bool
    {
        return !empty($this->attachment_path) && Storage::disk('public')->exists($this->attachment_path);
    }

    public function attachmentUrl(): ?string
    {
        if (!$this->hasAttachment()) {
            return null;
        }

        return Storage::disk('public')->url($this->attachment_path);
    }

    public function isAttachmentImage(): bool
    {
        if (!$this->hasAttachment()) {
            return false;
        }

        $extension = strtolower(pathinfo($this->attachment_name ?: $this->attachment_path, PATHINFO_EXTENSION));
        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);
    }

    public function isTiedToBaseline(): bool
    {
        $baseline = $this->project->scheduleVersions()->where('is_baseline', true)->first();
        if (!$baseline || !is_array($baseline->snapshot)) {
            return false;
        }

        foreach ($baseline->snapshot as $bm) {
            if (!empty($bm['tasks']) && is_array($bm['tasks'])) {
                foreach ($bm['tasks'] as $bt) {
                    if (isset($bt['id']) && (int)$bt['id'] === (int)$this->id) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function hasPendingChangeRequest(): bool
    {
        return ChangeRequest::where('project_id', $this->project_id)
            ->where('status', 'pending')
            ->where('type', 'schedule')
            ->where('new_value->target_type', 'task')
            ->where('new_value->target_id', $this->id)
            ->exists();
    }
}


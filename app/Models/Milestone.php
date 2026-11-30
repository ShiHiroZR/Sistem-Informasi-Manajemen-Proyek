<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Milestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'order',
        'progress',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'order' => 'integer',
            'progress' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function calculateProgress(): float
    {
        if ($this->project?->status === 'selesai') {
            return 100.0;
        }

        $total = $this->tasks()->count();
        if ($total === 0) {
            return (float) ($this->progress ?? 0.0);
        }

        $done = $this->tasks()->where('status', 'done')->count();
        return round(($done / $total) * 100, 1);
    }

    public function recalculateProgress(): float
    {
        $total = $this->tasks()->count();
        if ($total === 0) {
            $this->progress = 0;
            $this->save();
            return 0.0;
        }

        $done = $this->tasks()->where('status', 'done')->count();
        $calc = round(($done / $total) * 100, 1);
        $this->progress = $calc;
        $this->save();

        return $calc;
    }

    public function isTiedToBaseline(): bool
    {
        $baseline = $this->project->scheduleVersions()->where('is_baseline', true)->first();
        if (!$baseline || !is_array($baseline->snapshot)) {
            return false;
        }

        foreach ($baseline->snapshot as $bm) {
            if (isset($bm['id']) && (int)$bm['id'] === (int)$this->id) {
                return true;
            }
        }

        return false;
    }

    public function hasPendingChangeRequest(): bool
    {
        return ChangeRequest::where('project_id', $this->project_id)
            ->where('status', 'pending')
            ->where('type', 'schedule')
            ->where('new_value->target_type', 'milestone')
            ->where('new_value->target_id', $this->id)
            ->exists();
    }
}


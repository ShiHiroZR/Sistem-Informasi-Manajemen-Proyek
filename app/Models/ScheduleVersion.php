<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'version',
        'label',
        'notes',
        'is_baseline',
        'snapshot',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_baseline' => 'boolean',
            'snapshot' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Badge status untuk membedakan baseline aktif, baseline terdahulu, snapshot pra-CR, dan snapshot manual.
     */
    public function statusBadge(): array
    {
        if ($this->is_baseline) {
            return [
                'text' => '🔒 Baseline Aktif',
                'class' => 'bg-blue-100 text-logo-blue border-blue-300 font-bold',
            ];
        }

        if (str_starts_with($this->label, 'Baseline')) {
            return [
                'text' => '📁 Baseline Terdahulu',
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200 font-semibold',
            ];
        }

        if (str_starts_with($this->label, 'Snapshot Pra-CR')) {
            return [
                'text' => '📸 Snapshot Sebelum CR',
                'class' => 'bg-amber-50 text-amber-800 border-amber-200 font-semibold',
            ];
        }

        return [
            'text' => '📸 Snapshot Manual',
            'class' => 'bg-slate-100 text-slate-700 border-slate-200 font-semibold',
        ];
    }
}


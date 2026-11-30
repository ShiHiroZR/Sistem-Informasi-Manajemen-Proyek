<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    use HasFactory;

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'document_type',
        'status',
        'reviewed_by',
        'reviewed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'draft' => ['text' => 'Draft', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
            'submitted' => ['text' => 'Menunggu Review', 'class' => 'bg-orange-50 text-brand-orange border-orange-200 font-semibold'],
            'revision' => ['text' => 'Perlu Revisi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300 font-semibold'],
            'approved' => ['text' => 'Disetujui', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-300 font-semibold'],
            'rejected' => ['text' => 'Ditolak', 'class' => 'bg-rose-50 text-rose-700 border-rose-200 font-semibold'],
            default => ['text' => ucfirst($this->status), 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        };
    }
}


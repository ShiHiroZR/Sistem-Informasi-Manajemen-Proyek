<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Proposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'pm_id',
        'score',
        'notes',
        'offered_budget',
        'offered_duration',
        'team_size',
        'milestones_data',
        'status',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'offered_budget' => 'decimal:2',
        'offered_duration' => 'integer',
        'team_size' => 'integer',
        'milestones_data' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function pm(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pm_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentVersion::class, 'documentable')->orderByDesc('version');
    }

    public function latestDocument(): MorphOne
    {
        return $this->morphOne(DocumentVersion::class, 'documentable')->ofMany(
            ['version' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('document_type', 'proposal')
        );
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->latest();
    }

    public function latestApproval(): MorphOne
    {
        return $this->morphOne(Approval::class, 'approvable')->latestOfMany();
    }

    public function latestReview(): MorphOne
    {
        return $this->morphOne(Approval::class, 'approvable')->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->whereNotNull('reviewed_by')
        );
    }

    public function poReviewNotes(): ?string
    {
        $review = $this->relationLoaded('latestReview')
            ? $this->latestReview
            : $this->latestReview()->first();

        if (!$review || blank($review->notes)) {
            return null;
        }

        if ($review->notes === 'Proposal disetujui otomatis saat penetapan PM pemenang.') {
            return null;
        }

        return $review->notes;
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Storage;

class TeamMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'user_id',
        'role_in_project',
        'status',
        'contract_file_path',
        'contract_original_name',
        'invited_at',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentVersion::class, 'documentable')->orderByDesc('version');
    }

    public function latestContractDocument(): MorphOne
    {
        return $this->morphOne(DocumentVersion::class, 'documentable')
            ->where('document_type', 'kontrak')
            ->latestOfMany('version');
    }

    public function contractApproval(): MorphOne
    {
        return $this->morphOne(Approval::class, 'approvable')
            ->where('document_type', 'kontrak')
            ->latestOfMany();
    }

    public function getContractUrlAttribute(): ?string
    {
        if ($this->contract_file_path) {
            return Storage::disk('public')->url($this->contract_file_path);
        }
        return null;
    }
}


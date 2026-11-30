<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'uploaded_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'file_size' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'proposal' => 'Proposal Proyek',
            'charter' => 'Project Charter',
            'kontrak' => 'Kontrak Kerja Tim',
            'bast' => 'Berita Acara Serah Terima (BAST)',
            default => 'Dokumen Lainnya',
        };
    }
}


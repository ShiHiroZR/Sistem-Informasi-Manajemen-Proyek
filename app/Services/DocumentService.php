<?php

namespace App\Services;

use App\Models\DocumentVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    /**
     * Upload version baru untuk model apa pun (polymorphic).
     * Otomatis mengkalkulasi version berikutnya (1, 2, 3, dst).
     */
    public function uploadVersion(
        Model $model,
        UploadedFile $file,
        string $documentType,
        int $uploadedBy,
        string $folder = 'documents'
    ): DocumentVersion {
        // Cari nomor versi tertinggi sebelumnya untuk jenis dokumen ini pada model ini
        $lastVersion = DocumentVersion::where('documentable_type', get_class($model))
            ->where('documentable_id', $model->id)
            ->where('document_type', $documentType)
            ->max('version') ?? 0;

        $nextVersion = $lastVersion + 1;

        $extension = $file->getClientOriginalExtension();
        $cleanName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $fileName = sprintf('%s_%s_v%d_%s.%s', $documentType, $model->id, $nextVersion, time(), $extension);
        $storedPath = $file->storeAs($folder . '/' . $documentType, $fileName, 'public');

        return DocumentVersion::create([
            'documentable_type' => get_class($model),
            'documentable_id' => $model->id,
            'document_type' => $documentType,
            'version' => $nextVersion,
            'file_path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => $uploadedBy,
        ]);
    }
}


<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ApprovalService
{
    /**
     * Ajukan dokumen untuk review (status: submitted)
     */
    public function submitForReview(Model $model, string $documentType, ?string $notes = null): Approval
    {
        $approval = Approval::create([
            'approvable_type' => get_class($model),
            'approvable_id' => $model->id,
            'document_type' => $documentType,
            'status' => 'submitted',
            'notes' => $notes,
        ]);

        AuditLog::log(
            "Mengajukan dokumen {$documentType} untuk persetujuan",
            get_class($model),
            $model->id,
            ['document_type' => $documentType, 'status' => 'submitted', 'notes' => $notes]
        );

        return $approval;
    }

    /**
     * Review dokumen (approved, revision, rejected)
     */
    public function review(
        Model $model,
        string $documentType,
        string $status,
        int $reviewerId,
        ?string $notes = null
    ): Approval {
        $approval = Approval::create([
            'approvable_type' => get_class($model),
            'approvable_id' => $model->id,
            'document_type' => $documentType,
            'status' => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => Carbon::now(),
            'notes' => $notes,
        ]);

        AuditLog::log(
            "Melakukan review dokumen {$documentType}: {$status}",
            get_class($model),
            $model->id,
            ['document_type' => $documentType, 'status' => $status, 'notes' => $notes, 'reviewer_id' => $reviewerId]
        );

        return $approval;
    }
}


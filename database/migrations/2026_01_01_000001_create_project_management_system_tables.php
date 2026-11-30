<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Document Templates
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['proposal', 'charter', 'kontrak', 'bast', 'other'])->default('other');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Projects
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->longText('requirements')->nullable();
            $table->decimal('budget', 15, 2)->default(0);
            $table->unsignedInteger('estimated_duration')->default(30); // in days
            $table->dateTime('bidding_deadline')->nullable();
            $table->enum('status', [
                'draft',
                'open_bidding',
                'closed',
                'awarded',
                'planning',
                'on_going',
                'handover',
                'selesai',
                'on_hold',
                'cancelled'
            ])->default('draft');
            $table->foreignId('po_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pm_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('document_templates')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Document Versions (Generic Polymorphic Document Store)
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');
            $table->string('document_type')->default('document'); // proposal, charter, kontrak, bast
            $table->unsignedInteger('version')->default(1);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
        });

        // 4. Approvals (Generic Polymorphic Workflow Approval)
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->string('approvable_type');
            $table->unsignedBigInteger('approvable_id');
            $table->string('document_type')->nullable(); // proposal, charter, kontrak, bast, schedule, budget
            $table->enum('status', ['draft', 'submitted', 'revision', 'approved', 'rejected'])->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['approvable_type', 'approvable_id']);
        });

        // 5. Proposals
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('pm_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'submitted', 'revision', 'accepted', 'rejected'])->default('submitted');
            $table->timestamps();

            $table->unique(['project_id', 'pm_id']);
        });

        // 6. Team Members
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_in_project')->default('Anggota Tim');
            $table->enum('status', ['invited', 'accepted', 'rejected'])->default('invited');
            $table->string('contract_file_path')->nullable();
            $table->string('contract_original_name')->nullable();
            $table->dateTime('invited_at');
            $table->dateTime('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        // 7. Milestones
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('order')->default(0);
            $table->decimal('progress', 5, 2)->default(0); // 0 to 100%
            $table->timestamps();
        });

        // 8. Tasks
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('milestone_id')->constrained('milestones')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['todo', 'in_progress', 'done'])->default('todo');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreignId('depends_on')->nullable()->constrained('tasks')->nullOnDelete();
            $table->timestamps();
        });

        // 9. Schedule Versions (Baseline & Revisions)
        Schema::create('schedule_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('label'); // e.g. "Baseline V1", "Revisi Jadwal Q2"
            $table->text('notes')->nullable();
            $table->boolean('is_baseline')->default(false);
            $table->json('snapshot')->nullable(); // JSON data of milestones & tasks at this moment
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 10. Change Requests
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['schedule', 'budget']);
            $table->text('reason');
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            $table->enum('change_kind', ['tambah', 'kurang'])->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        // 11. Budget Histories
        Schema::create('budget_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('change_request_id')->nullable()->constrained('change_requests')->nullOnDelete();
            $table->decimal('old_budget', 15, 2);
            $table->decimal('new_budget', 15, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 12. Deliverables Checklist
        Schema::create('deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_checked')->default(false);
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
        });

        // 13. Notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('info'); // info, success, warning, alert
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // 14. Audit Logs
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 15. Project Comments
        Schema::create('project_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_comments');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('deliverables');
        Schema::dropIfExists('budget_histories');
        Schema::dropIfExists('change_requests');
        Schema::dropIfExists('schedule_versions');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('proposals');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('document_templates');
    }
};


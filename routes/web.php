<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BastController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\CharterController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SIM Manajemen Proyek (TEFA & MK Manajemen Proyek)
|--------------------------------------------------------------------------
*/

// Landing Page Publik
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Projects Management
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create')->middleware('role:po,superadmin');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store')->middleware('role:po,superadmin');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit')->middleware('role:po,superadmin');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update')->middleware('role:po,superadmin');
    Route::post('/projects/{project}/open-bidding', [ProjectController::class, 'openBidding'])->name('projects.open_bidding');
    Route::post('/projects/{project}/close-bidding', [ProjectController::class, 'closeBidding'])->name('projects.close_bidding');
    Route::post('/projects/{project}/award', [ProjectController::class, 'award'])->name('projects.award');
    Route::post('/projects/{project}/update-template', [ProjectController::class, 'updateTemplate'])->name('projects.update_template');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy')->middleware('role:po,superadmin');

    // FASE 1: Bidding & Proposals
    Route::post('/projects/{project}/proposals', [ProposalController::class, 'store'])->name('proposals.store');
    Route::post('/proposals/{proposal}/revisi', [ProposalController::class, 'uploadRevision'])->name('proposals.upload_revision');
    Route::post('/proposals/{proposal}/review', [ProposalController::class, 'review'])->name('proposals.review');

    // FASE 2: Project Charter
    Route::post('/projects/{project}/charter', [CharterController::class, 'store'])->name('charter.store');
    Route::post('/projects/{project}/charter/review', [CharterController::class, 'review'])->name('charter.review');

    // FASE 2: Undangan Tim & Kontrak Kerja
    Route::post('/projects/{project}/team/invite', [TeamController::class, 'invite'])->name('team.invite');
    Route::get('/team-invites/{teamMember}', [TeamController::class, 'showInvite'])->name('team.show_invite');
    Route::post('/team-invites/{teamMember}/respond', [TeamController::class, 'respond'])->name('team.respond');

    // FASE 2: Penjadwalan & Task
    Route::get('/projects/{project}/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/projects/{project}/milestones', [ScheduleController::class, 'storeMilestone'])->name('milestones.store');
    Route::post('/projects/{project}/milestones/reorder', [ScheduleController::class, 'reorderMilestones'])->name('milestones.reorder');
    Route::put('/milestones/{milestone}', [ScheduleController::class, 'updateMilestone'])->name('milestones.update');
    Route::delete('/milestones/{milestone}', [ScheduleController::class, 'destroyMilestone'])->name('milestones.destroy');
    Route::post('/projects/{project}/baseline', [ScheduleController::class, 'saveBaseline'])->name('schedules.save_baseline');
    Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update_status');
    Route::post('/tasks/{task}/progress', [TaskController::class, 'updateProgress'])->name('tasks.update_progress');
    Route::get('/tasks/{task}/attachment', [TaskController::class, 'downloadAttachment'])->name('tasks.download_attachment');

    // FASE 2: Permohonan Perubahan (Jadwal & Dana)
    Route::post('/projects/{project}/change-requests', [ChangeRequestController::class, 'store'])->name('change_requests.store');
    Route::post('/change-requests/{changeRequest}/review', [ChangeRequestController::class, 'review'])->name('change_requests.review');

    // FASE 3: BAST & Penyelesaian
    Route::post('/projects/{project}/bast', [BastController::class, 'uploadBast'])->name('bast.upload');
    Route::post('/projects/{project}/bast/review', [BastController::class, 'reviewBast'])->name('bast.review');

    // Generic Document Download & Komentar Diskusi
    Route::get('/documents/{document}/download', [DocumentDownloadController::class, 'download'])->name('documents.download');
    Route::post('/projects/{project}/comments', [CommentController::class, 'store'])->name('comments.store');

    // Template Dokumen
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store')->middleware('role:po,superadmin');
    Route::get('/templates/{template}/download', [TemplateController::class, 'download'])->name('templates.download');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy')->middleware('role:po,superadmin');

    // Kelola User (Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.update_role');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit_logs.index');
    });

    // In-app Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read_all');
    Route::delete('/notifications/clear-all', [NotificationController::class, 'clearAll'])->name('notifications.clear_all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
});

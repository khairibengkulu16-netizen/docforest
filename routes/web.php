<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\PermissionRequestController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RiskDashboardController;
use App\Http\Controllers\ConflictIncidentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;

Route::get('/', fn () => redirect()->route('login'));

Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('register', [AuthController::class, 'showRegister'])->name('register');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/home', [RiskDashboardController::class, 'dashboard'])->name('home');
    Route::get('/peta-risiko', [RiskDashboardController::class, 'map'])->name('risk.map');
    Route::get('/cari', [SearchController::class, 'suggest'])->name('search.suggest');
    Route::get('/analitik', [RiskDashboardController::class, 'analytics'])->name('risk.analytics');
    Route::get('/prediksi-ml', [RiskDashboardController::class, 'prediction'])->name('risk.prediction');
    Route::post('/prediksi-ml/jalankan', [RiskDashboardController::class, 'runPrediction'])->name('risk.prediction.run');
    Route::get('/prediksi-ml/status', [RiskDashboardController::class, 'trainStatus'])->name('risk.prediction.status');
    Route::resource('data-konflik', ConflictIncidentController::class)->parameters(['data-konflik' => 'incident'])->names('incidents');
    Route::get('/laporan-risiko/ekspor', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan-risiko/{tab?}', [ReportController::class, 'index'])->name('risk.reports');

    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/personal', [DocumentController::class, 'personal'])->name('documents.personal');
    Route::get('documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::get('documents/{document}/inline', [DocumentController::class, 'inline'])->name('documents.inline');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}/delete', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::post('permission-requests', [PermissionRequestController::class, 'store'])->name('permission_requests.store');
    Route::post('permission-requests/{request}/approve', [PermissionRequestController::class, 'approve'])->name('permission_requests.approve');
    Route::post('permission-requests/{request}/reject', [PermissionRequestController::class, 'reject'])->name('permission_requests.reject');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark_all_read');
    Route::post('notifications/{notification}/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark_read');

    Route::get('admin/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('admin/users/{user}/approve', [AdminController::class, 'approveUser'])->name('admin.users.approve');
    Route::post('admin/users/{user}/delete', [AdminController::class, 'deleteUser'])->name('admin.users.delete');
    Route::get('admin/approvals', [AdminController::class, 'approvals'])->name('admin.approvals');
    Route::get('admin/documents', [AdminController::class, 'documents'])->name('admin.documents');
    Route::post('admin/documents/{document}/delete', [AdminController::class, 'deleteDocument'])->name('admin.documents.delete');

    Route::get('profile/edit', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
});

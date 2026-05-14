<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\FactoryController;
use App\Http\Controllers\HospitalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentZoneController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\FeedbackController;

Route::get('/', function () {
    return view('welcome');
});

// Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// AJAX search routes (outside auth middleware for better performance)
Route::get('/hospitals/search', [HospitalController::class, 'search'])->name('hospitals.search');
Route::get('/factories/search', [FactoryController::class, 'search'])->name('factories.search');
Route::get('/waste-types/search', [\App\Http\Controllers\WasteTypeController::class, 'search'])->name('waste-types.search');
Route::get('/users/search', [\App\Http\Controllers\UserController::class, 'search'])->name('users.search');
Route::get('/suppliers/search', [\App\Http\Controllers\SupplierController::class, 'search'])->name('suppliers.search');
Route::get('/vehicles/search', [\App\Http\Controllers\CarController::class, 'search'])->name('vehicles.search');
Route::get('/transactions/search', [\App\Http\Controllers\TransactionController::class, 'search'])->name('transactions.search');

// Global search route
Route::get('/api/global-search', [\App\Http\Controllers\GlobalSearchController::class, 'search'])->name('api.global-search');

// Protected Routes (require authentication)
Route::middleware(['auth'])->group(function () {
    // Dashboard Route
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/clear-cache', [\App\Http\Controllers\DashboardController::class, 'clearCache'])->name('dashboard.clear-cache');

    // User Management Routes
    Route::resource('users', \App\Http\Controllers\UserController::class);
    Route::post('/users/{user}/toggle-status', [\App\Http\Controllers\UserController::class, 'toggleStatus'])->name('users.toggle-status');

    // Supplier Routes
    Route::resource('suppliers', \App\Http\Controllers\SupplierController::class);
    Route::post('/suppliers/{supplier}/toggle-status', [\App\Http\Controllers\SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');

    // Hospital Routes
    Route::resource('hospitals', HospitalController::class);

    // Factory Routes
    Route::resource('factories', FactoryController::class);

    // Waste Types Routes
    Route::resource('waste-types', \App\Http\Controllers\WasteTypeController::class);

    // Transaction Routes
    Route::resource('transactions', \App\Http\Controllers\TransactionController::class);
    Route::post('/transactions/{transaction}/request-edit', [\App\Http\Controllers\TransactionController::class, 'requestEdit'])->name('transactions.request-edit');
    Route::post('/transactions/{transaction}/approve-edit', [\App\Http\Controllers\TransactionController::class, 'approveEdit'])->name('transactions.approve-edit');
    Route::post('/transactions/{transaction}/complete-edit', [\App\Http\Controllers\TransactionController::class, 'completeEdit'])->name('transactions.complete-edit');
    Route::post('/transactions/{transaction}/details', [\App\Http\Controllers\TransactionController::class, 'addDetail'])->name('transactions.add-detail');
    Route::put('/transactions/{transaction}/details/{detail}', [\App\Http\Controllers\TransactionController::class, 'updateDetail'])->name('transactions.update-detail');
    Route::delete('/transactions/{transaction}/details/{detail}', [\App\Http\Controllers\TransactionController::class, 'deleteDetail'])->name('transactions.delete-detail');
    Route::post('/transactions/{transaction}/signatures', [\App\Http\Controllers\TransactionController::class, 'addSignature'])->name('transactions.add-signature');

    // Vehicle Routes
    Route::resource('vehicles', \App\Http\Controllers\CarController::class)->parameters(['vehicles' => 'car']);
    Route::post('/vehicles/{car}/toggle-status', [\App\Http\Controllers\CarController::class, 'toggleStatus'])->name('vehicles.toggle-status');
    
    // Explicit DELETE route for debugging
    Route::delete('/vehicles/{id}', [\App\Http\Controllers\CarController::class, 'destroy'])->name('vehicles.destroy.explicit');

    // Tank Routes
    Route::resource('tanks', \App\Http\Controllers\TankController::class);
    Route::post('/tanks/{tank}/generate-qr', [\App\Http\Controllers\TankController::class, 'generateQR'])->name('tanks.generate-qr');
    Route::post('/tanks/{tank}/print-qr', [\App\Http\Controllers\TankController::class, 'printQR'])->name('tanks.print-qr');

    // Printer Routes
    Route::resource('printers', \App\Http\Controllers\PrinterController::class);
    Route::post('/printers/{printer}/generate-qr', [\App\Http\Controllers\PrinterController::class, 'generateQR'])->name('printers.generate-qr');
    Route::post('/printers/{printer}/print-qr', [\App\Http\Controllers\PrinterController::class, 'printQR'])->name('printers.print-qr');

    // Scale Routes
    Route::resource('scales', \App\Http\Controllers\ScaleController::class);
    Route::post('/scales/{scale}/generate-qr', [\App\Http\Controllers\ScaleController::class, 'generateQR'])->name('scales.generate-qr');
    Route::post('/scales/{scale}/print-qr', [\App\Http\Controllers\ScaleController::class, 'printQR'])->name('scales.print-qr');

    // Inverter Routes
    Route::resource('inverters', \App\Http\Controllers\InverterController::class);
    Route::post('/inverters/{inverter}/generate-qr', [\App\Http\Controllers\InverterController::class, 'generateQR'])->name('inverters.generate-qr');
    Route::post('/inverters/{inverter}/print-qr', [\App\Http\Controllers\InverterController::class, 'printQR'])->name('inverters.print-qr');

    // Parent Zone Routes
    Route::resource('parent-zones', ParentZoneController::class);

    // QR Codes Routes
    Route::resource('qr-codes', \App\Http\Controllers\QrCodeController::class);

    // Reports Routes
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/daily', [\App\Http\Controllers\ReportController::class, 'dailyReport'])->name('reports.daily');
    Route::get('/reports/monthly', [\App\Http\Controllers\ReportController::class, 'monthlyReport'])->name('reports.monthly');
    Route::get('/reports/waste-type', [\App\Http\Controllers\ReportController::class, 'wasteTypeReport'])->name('reports.waste-type');
    Route::get('/reports/performance', [\App\Http\Controllers\ReportController::class, 'performanceReport'])->name('reports.performance');
    Route::get('/reports/export', [\App\Http\Controllers\ReportController::class, 'exportReport'])->name('reports.export');

    // Help Route
    Route::get('/help', function () {
        return view('help.index');
    })->name('help.index');

    Route::prefix('feedback')->name('feedback.')->group(function () {
        Route::get('/mine', [FeedbackController::class, 'mine'])->name('mine');
        Route::get('/create', [FeedbackController::class, 'create'])->name('create');
        Route::post('/', [FeedbackController::class, 'store'])->name('store');
        Route::get('/attachments/{attachment}/download', [FeedbackController::class, 'downloadAttachment'])->name('attachments.download');
        Route::delete('/attachments/{attachment}', [FeedbackController::class, 'destroyAttachment'])->name('attachments.destroy');
        Route::get('/admin', [FeedbackController::class, 'adminIndex'])->name('admin.index');
        Route::get('/admin/{ticket}/edit', [FeedbackController::class, 'adminEdit'])->name('admin.edit');
        Route::put('/admin/{ticket}', [FeedbackController::class, 'adminUpdate'])->name('admin.update');
        Route::get('/{ticket}', [FeedbackController::class, 'show'])->name('show');
    });

    // Settings Routes
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/maintenance', [SettingsController::class, 'maintenance'])->name('settings.maintenance');
    Route::post('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
    Route::post('/settings/display', [SettingsController::class, 'updateDisplay'])->name('settings.display');
    Route::post('/settings/security', [SettingsController::class, 'updateSecurity'])->name('settings.security');
    Route::get('/settings/export-data', [SettingsController::class, 'exportData'])->name('settings.export-data');
    Route::post('/settings/clear-data', [SettingsController::class, 'clearData'])->name('settings.clear-data');
    Route::post('/settings/clear-cache', [SettingsController::class, 'clearCache'])->name('settings.clear-cache');
    Route::post('/settings/maintenance/optimize-clear', [SettingsController::class, 'optimizeClear'])->name('settings.maintenance.optimize-clear');
    Route::post('/settings/maintenance/queue-restart', [SettingsController::class, 'queueRestart'])->name('settings.maintenance.queue-restart');
    Route::post('/settings/maintenance/clear-logs', [SettingsController::class, 'clearLogs'])->name('settings.maintenance.clear-logs');
    Route::post('/settings/maintenance/telescope/prune', [SettingsController::class, 'telescopePrune'])->name('settings.maintenance.telescope.prune');
    Route::post('/settings/maintenance/telescope/clear', [SettingsController::class, 'telescopeClear'])->name('settings.maintenance.telescope.clear');
    Route::post('/settings/maintenance/archive-transactions', [SettingsController::class, 'archiveTransactions'])->name('settings.maintenance.archive-transactions');
    Route::post('/settings/maintenance/archive-transactions/start', [SettingsController::class, 'archiveTransactionsStart'])->name('settings.maintenance.archive-transactions-start');
    Route::post('/settings/maintenance/archive-transactions/step', [SettingsController::class, 'archiveTransactionsStep'])->name('settings.maintenance.archive-transactions-step');
    
    
    // Backup Management Routes
    Route::get('/settings/backup', [SettingsController::class, 'backup'])->name('settings.backup');
    Route::post('/settings/backup/create', [SettingsController::class, 'createBackup'])->name('settings.backup.create');
    Route::get('/settings/backup/download/{filename}', [SettingsController::class, 'downloadBackup'])->name('settings.backup.download');
    Route::delete('/settings/backup/{filename}', [SettingsController::class, 'deleteBackup'])->name('settings.backup.delete');
    
    // Audit Log Routes
    Route::get('/settings/audit-log', [SettingsController::class, 'auditLog'])->name('settings.audit-log');
    
    // System Information Routes
    Route::get('/settings/system-info', [SettingsController::class, 'systemInfo'])->name('settings.system-info');
    
    // System Health Monitoring Routes
    Route::get('/system-health', [SystemHealthController::class, 'index'])->name('system-health.index');
    Route::get('/api/system-health/data', [SystemHealthController::class, 'getHealthData'])->name('system-health.data');
    Route::get('/api/system-health/slow-queries', [SystemHealthController::class, 'getSlowQueries'])->name('system-health.slow-queries');
    Route::get('/api/system-health/performance-chart', [SystemHealthController::class, 'getPerformanceChart'])->name('system-health.performance-chart');
    Route::get('/api/system-health/database-performance', [SystemHealthController::class, 'getDatabasePerformance'])->name('system-health.database-performance');
    
    // Notification Routes
    Route::get('/api/notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
    Route::get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('api.notifications.unread-count');
    Route::post('/api/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('api.notifications.mark-read');
    Route::post('/api/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('api.notifications.mark-all-read');
    Route::delete('/api/notifications/{id}', [NotificationController::class, 'destroy'])->name('api.notifications.destroy');
    
    // Test route for notifications
    Route::get('/test-notification', function () {
        if (!Auth::check()) {
            return response()->json(['error' => 'Not authenticated'], 401);
        }
        
        $user = Auth::user();
        
        $notifications = \App\Models\Notification::forUser($user->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        $unreadCount = \App\Models\Notification::forUser($user->id)->unread()->count();
        
        return response()->json([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'total_notifications' => $notifications->count()
        ]);
    });
});
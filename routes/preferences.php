<?php

declare(strict_types=1);

use App\Http\Controllers\PanelPreferenceController;
use App\Http\Controllers\SidebarPreferenceController;
use Illuminate\Support\Facades\Route;

// Include from routes/web.php:  require __DIR__.'/preferences.php';

Route::middleware(['auth', 'throttle:60,1'])->group(function (): void {
    Route::patch('/preferences/sidebar', SidebarPreferenceController::class)->name('preferences.sidebar.update');
    Route::patch('/preferences/panels', PanelPreferenceController::class)->name('preferences.panels.update');
});

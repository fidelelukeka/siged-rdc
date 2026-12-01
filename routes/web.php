<?php

use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::get('audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index');

    // Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])
    //     ->name('audit-logs.show');
    
    Route::get('audit-logs/{auditLog:uuid}', [AuditLogController::class, 'show'])
    ->name('audit-logs.show');
});

require __DIR__.'/settings.php';

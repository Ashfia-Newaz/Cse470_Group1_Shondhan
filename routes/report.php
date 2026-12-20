<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReportController;

Route::middleware(['auth'])->group(function () {

    // User report page
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    // Submit a report
    Route::post('/reports', [ReportController::class, 'store'])
        ->name('reports.store');

    // Block a user
    Route::post('/reports/block', [ReportController::class, 'block'])
        ->name('reports.block');

    // Unblock a user
    Route::delete('/reports/unblock/{id}', [ReportController::class, 'unblock'])
        ->name('reports.unblock');

    // Admin report management
    Route::get('/admin/reports', [ReportController::class, 'adminIndex'])
        ->name('admin.reports.index');

    // Admin accepts or rejects a report
    Route::post('/admin/reports/{id}/review', [ReportController::class, 'review'])
        ->name('admin.reports.review');
});

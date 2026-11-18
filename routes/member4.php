<?php

use App\Http\Controllers\CaseCommentController;
use App\Http\Controllers\CaseTipController;
use App\Http\Controllers\OfficialVerificationController;
use Illuminate\Support\Facades\Route;

// Member 4: F16 Official Verification, F17 Comments and Anonymous Tips
// Loaded from routes/web.php with: require __DIR__.'/member4.php';

Route::middleware('auth')->group(function () {
    // F16 user side
    Route::get('/verification', [OfficialVerificationController::class, 'create'])->name('verification.create');
    Route::post('/verification', [OfficialVerificationController::class, 'store'])->name('verification.store');

    // F16 admin side (controller checks role = admin)
    Route::get('/admin/verifications', [OfficialVerificationController::class, 'adminIndex'])->name('verification.admin');
    Route::get('/admin/verifications/{verification}/proof', [OfficialVerificationController::class, 'proof'])->name('verification.proof');
    Route::patch('/admin/verifications/{verification}/approve', [OfficialVerificationController::class, 'approve'])->name('verification.approve');
    Route::patch('/admin/verifications/{verification}/reject', [OfficialVerificationController::class, 'reject'])->name('verification.reject');

    // F17 comments
    Route::post('/cases/{caseId}/comments', [CaseCommentController::class, 'store'])->whereNumber('caseId')->name('feedback.comments.store');
    Route::delete('/comments/{comment}', [CaseCommentController::class, 'destroy'])->name('feedback.comments.destroy');

    // F17 tips: private list for owner/officials/admin
    Route::get('/cases/{caseId}/tips', [CaseTipController::class, 'index'])->whereNumber('caseId')->name('feedback.tips.index');
    Route::patch('/tips/{tip}/status', [CaseTipController::class, 'updateStatus'])->name('feedback.tips.status');
});

// Anyone can read comments and send a tip (tips are throttled against spam)
Route::get('/cases/{caseId}/discussion', [CaseCommentController::class, 'index'])->whereNumber('caseId')->name('feedback.discussion');
Route::post('/cases/{caseId}/tips', [CaseTipController::class, 'store'])->whereNumber('caseId')->middleware('throttle:5,1')->name('feedback.tips.store');

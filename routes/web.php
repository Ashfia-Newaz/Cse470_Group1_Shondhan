<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\MissingCaseController;

Route::resource('cases', MissingCaseController::class)
    ->only(['index', 'create', 'store', 'show']);

use App\Http\Controllers\CaseVerificationController;

Route::get('/verify/cases', [CaseVerificationController::class, 'index'])->name('verify.index');
Route::patch('/verify/cases/{case}/approve', [CaseVerificationController::class, 'approve'])->name('verify.approve');
Route::patch('/verify/cases/{case}/reject', [CaseVerificationController::class, 'reject'])->name('verify.reject');
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\MissingCaseController;

Route::resource('cases', MissingCaseController::class)
    ->only(['index', 'create', 'store', 'show']);
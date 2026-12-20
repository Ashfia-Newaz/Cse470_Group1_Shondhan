<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaseStatusController;
use App\Http\Controllers\CaseVerificationController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\MissingCaseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FoundPersonController;
use App\Http\Controllers\MatchReviewController;
use App\Http\Controllers\MatchSuggestionController;
use App\Http\Controllers\SearchDriveController;
use App\Http\Controllers\SearchZoneController;
use App\Http\Controllers\SightingController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');

// ---------- Login / Register (guests only) ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- Member 1: Case Management ----------
// F1: Missing Person Report Management
// Reporting a case needs login so we know who the reporter is
Route::resource('cases', MissingCaseController::class)
    ->only(['create', 'store', 'edit', 'update', 'destroy'])->middleware('auth');
Route::resource('cases', MissingCaseController::class)
    ->only(['index', 'show']);

// F3: Case Lifecycle Tracking (reporter moves the case forward)
Route::patch('/cases/{case}/status', [CaseStatusController::class, 'update'])
    ->middleware('auth')->name('cases.status');

// F4: Case Poster with QR Code
Route::get('/cases/{case}/poster', [\App\Http\Controllers\CasePosterController::class, 'show'])
    ->name('cases.poster');

// F5: Reunion Stories
Route::controller(\App\Http\Controllers\ReunionStoryController::class)->group(function () {
    Route::get('/stories', 'index')->name('stories.index');
    Route::get('/stories/{story}', 'show')->name('stories.show');
    Route::middleware('auth')->group(function () {
        Route::get('/cases/{case}/story', 'create')->name('stories.create');
        Route::post('/cases/{case}/story', 'store')->name('stories.store');
        Route::delete('/stories/{story}', 'destroy')->name('stories.destroy');
    });
    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::get('/admin/stories', 'adminIndex')->name('stories.admin');
        Route::patch('/admin/stories/{story}/approve', 'approve')->name('stories.approve');
        Route::patch('/admin/stories/{story}/reject', 'reject')->name('stories.reject');
    });
});

// F2: Case Verification Workflow (officials and admins only)
Route::middleware(['auth', 'role:official,admin'])->group(function () {
    Route::get('/verify/cases', [CaseVerificationController::class, 'index'])->name('verify.index');
    Route::patch('/verify/cases/{case}/approve', [CaseVerificationController::class, 'approve'])->name('verify.approve');
    Route::patch('/verify/cases/{case}/reject', [CaseVerificationController::class, 'reject'])->name('verify.reject');
});

// ---------- Member 3: Community module ----------
// Anyone can browse; joining, posting and managing need login.
Route::get('/communities', [CommunityController::class, 'index'])->name('communities.index');
Route::get('/drives', [SearchDriveController::class, 'index'])->name('drives.index');

Route::middleware('auth')->group(function () {
    // F14: Area Communities and Discussions
    Route::get('/communities/create', [CommunityController::class, 'create'])->name('communities.create');
    Route::post('/communities', [CommunityController::class, 'store'])->name('communities.store');
    Route::post('/communities/{community}/join', [CommunityController::class, 'join'])->name('communities.join');
    Route::post('/communities/{community}/leave', [CommunityController::class, 'leave'])->name('communities.leave');
    Route::delete('/communities/{community}', [CommunityController::class, 'destroy'])->name('communities.destroy');
    Route::post('/communities/{community}/discussions', [DiscussionController::class, 'store'])->name('discussions.store');
    Route::post('/discussions/{discussion}/replies', [DiscussionController::class, 'reply'])->name('discussions.reply');
    Route::delete('/discussions/{discussion}', [DiscussionController::class, 'destroy'])->name('discussions.destroy');

    // F15: Search Drive Management
    Route::get('/drives/create', [SearchDriveController::class, 'create'])->name('drives.create');
    Route::post('/drives', [SearchDriveController::class, 'store'])->name('drives.store');
    Route::post('/drives/{drive}/volunteer', [SearchDriveController::class, 'volunteer'])->name('drives.volunteer');
    Route::post('/drives/{drive}/withdraw', [SearchDriveController::class, 'withdraw'])->name('drives.withdraw');
    Route::delete('/drives/{drive}', [SearchDriveController::class, 'destroy'])->name('drives.destroy');
    Route::patch('/zones/{zone}/assign', [SearchZoneController::class, 'assign'])->name('zones.assign');
    Route::patch('/zones/{zone}/toggle', [SearchZoneController::class, 'toggle'])->name('zones.toggle');
});

// F11: Case and Sighting Map View (anyone can see it)
Route::get('/map', [MapController::class, 'index'])->name('map.index');
// F12: Area Feed with Search and Filters (anyone can see it)
Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');

// F13: Follow System (login needed)
Route::middleware('auth')->group(function () {
    Route::get('/following', [FollowController::class, 'index'])->name('follows.index');
    Route::post('/follows', [FollowController::class, 'store'])->name('follows.store');
    Route::delete('/follows', [FollowController::class, 'destroy'])->name('follows.destroy');
});

// Placed after /create routes so "create" is not read as an id
Route::get('/communities/{community}', [CommunityController::class, 'show'])->name('communities.show');
Route::get('/discussions/{discussion}', [DiscussionController::class, 'show'])->name('discussions.show');
Route::get('/drives/{drive}', [SearchDriveController::class, 'show'])->name('drives.show');

// ---------- Member 2: Sightings and Matching ----------
// F6: Sighting Reports (anyone can browse; reporting needs login)
Route::get('/sightings', [SightingController::class, 'index'])->name('sightings.index');
Route::middleware('auth')->group(function () {
    Route::get('/sightings/create', [SightingController::class, 'create'])->name('sightings.create');
    Route::post('/sightings', [SightingController::class, 'store'])->name('sightings.store');
    Route::get('/sightings/{sighting}/edit', [SightingController::class, 'edit'])->name('sightings.edit');
    Route::put('/sightings/{sighting}', [SightingController::class, 'update'])->name('sightings.update');
    Route::delete('/sightings/{sighting}', [SightingController::class, 'destroy'])->name('sightings.destroy');
});
Route::get('/sightings/{sighting}', [SightingController::class, 'show'])->name('sightings.show');


// F7: Found Person Posts (anyone can browse; posting needs login)
Route::get('/found-persons', [FoundPersonController::class, 'index'])->name('found-persons.index');
Route::middleware('auth')->group(function () {
    Route::get('/found-persons/create', [FoundPersonController::class, 'create'])->name('found-persons.create');
    Route::post('/found-persons', [FoundPersonController::class, 'store'])->name('found-persons.store');
    Route::get('/found-persons/{foundPerson}/edit', [FoundPersonController::class, 'edit'])->name('found-persons.edit');
    Route::put('/found-persons/{foundPerson}', [FoundPersonController::class, 'update'])->name('found-persons.update');
    Route::delete('/found-persons/{foundPerson}', [FoundPersonController::class, 'destroy'])->name('found-persons.destroy');
});
Route::get('/found-persons/{foundPerson}', [FoundPersonController::class, 'show'])->name('found-persons.show');

// F8: Smart Match Suggestions (only the family, officials and admins see matches)
Route::middleware('auth')->group(function () {
    Route::get('/matches', [MatchSuggestionController::class, 'index'])->name('matches.index');
    Route::get('/cases/{case}/matches', [MatchSuggestionController::class, 'forCase'])->name('matches.case');

    // F9: Match Review and Confirmation (family, officials and admins)
    Route::post('/matches/{match}/confirm', [MatchReviewController::class, 'confirm'])->name('matches.confirm');
    Route::post('/matches/{match}/reject', [MatchReviewController::class, 'reject'])->name('matches.reject');
});

// F10: User Profile and Helper Points (anyone can see the leaderboard and public profiles)
Route::get('/leaderboard', [ProfileController::class, 'leaderboard'])->name('leaderboard');
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'mine'])->name('profile.mine');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
Route::get('/users/{user}', [ProfileController::class, 'show'])->name('profile.show');
require __DIR__.'/member4.php';
require __DIR__.'/report.php';
require __DIR__.'/notifications.php';
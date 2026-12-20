<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use App\Models\ReunionStory;
use Illuminate\Http\Request;

// F5: Front Page (urgent cases and reunion stories)
class HomeController extends Controller
{
    public function index(Request $request)
    {
        return view('welcome', [
            'urgentCases'    => MissingCase::urgent()->with('area')->latest('last_seen_at')->take(6)->get(),
            'stories'        => ReunionStory::published()->with('missingCase.area')->take(3)->get(),
            // Only admins see how many stories are waiting
            'pendingStories' => $request->user()?->isAdmin() ? ReunionStory::where('status', 'pending')->count() : 0,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SearchZone;
use Illuminate\Http\Request;

// F15: Search Drive Management — assigning and covering zones
class SearchZoneController extends Controller
{
    // Organizer assigns a volunteer to a zone (or clears it with an empty value)
    public function assign(Request $request, SearchZone $zone)
    {
        $drive = $zone->drive;
        abort_unless($drive->isOrganizer($request->user()), 403);

        $data = $request->validate(['assigned_to' => 'nullable|integer']);
        $userId = $data['assigned_to'] ?? null;

        // Only people who volunteered for this drive can be assigned
        if ($userId && ! $drive->volunteers()->where('user_id', $userId)->exists()) {
            return back()->with('error', 'That person has not volunteered for this drive.');
        }

        $zone->update(['assigned_to' => $userId]);

        return back()->with('success', 'Zone "'.$zone->name.'" updated.');
    }

    // Organizer or the assigned volunteer marks a zone covered / not covered
    public function toggle(Request $request, SearchZone $zone)
    {
        abort_unless($zone->canBeMarkedBy($request->user()), 403);

        $zone->toggleCovered(); // also refreshes the drive status

        return back()->with('success', 'Zone "'.$zone->name.'" marked '
            .($zone->is_covered ? 'covered' : 'not covered').'.');
    }
}

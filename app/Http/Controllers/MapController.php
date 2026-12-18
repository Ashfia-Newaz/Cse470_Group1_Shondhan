<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use App\Models\Sighting;
use Illuminate\Http\Request;

// F11: Case and Sighting Map View (Leaflet + OpenStreetMap)
class MapController extends Controller
{
    // Cases have no exact coordinates, so a case pin goes at the centre of its area (approximate)
    public const AREA_CENTRES = [
        'Adabor' => [23.7746, 90.3537], 'Badda' => [23.7806, 90.4266], 'Banani' => [23.7937, 90.4066],
        'Cantonment' => [23.8223, 90.4016], 'Dhanmondi' => [23.7461, 90.3742], 'Gulshan' => [23.7808, 90.4167],
        'Hazaribagh' => [23.7362, 90.3570], 'Jatrabari' => [23.7104, 90.4349], 'Kafrul' => [23.7868, 90.3814],
        'Kamrangirchar' => [23.7189, 90.3714], 'Khilgaon' => [23.7516, 90.4277], 'Lalbagh' => [23.7185, 90.3880],
        'Mirpur' => [23.8223, 90.3654], 'Mohammadpur' => [23.7662, 90.3589], 'Motijheel' => [23.7330, 90.4172],
        'Pallabi' => [23.8306, 90.3580], 'Ramna' => [23.7380, 90.3990], 'Rampura' => [23.7613, 90.4200],
        'Sabujbagh' => [23.7395, 90.4362], 'Shah Ali' => [23.7956, 90.3536], 'Shyampur' => [23.6926, 90.4413],
        'Tejgaon' => [23.7639, 90.3929], 'Uttara' => [23.8759, 90.3795], 'Uttarkhan' => [23.8829, 90.4235],
        'Wari' => [23.7187, 90.4196],
    ];

    // Cases that are still open (the person is not found yet)
    public const OPEN_STATUSES = ['active', 'sighting'];

    public function index(Request $request)
    {
        $caseId = $request->integer('case') ?: null;
        $lastWeek = $request->boolean('recent');

        // Sighting pins: exact map points saved by F6. Only for public cases, not rejected sightings.
        $sightings = Sighting::query()
            ->with('missingCase')
            ->where('status', '!=', 'rejected')
            ->whereHas('missingCase', fn ($q) => $q->whereNotIn('status', ['pending', 'rejected']))
            ->when($caseId, fn ($q) => $q->where('case_id', $caseId))
            ->when($lastWeek, fn ($q) => $q->where('sighting_time', '>=', now()->subDays(7)))
            ->latest('sighting_time')
            ->get();

        // Case pins: open cases, placed at their area centre
        $cases = MissingCase::query()
            ->with('area')
            ->whereIn('status', self::OPEN_STATUSES)
            ->when($caseId, fn ($q) => $q->where('id', $caseId))
            ->when($lastWeek, fn ($q) => $q->where('last_seen_at', '>=', now()->subDays(7)))
            ->latest()
            ->get();

        return view('map.index', [
            'pins' => array_merge($this->casePins($cases), $this->sightingPins($sightings)),
            'caseOptions' => MissingCase::whereIn('status', self::OPEN_STATUSES)->orderBy('full_name')->get(['id', 'full_name']),
            'caseId' => $caseId,
            'lastWeek' => $lastWeek,
        ]);
    }

    private function casePins($cases): array
    {
        $pins = [];
        foreach ($cases as $case) {
            $centre = self::AREA_CENTRES[$case->area->area_name ?? ''] ?? null;
            if (! $centre) {
                continue; // no area, so we cannot place it
            }
            // Small fixed offset so several cases in one area do not sit on the same spot
            $offset = (($case->id % 7) - 3) * 0.0015;
            $pins[] = [
                'type' => 'case',
                'lat' => $centre[0] + $offset,
                'lng' => $centre[1] - $offset,
                'title' => $case->full_name.' ('.$case->age.')',
                'text' => 'Missing · last seen in '.$case->area->area_name.' (approximate)',
                'url' => route('cases.show', $case),
            ];
        }

        return $pins;
    }

    private function sightingPins($sightings): array
    {
        return $sightings->map(fn (Sighting $s) => [
            'type' => 'sighting',
            'lat' => (float) $s->latitude,
            'lng' => (float) $s->longitude,
            'title' => 'Sighting: '.$s->missingCase->full_name,
            'text' => $s->sighting_time->format('d M Y, h:i A').($s->location_text ? ' · '.$s->location_text : ''),
            'url' => route('sightings.show', $s),
        ])->all();
    }
}

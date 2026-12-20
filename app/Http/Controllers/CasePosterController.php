<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

// F4: Case Poster with QR Code
class CasePosterController extends Controller
{
    // Printable poster. The QR code opens the public case page.
    public function show(Request $request, MissingCase $case)
    {
        // Pending and rejected cases are private (same rule as the case page)
        abort_unless($case->canBeViewedBy($request->user()), 403);

        if (! $case->canHavePoster()) {
            return redirect()->route('cases.show', $case)
                ->with('error', 'A poster is only available while the case is active.');
        }

        $case->load('area');
        $caseUrl = route('cases.show', $case);

        return view('cases.poster', [
            'case'    => $case,
            'caseUrl' => $caseUrl,
            // SVG stays sharp in print. Level M still scans if the paper is a little damaged.
            'qrCode'  => QrCode::format('svg')->size(220)->margin(1)->errorCorrection('M')->generate($caseUrl),
        ]);
    }
}

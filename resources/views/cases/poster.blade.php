{{-- F4: Case Poster. A separate page without the navbar, sized for one A4 sheet. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster - {{ $case->full_name }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #E2E6EB; color: #17212B; font-family: Arial, "Nirmala UI", "Noto Sans Bengali", sans-serif; }

        .toolbar { text-align: center; padding: 16px; }
        .toolbar button, .toolbar a { display: inline-block; padding: 11px 18px; margin: 0 4px; border-radius: 8px; font: 600 15px Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #0F4C81; color: #fff; border: 1px solid #0F4C81; }
        .toolbar a { background: #fff; color: #17212B; border: 1px solid #C9D0D8; }

        .poster { width: 210mm; height: 296mm; margin: 0 auto 24px; background: #fff; display: flex; flex-direction: column; overflow: hidden; }
        .poster-head { background: #B3261E; color: #fff; text-align: center; padding: 7mm 10mm 6mm; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .poster-head .missing { font-size: 25mm; line-height: 1; font-weight: 900; letter-spacing: 3mm; margin-right: -3mm; }
        .poster-head .bangla { font-size: 9mm; line-height: 1.3; font-weight: 700; margin-top: 2mm; }

        .poster-body { flex: 1; min-height: 0; padding: 7mm 14mm 5mm; display: flex; flex-direction: column; align-items: center; overflow: hidden; }
        .photo, .no-photo { flex: 0 1 92mm; min-height: 45mm; } /* gets smaller when the text is long */
        .name, .basic, .details { flex: none; }
        .photo { max-width: 150mm; object-fit: contain; border: 1mm solid #17212B; }
        .no-photo { width: 76mm; border: 1mm solid #17212B; display: flex; align-items: center; justify-content: center; color: #56606B; font-size: 5mm; }
        .name { font-size: 12mm; line-height: 1.1; font-weight: 900; text-align: center; margin-top: 5mm; overflow-wrap: anywhere; }
        .name.long { font-size: 8mm; }
        .basic { font-size: 6mm; margin-top: 2mm; }

        .details { width: 100%; margin-top: 5mm; border-collapse: collapse; font-size: 4.6mm; line-height: 1.35; }
        .details th { width: 38mm; text-align: left; vertical-align: top; padding: 1.2mm 4mm 1.2mm 0; }
        .details td { vertical-align: top; padding: 1.2mm 0; overflow-wrap: anywhere; }

        .poster-foot { border-top: 1mm solid #B3261E; margin: 0 14mm; padding: 5mm 0 8mm; display: flex; align-items: center; gap: 8mm; }
        .qr { flex: none; width: 42mm; height: 42mm; }
        .qr svg { width: 100%; height: 100%; display: block; }
        .call { font-size: 8mm; line-height: 1.15; font-weight: 900; color: #B3261E; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .poster-foot p { font-size: 4.4mm; line-height: 1.4; margin-top: 2mm; }
        .poster-foot .link { font-size: 3.6mm; color: #56606B; overflow-wrap: anywhere; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .poster { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print or save as PDF</button>
        <a href="{{ $caseUrl }}">Back to case</a>
    </div>

    <main class="poster">
        <header class="poster-head">
            <div class="missing">MISSING</div>
            <div class="bangla" lang="bn">সন্ধান চাই</div>
        </header>

        <section class="poster-body">
            @if ($case->photoUrl())
                <img class="photo" src="{{ $case->photoUrl() }}" alt="Photo of {{ $case->full_name }}">
            @else
                <div class="no-photo">No photo available</div>
            @endif

            <h1 class="name {{ mb_strlen($case->full_name) > 24 ? 'long' : '' }}">{{ \Illuminate\Support\Str::limit($case->full_name, 80) }}</h1>
            <p class="basic">Age {{ $case->age }} · {{ ucfirst($case->gender) }}</p>

            <table class="details">
                <tr>
                    <th>Last seen</th>
                    <td>
                        {{ $case->last_seen_at->format('d M Y, h:i A') }}<br>
                        {{ \Illuminate\Support\Str::limit(collect([$case->last_seen_location, $case->area?->area_name])->filter()->join(', ') ?: 'Place unknown', 110) }}
                    </td>
                </tr>
                @if ($case->identifying_marks)
                    <tr><th>Marks</th><td>{{ \Illuminate\Support\Str::limit($case->identifying_marks, 120) }}</td></tr>
                @endif
                @if ($case->description)
                    <tr><th>Description</th><td>{{ \Illuminate\Support\Str::limit($case->description, 170) }}</td></tr>
                @endif
                @if ($case->gd_number)
                    <tr><th>GD number</th><td>{{ $case->gd_number }}</td></tr>
                @endif
            </table>
        </section>

        <footer class="poster-foot">
            <div class="qr">{!! $qrCode !!}</div>
            <div>
                <div class="call">Seen this person?</div>
                <p>Scan the code to report a sighting or send a private tip on Shondhan. In an emergency, call 999.</p>
                <p class="link">{{ $caseUrl }}</p>
            </div>
        </footer>
    </main>
</body>
</html>

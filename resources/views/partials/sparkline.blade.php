@php
    // A calm line: neutral grey, with an accent dot only on unusual days (UnusualDays). Missing days split the line
    // instead of being drawn as zero.
    $width = $width ?? 56;
    $height = $height ?? 16;
    $marks = $marks ?? [];
    $known = array_filter($series, fn ($value) => $value !== null);
    // Counts start at zero; a relative line (uptime) starts at its lowest value, so small dips show. A fixed scale
    // (page speed 0–100, uptime 95–100) keeps lines comparable between projects; values outside it sit on its edge.
    if (isset($scale)) {
        [$low, $high] = $scale;
    } else {
        $low = $known ? (($relative ?? false) ? min($known) : min(0, min($known))) : 0;
        $high = $known ? max($known) : 0;
    }
    $range = ($high - $low) ?: 1;
    $pad = $height > 20 ? 5 : 2;
    $count = count($series);
    $segments = [];
    $segment = [];
    $points = [];
    foreach ($series as $index => $value) {
        if ($value === null) {
            if ($segment) $segments[] = $segment;
            $segment = [];
            continue;
        }
        $clamped = min($high, max($low, $value));
        $point = [round($count > 1 ? $pad + $index * ($width - 2 * $pad) / ($count - 1) : $width / 2, 1), round($height - $pad - (($clamped - $low) / $range) * ($height - 2 * $pad), 1)];
        $points[$index] = $point;
        $segment[] = $point;
    }
    if ($segment) $segments[] = $segment;
    // Optional: shade runs of missing days (no data, not zero) and draw a baseline under the line.
    $gapRects = [];
    if (($gaps ?? false) && $count > 1) {
        $step = ($width - 2 * $pad) / ($count - 1);
        $start = null;
        // A run reaching the last day is today's report not in yet, not a gap.
        $lastKnown = array_key_last($known) ?? -1;
        foreach ([...array_slice($series, 0, $lastKnown + 1), 0] as $index => $value) {
            if ($value === null && $start === null) $start = $index;
            if ($value !== null && $start !== null) {
                $x = max(0, $pad + ($start - 0.5) * $step);
                $gapRects[] = [round($x, 1), round(min($width, $pad + ($index - 0.5) * $step) - $x, 1)];
                $start = null;
            }
        }
    }
@endphp
@if($segments && $count > 1)
<svg class="sparkline" viewBox="0 0 {{ $width }} {{ $height }}" width="{{ $width }}" height="{{ $height }}" aria-hidden="true" focusable="false">@foreach($gapRects as [$x, $w])<rect class="spark-gap" x="{{ $x }}" y="0" width="{{ $w }}" height="{{ $height }}"/>@endforeach @if($baseline ?? false)<line class="spark-base" x1="0" x2="{{ $width }}" y1="{{ $height - 0.5 }}" y2="{{ $height - 0.5 }}"/>@endif @foreach($segments as $line)@if(count($line) === 1)<circle class="spark-point" cx="{{ $line[0][0] }}" cy="{{ $line[0][1] }}" r="1.3"/>@else<polyline points="{{ collect($line)->map(fn ($point) => implode(',', $point))->implode(' ') }}"/>@endif @endforeach @foreach($marks as $index => $kind)@if(isset($points[$index]))<circle class="spark-mark is-{{ $kind }}" cx="{{ $points[$index][0] }}" cy="{{ $points[$index][1] }}" r="{{ $height > 20 ? 4 : 2.2 }}"/>@endif @endforeach</svg>
@endif

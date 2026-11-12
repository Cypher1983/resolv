<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $customer }} – Support report {{ $period }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 12px; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #cbd5e1; }
        .muted { color: #64748b; }
        .header { border-bottom: 2px solid #2a78d6; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 8px; text-transform: uppercase; color: #64748b; padding: 4px 6px; border-bottom: 1px solid #cbd5e1; }
        td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .num { text-align: right; }
        .tiles td { width: 16.6%; border: 1px solid #e2e8f0; padding: 8px; }
        .tile-label { font-size: 8px; text-transform: uppercase; color: #64748b; }
        .tile-value { font-size: 16px; font-weight: bold; margin-top: 2px; }
        .bar-track { background: #f1f5f9; height: 8px; width: 100%; }
        .bar { height: 8px; }
        .bar-created { background: #2a78d6; }
        .bar-resolved { background: #eb6834; }
        .legend span { display: inline-block; width: 8px; height: 8px; margin: 0 3px 0 10px; }
        .met { color: #047857; }
        .missed { color: #b91c1c; }
        .footer { margin-top: 18px; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
@php
    $hours = fn ($minutes) => $minutes === null ? '—' : number_format($minutes / 60, 1).' h';
    $percent = fn ($value) => $value === null ? '—' : rtrim(rtrim(number_format($value, 1), '0'), '.').'%';
    $maxVolume = max(1, collect($trend)->max(fn ($b) => max($b['created'], $b['resolved'])));
@endphp

<div class="header">
    <h1>{{ $customer }}</h1>
    <div class="muted">Support report · {{ $period }} ({{ \Carbon\Carbon::parse($from)->format('j M') }} – {{ \Carbon\Carbon::parse($to)->format('j M Y') }})</div>
</div>

<table class="tiles">
    <tr>
        <td><div class="tile-label">Tickets logged</div><div class="tile-value">{{ $summary['created'] }}</div></td>
        <td><div class="tile-label">Resolved</div><div class="tile-value">{{ $summary['resolved'] }}</div></td>
        <td><div class="tile-label">Open at month end</div><div class="tile-value">{{ count($open_tickets) }}</div></td>
        <td><div class="tile-label">SLA compliance</div><div class="tile-value">{{ $percent($summary['compliance']) }}</div><div class="muted">{{ $summary['met'] }} met · {{ $summary['missed'] }} missed</div></td>
        <td><div class="tile-label">Avg resolution</div><div class="tile-value">{{ $hours($summary['avg_resolution_minutes']) }}</div><div class="muted">business hours</div></td>
        <td><div class="tile-label">Satisfaction</div><div class="tile-value">{{ $summary['csat_average'] === null ? '—' : number_format($summary['csat_average'], 1).' / 5' }}</div><div class="muted">{{ $summary['csat_responses'] }} response(s)</div></td>
    </tr>
</table>

<h2>SLA by priority</h2>
@if (count($by_priority))
    <table>
        <thead><tr><th>Priority</th><th class="num">Resolved</th><th class="num">Met</th><th class="num">Missed</th><th class="num">Compliance</th><th class="num">Avg resolution</th></tr></thead>
        <tbody>
        @foreach ($by_priority as $row)
            <tr>
                <td>{{ $row['name'] }}</td>
                <td class="num">{{ $row['resolved'] }}</td>
                <td class="num">{{ $row['met'] }}</td>
                <td class="num">{{ $row['missed'] }}</td>
                <td class="num">{{ $percent($row['compliance']) }}</td>
                <td class="num">{{ $hours($row['avg_resolution_minutes']) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@else
    <p class="muted">No tickets were resolved this month.</p>
@endif

<h2>Week by week</h2>
<div class="legend muted"><span class="bar-created"></span>Logged <span class="bar-resolved"></span>Resolved</div>
<table>
    <thead><tr><th>Week starting</th><th style="width: 45%">Volume</th><th class="num">Logged</th><th class="num">Resolved</th><th class="num">SLA compliance</th></tr></thead>
    <tbody>
    @foreach ($trend as $bucket)
        <tr>
            <td>{{ $bucket['label'] }}</td>
            <td>
                <div class="bar-track">@if ($bucket['created'])<div class="bar bar-created" style="width: {{ round($bucket['created'] / $maxVolume * 100) }}%"></div>@endif</div>
                <div class="bar-track" style="margin-top: 2px">@if ($bucket['resolved'])<div class="bar bar-resolved" style="width: {{ round($bucket['resolved'] / $maxVolume * 100) }}%"></div>@endif</div>
            </td>
            <td class="num">{{ $bucket['created'] }}</td>
            <td class="num">{{ $bucket['resolved'] }}</td>
            <td class="num">{{ $percent($bucket['compliance']) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<h2>Tickets resolved in {{ $period }}</h2>
@if (count($resolved_tickets))
    <table>
        <thead><tr><th>Reference</th><th>Subject</th><th>Priority</th><th>Resolved</th><th class="num">Time taken</th><th>SLA</th></tr></thead>
        <tbody>
        @foreach ($resolved_tickets as $ticket)
            <tr>
                <td>{{ $ticket['reference'] }}</td>
                <td>{{ $ticket['subject'] }}</td>
                <td>{{ $ticket['priority'] }}</td>
                <td>{{ $ticket['resolved_on'] }}</td>
                <td class="num">{{ $ticket['business_hours'] === null ? '—' : $ticket['business_hours'].' h' }}</td>
                <td>
                    @if ($ticket['sla_met'] === true)<span class="met">Met</span>
                    @elseif ($ticket['sla_met'] === false)<span class="missed">Missed</span>
                    @else <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@else
    <p class="muted">No tickets were resolved this month.</p>
@endif

<h2>Tickets still open at month end</h2>
@if (count($open_tickets))
    <table>
        <thead><tr><th>Reference</th><th>Subject</th><th>Priority</th><th>Logged</th></tr></thead>
        <tbody>
        @foreach ($open_tickets as $ticket)
            <tr>
                <td>{{ $ticket['reference'] }}</td>
                <td>{{ $ticket['subject'] }}</td>
                <td>{{ $ticket['priority'] }}</td>
                <td>{{ $ticket['logged_on'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@else
    <p class="muted">No tickets were open at the end of the month.</p>
@endif

<p class="footer">
    Resolution times and SLA results count business hours only and exclude time spent waiting for your reply.
    Generated {{ $generated_at }} by {{ config('app.name') }}.
</p>
</body>
</html>

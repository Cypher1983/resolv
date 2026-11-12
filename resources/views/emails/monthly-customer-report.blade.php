@php
    $summary = $report['summary'];
    $compliance = $summary['compliance'] === null ? 'No SLA results' : rtrim(rtrim(number_format($summary['compliance'], 1), '0'), '.').'%';
    $resolution = $summary['avg_resolution_minutes'] === null ? '—' : number_format($summary['avg_resolution_minutes'] / 60, 1).' business hours';
    $csat = $summary['csat_average'] === null ? '—' : number_format($summary['csat_average'], 1).' / 5 ('.$summary['csat_responses'].' responses)';
@endphp
<x-mail::message>
# Support report for {{ $report['period'] }}

Hi {{ $recipientName }},

Here is a summary of the support we provided to **{{ $report['customer'] }}** in {{ $report['period'] }}. The full report is attached as a PDF.

<x-mail::table>
| | |
|:--|--:|
| Tickets logged | {{ $summary['created'] }} |
| Tickets resolved | {{ $summary['resolved'] }} |
| Still open at month end | {{ count($report['open_tickets']) }} |
| SLA compliance | {{ $compliance }} |
| Average resolution time | {{ $resolution }} |
| Satisfaction | {{ $csat }} |
</x-mail::table>

Resolution times count business hours only and exclude time spent waiting for your reply.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

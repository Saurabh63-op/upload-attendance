<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report {{ $from }} to {{ $to }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Inter, Arial, sans-serif; color: #101828; margin: 24px; font-size: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .meta { color: #667085; margin-bottom: 16px; }
        .bar { margin-bottom: 16px; display: flex; gap: 8px; }
        button, a.btn { font: inherit; padding: 8px 14px; border-radius: 6px; border: 1px solid #d0d5dd; background: #fff; cursor: pointer; text-decoration: none; color: inherit; }
        button.primary { background: #1f4fff; color: #fff; border-color: #1f4fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px 8px; border-bottom: 1px solid #e6eaf2; text-align: left; }
        th { background: #f5f7fb; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #667085; }
        td.r, th.r { text-align: right; }
        .warn { background: #fffaeb; border: 1px solid #fedf89; padding: 8px 12px; border-radius: 6px; margin-bottom: 12px; }
        @media print { .bar, .warn { display: none; } body { margin: 8px; } tr { page-break-inside: avoid; } thead { display: table-header-group; } }
    </style>
</head>
<body>
    <div class="bar">
        <button class="primary" onclick="window.print()">Print / Save as PDF</button>
        <a class="btn" href="{{ route('attendance.index', request()->query()) }}">Back</a>
    </div>

    <h1>Attendance Report</h1>
    <div class="meta">
        {{ \Carbon\Carbon::parse($from)->format('d M Y') }} — {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
        @if ($status) · Status: {{ ucfirst(str_replace('_', ' ', $status)) }}@endif
        · {{ number_format($total) }} records · Generated {{ now()->format('d M Y, H:i') }}
    </div>

    @if ($total > $limit)
        <div class="warn">Only the first {{ number_format($limit) }} of {{ number_format($total) }} records are shown. Narrow the date range, or use the CSV export for everything.</div>
    @endif

    <table>
        <thead>
            <tr>
                <th>Date</th><th>Code</th><th>Employee</th><th>Shift</th><th>In</th><th>Out</th>
                <th class="r">Hours</th><th class="r">OT</th><th>Status</th><th>Flags</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $r)
                <tr>
                    <td>{{ $r->duty_date->format('d M Y') }}</td>
                    <td>{{ $r->employee?->employee_code }}</td>
                    <td>{{ $r->employee?->full_name }}</td>
                    <td>{{ $r->employee?->shift?->name ?? '—' }}</td>
                    <td>{{ \App\Support\Fmt::time($r->check_in) }}</td>
                    <td>{{ \App\Support\Fmt::time($r->check_out) }}</td>
                    <td class="r">{{ number_format((float) $r->total_hours, 2) }}</td>
                    <td class="r">{{ number_format((float) $r->overtime_hours, 2) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $r->status)) }}</td>
                    <td>{{ trim(($r->is_late ? 'Late ' : '') . ($r->is_early_exit ? 'Early' : '')) ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;padding:24px;color:#667085">No records for this filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

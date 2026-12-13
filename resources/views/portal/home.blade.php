<x-layout title="Hello, {{ $emp->first_name }}" subtitle="Your attendance and leave at a glance.">
    @php
        $tone = [
            'present'  => 'background:rgba(34,197,94,.14);color:#16a34a',
            'absent'   => 'background:rgba(239,68,68,.14);color:#dc2626',
            'leave'    => 'background:rgba(59,108,246,.14);color:#3b6cf6',
            'half_day' => 'background:rgba(245,158,11,.16);color:#d97706',
            'holiday'  => 'background:var(--surface-2);color:var(--muted)',
            'weekoff'  => 'background:var(--surface-2);color:var(--muted)',
        ];
        $cards = [
            ['Present',  $month['present'],  '#16a34a', 'days this month'],
            ['Absent',   $month['absent'],   '#dc2626', 'days this month'],
            ['Leave',    $month['leave'],    '#3b6cf6', 'days this month'],
            ['Late',     $month['late'],     '#f59e0b', 'late arrivals'],
            ['Hours',    $month['hours'],    '#3b6cf6', 'worked this month'],
            ['Overtime', $month['overtime'], '#16a34a', 'hours this month'],
        ];
    @endphp

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Today --}}
        <div class="card p-5">
            <div class="text-[11px] font-semibold uppercase tracking-wider" style="color:var(--muted)">Today · {{ now()->format('D, d M Y') }}</div>
            @if ($todayRecord)
                <div class="mt-3"><span class="badge" style="border-color:transparent;{{ $tone[$todayRecord->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $todayRecord->status)) }}</span>
                    @if ($todayRecord->is_late)<span class="badge" style="border-color:transparent;background:rgba(245,158,11,.16);color:#d97706">Late</span>@endif
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-[12px]">
                    <div><div style="color:var(--muted)">Check-in</div><div class="mt-0.5 text-[16px] font-semibold tabular-nums">{{ \App\Support\Fmt::time($todayRecord->check_in) }}</div></div>
                    <div><div style="color:var(--muted)">Check-out</div><div class="mt-0.5 text-[16px] font-semibold tabular-nums">{{ \App\Support\Fmt::time($todayRecord->check_out) }}</div></div>
                </div>
            @else
                <div class="mt-3 text-[20px] font-bold">No record yet</div>
                <p class="mt-1 text-[12px]" style="color:var(--muted)">Today's attendance has not been recorded by HR yet.</p>
            @endif
            <div class="mt-5 rounded-lg p-3 text-[12px]" style="background:var(--surface-2)">
                <div style="color:var(--muted)">Your shift</div>
                <div class="mt-0.5 font-semibold">{{ $emp->shift ? $emp->shift->name . ' · ' . \App\Support\Fmt::time($emp->shift->start_time) . ' – ' . \App\Support\Fmt::time($emp->shift->end_time) : 'Not assigned yet' }}</div>
            </div>
        </div>

        {{-- Month stats --}}
        <div class="grid gap-4 sm:grid-cols-3 lg:col-span-2">
            @foreach ($cards as $c)
                <div class="card p-4">
                    <div class="text-[26px] font-bold leading-none tabular-nums">{{ $c[1] }}</div>
                    <div class="mt-3 text-[13px] font-semibold">{{ $c[0] }}</div>
                    <div class="mt-1 flex items-center gap-1.5 text-[10px]" style="color:var(--muted)"><span style="width:7px;height:7px;border-radius:50%;background:{{ $c[2] }}"></span>{{ $c[3] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Balances --}}
        <div class="card p-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-[15px] font-semibold">Leave Balance</h2>
                <a href="{{ route('portal.leaves') }}" class="text-[12px] font-semibold" style="color:var(--brand)">Apply</a>
            </div>
            <div class="space-y-4">
                @foreach ($balances as $b)
                    @php $pct = $b['quota'] ? min(100, round($b['used'] / $b['quota'] * 100)) : 0; @endphp
                    <div>
                        <div class="flex items-baseline justify-between text-[12px]">
                            <span class="font-medium">{{ $b['label'] }}</span>
                            <span style="color:var(--muted)">{{ $b['quota'] ? $b['remaining'] . ' of ' . $b['quota'] . ' left' : 'No limit · ' . $b['used'] . ' taken' }}</span>
                        </div>
                        @if ($b['quota'])<div class="mt-1.5 h-1.5 rounded-full" style="background:var(--bar)"><div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:var(--brand)"></div></div>@endif
                    </div>
                @endforeach
            </div>
            @if ($pending || $upcoming)
                <div class="mt-5 space-y-1.5 text-[12px]" style="color:var(--muted)">
                    @if ($pending)<div>⏳ {{ $pending }} request{{ $pending > 1 ? 's' : '' }} waiting for HR</div>@endif
                    @if ($upcoming)<div>🌴 Upcoming leave: {{ $upcoming->from_date->format('d M') }}@if (!$upcoming->from_date->isSameDay($upcoming->to_date)) – {{ $upcoming->to_date->format('d M') }}@endif</div>@endif
                </div>
            @endif
        </div>

        {{-- Recent attendance --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between p-5">
                <h2 class="text-[15px] font-semibold">Recent Attendance</h2>
                <a href="{{ route('portal.attendance') }}" class="text-[12px] font-semibold" style="color:var(--brand)">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead style="color:var(--muted)">
                        <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                            <th class="px-5 py-3 text-left font-medium">Date</th>
                            <th class="px-3 py-3 text-left font-medium">Check-in</th>
                            <th class="px-3 py-3 text-left font-medium">Check-out</th>
                            <th class="px-3 py-3 text-right font-medium">Hours</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $r)
                            <tr style="border-bottom:1px solid var(--border)">
                                <td class="px-5 py-3">{{ $r->duty_date->format('D, d M') }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_in) }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_out) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $r->total_hours, 2) }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge" style="border-color:transparent;{{ $tone[$r->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>
                                    @if ($r->is_late)<span class="badge" style="border-color:transparent;background:rgba(245,158,11,.16);color:#d97706">Late</span>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center" style="color:var(--muted)">No attendance recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layout>

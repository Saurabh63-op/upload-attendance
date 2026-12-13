<x-layout title="My Attendance" subtitle="Your attendance for {{ $start->format('F Y') }}.">
    @php
        $tone = [
            'present'  => 'background:rgba(34,197,94,.14);color:#16a34a',
            'absent'   => 'background:rgba(239,68,68,.14);color:#dc2626',
            'leave'    => 'background:rgba(59,108,246,.14);color:#3b6cf6',
            'half_day' => 'background:rgba(245,158,11,.16);color:#d97706',
            'holiday'  => 'background:var(--surface-2);color:var(--muted)',
            'weekoff'  => 'background:var(--surface-2);color:var(--muted)',
        ];
        $cellTone = [
            'present'  => ['rgba(34,197,94,.16)',  '#16a34a'],
            'absent'   => ['rgba(239,68,68,.16)',  '#dc2626'],
            'leave'    => ['rgba(59,108,246,.16)', '#3b6cf6'],
            'half_day' => ['rgba(245,158,11,.18)', '#d97706'],
            'holiday'  => ['var(--surface-2)',     'var(--muted)'],
            'weekoff'  => ['var(--surface-2)',     'var(--muted)'],
        ];
        $cards = [
            ['Present', $summary['present'], '#16a34a'], ['Absent', $summary['absent'], '#dc2626'],
            ['Leave', $summary['leave'], '#3b6cf6'], ['Late', $summary['late'], '#f59e0b'],
            ['Early exit', $summary['early'], '#ea580c'], ['Hours', $summary['hours'], '#3b6cf6'],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($cards as $c)
            <div class="card p-4">
                <div class="text-[24px] font-bold leading-none tabular-nums">{{ $c[1] }}</div>
                <div class="mt-3 flex items-center gap-1.5 text-[12px] font-semibold"><span style="width:7px;height:7px;border-radius:50%;background:{{ $c[2] }}"></span>{{ $c[0] }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-5">
        {{-- Calendar --}}
        <div class="card p-5 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <a href="{{ route('portal.attendance', ['month' => $prev]) }}" class="icon-btn" aria-label="Previous month">‹</a>
                <h2 class="text-[15px] font-semibold">{{ $start->format('F Y') }}</h2>
                @if ($canNext)
                    <a href="{{ route('portal.attendance', ['month' => $next]) }}" class="icon-btn" aria-label="Next month">›</a>
                @else
                    <span class="icon-btn" style="opacity:.35">›</span>
                @endif
            </div>
            <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-semibold uppercase" style="color:var(--muted)">
                @foreach (['S','M','T','W','T','F','S'] as $d)<div>{{ $d }}</div>@endforeach
            </div>
            <div class="mt-1.5 grid grid-cols-7 gap-1.5">
                @foreach ($cells as $c)
                    @if ($c === null)
                        <div></div>
                    @else
                        @php
                            $rec = $c['record'];
                            [$bg, $fg] = $rec ? ($cellTone[$rec->status] ?? ['var(--surface-2)', 'var(--muted)']) : ['transparent', $c['off'] || $c['future'] ? 'var(--muted)' : 'var(--text)'];
                        @endphp
                        <div class="grid aspect-square place-items-center rounded-lg text-[12px] font-semibold"
                             style="background:{{ $bg }};color:{{ $fg }};{{ $c['today'] ? 'outline:2px solid var(--brand);outline-offset:-2px;' : '' }}{{ !$rec && ($c['off'] || $c['future']) ? 'opacity:.5;' : '' }}"
                             title="{{ \Carbon\Carbon::parse($c['date'])->format('d M') }}: {{ $rec ? ucfirst(str_replace('_', ' ', $rec->status)) : ($c['off'] ? 'Weekly off' : ($c['future'] ? '' : 'No record')) }}">
                            {{ $c['day'] }}
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px]" style="color:var(--muted)">
                <span><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:rgba(34,197,94,.5)"></span> Present</span>
                <span><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:rgba(239,68,68,.5)"></span> Absent</span>
                <span><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:rgba(59,108,246,.5)"></span> Leave</span>
                <span><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:rgba(245,158,11,.6)"></span> Half day</span>
            </div>
        </div>

        {{-- List --}}
        <div class="card overflow-hidden lg:col-span-3">
            <div class="p-5"><h2 class="text-[15px] font-semibold">Daily Records</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead style="color:var(--muted)">
                        <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                            <th class="px-5 py-3 text-left font-medium">Date</th>
                            <th class="px-3 py-3 text-left font-medium">In</th>
                            <th class="px-3 py-3 text-left font-medium">Out</th>
                            <th class="px-3 py-3 text-right font-medium">Hours</th>
                            <th class="px-3 py-3 text-right font-medium">OT</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records->sortByDesc('duty_date') as $r)
                            <tr style="border-bottom:1px solid var(--border)">
                                <td class="px-5 py-3">{{ $r->duty_date->format('D, d M') }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_in) }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_out) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $r->total_hours, 2) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums" style="{{ $r->overtime_hours > 0 ? 'color:#16a34a;font-weight:600' : 'color:var(--muted)' }}">{{ number_format((float) $r->overtime_hours, 2) }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge" style="border-color:transparent;{{ $tone[$r->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>
                                    @if ($r->is_late)<span class="badge" style="border-color:transparent;background:rgba(245,158,11,.16);color:#d97706">Late</span>@endif
                                    @if ($r->is_early_exit)<span class="badge" style="border-color:transparent;background:rgba(249,115,22,.16);color:#ea580c">Early</span>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center" style="color:var(--muted)">No attendance recorded for this month.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <p class="text-[11px]" style="color:var(--muted)">Something looks wrong? Attendance is maintained by HR — please contact them to get it corrected.</p>
</x-layout>

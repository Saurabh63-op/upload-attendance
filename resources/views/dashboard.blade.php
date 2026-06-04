<x-layout title="Dashboard" subtitle="Today at a glance.">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Total employees', 'value' => $stats['total_employees'], 'tone' => 'bg-blue-200 text-blue-950 border-blue-400', 'dot' => 'bg-blue-800'],
            ['label' => 'Present today',   'value' => $stats['present_today'],   'tone' => 'bg-green-200 text-green-950 border-green-400', 'dot' => 'bg-green-800'],
            ['label' => 'Absent today',    'value' => $stats['absent_today'],    'tone' => 'bg-red-200 text-red-950 border-red-400', 'dot' => 'bg-red-800'],
            ['label' => 'On leave',        'value' => $stats['on_leave_today'],  'tone' => 'bg-amber-200 text-amber-950 border-amber-400', 'dot' => 'bg-amber-800'],
        ] as $s)
            <div class="card-glass p-5">
                <div class="text-xs font-bold uppercase tracking-wider text-muted">{{ $s['label'] }}</div>
                <div class="mt-3 flex items-center justify-between">
                    <div class="font-display text-4xl font-bold tabular-nums leading-none text-main">{{ $s['value'] }}</div>
                    <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-bold shadow-sm backdrop-blur {{ $s['tone'] }}">
                        <span class="h-2 w-2 rounded-full {{ $s['dot'] }}"></span>
                        Live
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card-glass mt-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-xl font-bold text-main">Last 7 Days Attendance</h2>
            <div class="flex items-center gap-2 text-xs font-semibold">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-green-300 bg-green-200 px-2.5 py-1 text-green-900 shadow-sm"><span class="h-2 w-2 rounded-full bg-green-700"></span>Present</span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-red-300 bg-red-200 px-2.5 py-1 text-red-900 shadow-sm"><span class="h-2 w-2 rounded-full bg-red-700"></span>Absent</span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-200 px-2.5 py-1 text-amber-900 shadow-sm"><span class="h-2 w-2 rounded-full bg-amber-700"></span>Leave</span>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($days as $d)
                @php
                    $total = max(1, $d['present'] + $d['absent'] + $d['leave']);
                    $presentPct = ($d['present'] / $total) * 100;
                    $absentPct = ($d['absent'] / $total) * 100;
                    $leavePct = ($d['leave'] / $total) * 100;
                @endphp
                <div class="card border-white/40 bg-white/30 p-4 shadow-md backdrop-blur-md dark:bg-slate-800/40">
                    <div class="mb-3 flex items-center justify-between">
                        <div>
                            <div class="text-sm font-bold text-main">{{ $d['label'] }}</div>
                            <div class="text-xs text-muted">{{ \Carbon\Carbon::parse($d['date'])->format('d M Y') }}</div>
                        </div>
                        <div class="rounded-lg bg-white/50 px-2.5 py-1 text-xs font-semibold text-muted dark:bg-slate-700/50">
                            Total: {{ $d['present'] + $d['absent'] + $d['leave'] }}
                        </div>
                    </div>
                    <div class="mb-3 h-3 overflow-hidden rounded-full bg-slate-300/40 dark:bg-slate-700/50">
                        <div class="flex h-full">
                            <div class="h-full bg-green-600" style="width: {{ $presentPct }}%"></div>
                            <div class="h-full bg-red-600" style="width: {{ $absentPct }}%"></div>
                            <div class="h-full bg-amber-500" style="width: {{ $leavePct }}%"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div class="rounded-lg border border-green-300 bg-green-200 px-2 py-1.5 font-bold text-green-900">P: {{ $d['present'] }}</div>
                        <div class="rounded-lg border border-red-300 bg-red-200 px-2 py-1.5 font-bold text-red-900">A: {{ $d['absent'] }}</div>
                        <div class="rounded-lg border border-amber-300 bg-amber-200 px-2 py-1.5 font-bold text-amber-900">L: {{ $d['leave'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layout>

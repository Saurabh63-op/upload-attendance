<x-layout title="Attendance" subtitle="Filter and review attendance records.">
    <form method="GET" class="glass-strong mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label class="label">From date</label>
            <input class="input" type="date" name="from" value="{{ $from }}">
        </div>
        <div>
            <label class="label">To date</label>
            <input class="input" type="date" name="to" value="{{ $to }}">
        </div>
        <div>
            <label class="label">Employee</label>
            <select class="input" name="employee_id">
                <option value="">All</option>
                @foreach ($employees as $e)
                    <option value="{{ $e->id }}" @selected($empId == $e->id)>{{ $e->employee_code }} — {{ $e->first_name }} {{ $e->last_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Status</label>
            <select class="input" name="status">
                <option value="">All</option>
                @foreach (['present','absent','leave','half_day','holiday','weekoff'] as $st)
                    <option value="{{ $st }}" @selected($status == $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button class="btn btn-primary" type="submit">Apply filter</button>
            <a class="btn btn-outline" href="{{ route('attendance.index') }}">Reset</a>
            <a class="btn btn-outline" href="{{ route('attendance.export', request()->query()) }}">Download Excel</a>
        </div>
    </form>

    <div class="card-glass overflow-hidden">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-left">Employee</th>
                    <th class="px-4 py-3 text-left">Shift</th>
                    <th class="px-4 py-3 text-left">In</th>
                    <th class="px-4 py-3 text-left">Out</th>
                    <th class="px-4 py-3 text-right">Hours</th>
                    <th class="px-4 py-3 text-right">OT</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Flags</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/80">
                @php
                    $statusTone = [
                        'present'  => 'bg-green-200 text-green-950 border-green-400',
                        'absent'   => 'bg-red-200 text-red-950 border-red-400',
                        'leave'    => 'bg-blue-200 text-blue-950 border-blue-400',
                        'half_day' => 'bg-amber-200 text-amber-950 border-amber-400',
                        'holiday'  => 'bg-slate-200 text-slate-900 border-slate-400',
                        'weekoff'  => 'bg-slate-200 text-slate-900 border-slate-400',
                    ];
                @endphp
                @forelse ($records as $r)
                    <tr class="hover:bg-white/60">
                        <td class="px-4 py-3 font-mono text-xs tabular-nums">{{ $r->duty_date->format('d M Y') }}</td>
                        <td>
                            <div class="font-medium">{{ $r->employee?->full_name ?? '—' }}</div>
                            <div class="font-mono text-[10px] opacity-60">{{ $r->employee?->employee_code }}</div>
                        </td>
                        <td>{{ $r->employee?->shift?->name ?? '—' }}</td>
                        <td class="font-mono text-xs tabular-nums">{{ $r->check_in?->format('H:i') ?? '—' }}</td>
                        <td class="font-mono text-xs tabular-nums">{{ $r->check_out?->format('H:i') ?? '—' }}</td>
                        <td class="text-right font-mono tabular-nums">{{ number_format((float) $r->total_hours, 2) }}</td>
                        <td class="text-right font-mono tabular-nums {{ $r->overtime_hours > 0 ? 'text-green-600 font-semibold' : 'opacity-40' }}">
                            {{ number_format((float) $r->overtime_hours, 2) }}
                        </td>
                        <td class="px-4 py-3"><span class="badge {{ $statusTone[$r->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span></td>
                        <td class="px-4 py-3 space-x-1">
                            @if ($r->is_late)<span class="badge bg-amber-200 text-amber-950 border-amber-400">Late</span>@endif
                            @if ($r->is_early_exit)<span class="badge bg-orange-200 text-orange-950 border-orange-400">Early</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center opacity-50">No records found for this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $records->links() }}</div>
</x-layout>

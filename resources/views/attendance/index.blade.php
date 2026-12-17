<x-layout title="Attendance" subtitle="Filter and review attendance records.">
    @php
        $canManage = auth()->user()->canManage();
        $qs = request()->only('from', 'to', 'status', 'employee_id');
    @endphp
    <x-slot name="actions">
        <a href="{{ route('attendance.export', $qs) }}" class="btn btn-outline">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
            Export CSV
        </a>
        <a href="{{ route('attendance.print', $qs) }}" target="_blank" class="btn btn-outline">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
            Print / PDF
        </a>
        @if ($canManage)
            <a href="{{ route('attendance.create') }}" class="btn btn-outline">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                Add Record
            </a>
            <a href="{{ route('import.form') }}" class="btn btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                Import
            </a>
        @endif
    </x-slot>

    <form method="GET" class="card p-5">
        <div class="mb-4 flex items-center gap-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color:var(--brand)"><path d="M3 5h18M6 12h12M10 19h4"/></svg>
            <h2 class="text-[15px] font-semibold">Filters</h2>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="label">From</label>
                <input class="input" type="date" name="from" value="{{ $from }}">
            </div>
            <div>
                <label class="label">To</label>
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
                <button class="btn btn-primary" type="submit">Apply Filters</button>
                <a class="btn btn-outline" href="{{ route('attendance.index') }}">Reset</a>
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 p-5">
            <h2 class="text-[15px] font-semibold">Attendance Records</h2>
            <span class="text-[11px]" style="color:var(--muted)">{{ $records->total() }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }}</span>
            <span class="button-pill" style="margin-left:auto;font-weight:500;color:var(--muted)">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }} — {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead style="color:var(--muted)">
                    <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                        <th class="px-5 py-3 text-left font-medium">Date</th>
                        <th class="px-3 py-3 text-left font-medium">Employee</th>
                        <th class="px-3 py-3 text-left font-medium">Shift</th>
                        <th class="px-3 py-3 text-left font-medium">Check-in</th>
                        <th class="px-3 py-3 text-left font-medium">Check-out</th>
                        <th class="px-3 py-3 text-right font-medium">Work hours</th>
                        <th class="px-3 py-3 text-right font-medium">OT</th>
                        <th class="px-3 py-3 text-left font-medium">Status</th>
                        <th class="px-3 py-3 text-left font-medium">Source</th>
                        <th class="px-5 py-3 text-left font-medium">Flags</th>
                        @if ($canManage)<th class="px-5 py-3 text-right font-medium">Actions</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @php
                        $statusTone = [
                            'present'  => 'background:rgba(34,197,94,.14);color:#16a34a',
                            'absent'   => 'background:rgba(239,68,68,.14);color:#dc2626',
                            'leave'    => 'background:rgba(59,108,246,.14);color:#3b6cf6',
                            'half_day' => 'background:rgba(245,158,11,.16);color:#d97706',
                            'holiday'  => 'background:var(--surface-2);color:var(--muted)',
                            'weekoff'  => 'background:var(--surface-2);color:var(--muted)',
                        ];
                        // How the entry was created: face (employee's own phone), manual (HR/admin), import (CSV), leave.
                        $sourceTone = [
                            'face'   => 'background:rgba(34,197,94,.14);color:#16a34a',
                            'manual' => 'background:rgba(245,158,11,.16);color:#d97706',
                            'import' => 'background:rgba(59,108,246,.14);color:#3b6cf6',
                            'leave'  => 'background:var(--surface-2);color:var(--muted)',
                        ];
                    @endphp
                    @forelse ($records as $r)
                        <tr style="border-bottom:1px solid var(--border)">
                            <td class="px-5 py-3 tabular-nums" style="color:var(--muted)">{{ $r->duty_date->format('d M Y') }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-8 w-8 flex-none place-items-center rounded-full text-[11px] font-semibold" style="background:var(--brand-soft);color:var(--brand)">
                                        {{ $r->employee ? strtoupper(mb_substr($r->employee->first_name, 0, 1) . mb_substr($r->employee->last_name, 0, 1)) : '?' }}
                                    </span>
                                    <div>
                                        <div class="font-medium">{{ $r->employee?->full_name ?? '—' }}</div>
                                        <div class="font-mono text-[10px]" style="color:var(--muted)">{{ $r->employee?->employee_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $r->employee?->shift?->name ?? '—' }}</td>
                            @foreach (['in' => ['check_in', 'check_in_photo', 'Check-in'], 'out' => ['check_out', 'check_out_photo', 'Check-out']] as $t => [$timeCol, $photoCol, $label])
                                <td class="px-3 py-3 tabular-nums">
                                    <div class="flex items-center gap-2">
                                        {{-- Selfies are private: only Admin/HR can open them (the route enforces it too). --}}
                                        @if ($canManage && $r->{$photoCol})
                                            <img src="{{ route('attendance.photo', [$r, $t]) }}" loading="lazy" alt="{{ $label }} photo"
                                                 data-caption="{{ $r->employee?->full_name }} · {{ $label }} {{ \App\Support\Fmt::time($r->{$timeCol}) }} · {{ $r->duty_date->format('d M Y') }}"
                                                 class="punch-thumb" style="width:30px;height:30px;border-radius:50%;object-fit:cover;cursor:zoom-in;border:1px solid var(--border)">
                                        @endif
                                        <span>{{ \App\Support\Fmt::time($r->{$timeCol}) }}</span>
                                    </div>
                                </td>
                            @endforeach
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $r->total_hours, 2) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums" style="{{ $r->overtime_hours > 0 ? 'color:#16a34a;font-weight:600' : 'color:var(--muted)' }}">
                                {{ number_format((float) $r->overtime_hours, 2) }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge" style="border-color:transparent;{{ $statusTone[$r->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge" style="border-color:transparent;{{ $sourceTone[$r->source] ?? '' }}">{{ ucfirst($r->source ?: 'manual') }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @if ($r->is_late)<span class="badge" style="border-color:transparent;background:rgba(245,158,11,.16);color:#d97706">Late</span>@endif
                                    @if ($r->is_early_exit)<span class="badge" style="border-color:transparent;background:rgba(249,115,22,.16);color:#ea580c">Early</span>@endif
                                    @if (!$r->is_late && !$r->is_early_exit)<span style="color:var(--muted)">—</span>@endif
                                </div>
                            </td>
                            @if ($canManage)
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('attendance.edit', $r) }}" class="btn btn-ghost" style="padding:6px 10px;font-size:12px">Edit</a>
                                        <form method="POST" action="{{ route('attendance.destroy', $r) }}" onsubmit="return confirm('Delete this attendance record?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger" style="padding:6px 10px;font-size:12px" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 10 : 9 }}" class="px-5 py-12 text-center" style="color:var(--muted)">No records found for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $records->links() }}</div>

    {{-- Click a selfie thumbnail to enlarge it. --}}
    <div id="photoBox" style="display:none;position:fixed;inset:0;z-index:60;background:rgba(0,0,0,.72);align-items:center;justify-content:center;flex-direction:column;gap:12px;cursor:zoom-out">
        <img id="photoBig" alt="" style="max-width:min(88vw,420px);max-height:70vh;border-radius:16px;border:1px solid var(--border)">
        <div id="photoCap" style="color:#fff;font-size:13px"></div>
    </div>
    <script>
        (function () {
            const box = document.getElementById('photoBox'), big = document.getElementById('photoBig'), cap = document.getElementById('photoCap');
            document.addEventListener('click', (e) => {
                const t = e.target.closest('.punch-thumb');
                if (t) { big.src = t.src; cap.textContent = t.dataset.caption || ''; box.style.display = 'flex'; return; }
                if (box.style.display === 'flex') box.style.display = 'none';
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') box.style.display = 'none'; });
        })();
    </script>
</x-layout>

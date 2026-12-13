<x-layout title="{{ $record->exists ? 'Edit Attendance' : 'Add Attendance' }}" subtitle="{{ $record->exists ? 'Correct this record. Every change is logged.' : 'Add a single attendance record manually.' }}">
    @php
        $statuses = \App\Services\AttendanceCalculator::STATUSES;
        $val = fn ($k, $default = null) => old($k, $default);
        $in  = $val('check_in',  $record->check_in?->format('H:i'));
        $out = $val('check_out', $record->check_out?->format('H:i'));
    @endphp

    <div class="grid gap-4 lg:grid-cols-3">
        <form method="POST" class="card p-6 lg:col-span-2"
              action="{{ $record->exists ? route('attendance.update', $record) : route('attendance.store') }}">
            @csrf
            @if ($record->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                @if ($record->exists)
                    <div>
                        <label class="label">Employee</label>
                        <div class="input" style="background:var(--surface-2)">{{ $record->employee?->employee_code }} — {{ $record->employee?->full_name }}</div>
                    </div>
                    <div>
                        <label class="label">Date</label>
                        <div class="input" style="background:var(--surface-2)">{{ $record->duty_date->format('d M Y') }}</div>
                    </div>
                @else
                    <div>
                        <label class="label">Employee *</label>
                        <select class="input" name="employee_id" id="employeeSelect" required>
                            <option value="">Select employee…</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" data-shift="{{ $e->shift ? $e->shift->name . ' (' . \App\Support\Fmt::time($e->shift->start_time) . ' – ' . \App\Support\Fmt::time($e->shift->end_time) . ')' : '' }}"
                                        @selected($val('employee_id', $record->employee_id) == $e->id)>{{ $e->employee_code }} — {{ $e->full_name }}</option>
                            @endforeach
                        </select>
                        <div id="shiftHint" class="mt-1.5 text-[11px]" style="color:var(--muted)"></div>
                    </div>
                    <div>
                        <label class="label">Date *</label>
                        <input class="input" type="date" name="duty_date" value="{{ $val('duty_date', $record->duty_date?->toDateString() ?? $record->duty_date) }}" required>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label class="label">Status *</label>
                    <select class="input" name="status" id="statusSelect" required>
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}" @selected($val('status', $record->status) === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="timeFields" class="grid gap-4 sm:col-span-2 sm:grid-cols-2">
                    <div>
                        <label class="label">Check-in</label>
                        <input class="input" type="time" name="check_in" value="{{ $in }}">
                    </div>
                    <div>
                        <label class="label">Check-out</label>
                        <input class="input" type="time" name="check_out" value="{{ $out }}">
                    </div>
                    <p class="text-[11px] sm:col-span-2" style="color:var(--muted)">Hours, overtime, late and early-exit are calculated from the employee's shift. A check-out earlier than check-in is treated as a night shift.</p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2 pt-5" style="border-top:1px solid var(--border)">
                <a href="{{ route('attendance.index') }}" class="btn btn-outline">Cancel</a>
                <button class="btn btn-primary" type="submit">{{ $record->exists ? 'Save Changes' : 'Add Record' }}</button>
            </div>
        </form>

        <div class="card h-fit p-6">
            <h2 class="mb-4 text-[15px] font-semibold">{{ $record->exists ? 'Change History' : 'Audit Log' }}</h2>
            @if ($record->exists)
                @forelse ($audits as $a)
                    <div class="mb-3 rounded-lg p-3 text-[12px]" style="background:var(--surface-2)">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold">{{ ucfirst($a->action) }}</span>
                            <span style="color:var(--muted)">{{ $a->created_at->format('d M, H:i') }}</span>
                        </div>
                        <div class="mt-0.5 text-[11px]" style="color:var(--muted)">by {{ $a->user?->name ?? 'system / import' }}</div>
                        @if ($a->action === 'updated' && $a->changes)
                            <ul class="mt-2 space-y-0.5 text-[11px]">
                                @foreach ($a->changes as $field => [$old, $new])
                                    <li><span style="color:var(--muted)">{{ str_replace('_', ' ', $field) }}:</span> {{ $old ?? '—' }} → <b>{{ $new ?? '—' }}</b></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <p class="text-[12px]" style="color:var(--muted)">No manual changes yet.</p>
                @endforelse
            @else
                <p class="text-[12px]" style="color:var(--muted)">Every manual add, edit and delete is recorded with who did it and what changed. History appears here when you edit a record.</p>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const status = document.getElementById('statusSelect'), times = document.getElementById('timeFields');
            function toggle() { times.style.display = ['present', 'half_day'].includes(status.value) ? '' : 'none'; }
            status.addEventListener('change', toggle); toggle();

            const sel = document.getElementById('employeeSelect'), hint = document.getElementById('shiftHint');
            if (sel) {
                function shift() {
                    const o = sel.selectedOptions[0];
                    hint.textContent = !o || !o.value ? '' : (o.dataset.shift ? 'Shift: ' + o.dataset.shift : 'No shift assigned — times cannot be calculated.');
                }
                sel.addEventListener('change', shift); shift();
            }
        })();
    </script>
</x-layout>

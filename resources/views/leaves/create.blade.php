<x-layout title="New Leave Request" subtitle="Create a request, then approve it to mark the days on attendance.">
    <div class="grid gap-4 lg:grid-cols-3">
        <form method="POST" action="{{ route('leaves.store') }}" class="card p-6 lg:col-span-2">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Employee *</label>
                    <select class="input" name="employee_id" id="emp" required>
                        <option value="">Select employee…</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->employee_code }} — {{ $e->first_name }} {{ $e->last_name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Leave type *</label>
                    <select class="input" name="leave_type" id="type" required>
                        @foreach (config('leave.types') as $key => $t)<option value="{{ $key }}" @selected(old('leave_type') === $key)>{{ $t['label'] }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Working days</label>
                    <div class="input" id="daysCalc" style="background:var(--surface-2)">—</div>
                </div>
                <div>
                    <label class="label">From *</label>
                    <input class="input" type="date" name="from_date" id="from" value="{{ old('from_date', now()->toDateString()) }}" required>
                </div>
                <div>
                    <label class="label">To *</label>
                    <input class="input" type="date" name="to_date" id="to" value="{{ old('to_date', now()->toDateString()) }}" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Reason</label>
                    <textarea class="input" name="reason" rows="3" maxlength="500" placeholder="Optional">{{ old('reason') }}</textarea>
                </div>
            </div>
            <div class="mt-6 flex items-center justify-end gap-2 pt-5" style="border-top:1px solid var(--border)">
                <a href="{{ route('leaves.index') }}" class="btn btn-outline">Cancel</a>
                <button class="btn btn-primary" type="submit">Create Request</button>
            </div>
        </form>

        <div class="card h-fit p-6">
            <h2 class="mb-1 text-[15px] font-semibold">Balance — {{ $year }}</h2>
            <p class="mb-4 text-[11px]" style="color:var(--muted)">Includes pending requests.</p>
            <div id="balanceBox" class="space-y-2 text-[12px]" style="color:var(--muted)">Select an employee to see their balance.</div>
            <p class="mt-4 text-[11px]" style="color:var(--muted)">Sundays are not counted as leave days (change in <code>config/leave.php</code>).</p>
        </div>
    </div>

    <script>
        const balances = @json($balances);
        const weeklyOff = @json(config('leave.weekly_off'));
        const emp = document.getElementById('emp'), type = document.getElementById('type');
        const from = document.getElementById('from'), to = document.getElementById('to');

        function countDays() {
            const out = document.getElementById('daysCalc');
            if (!from.value || !to.value || to.value < from.value) { out.textContent = '—'; return null; }
            let n = 0;
            for (let d = new Date(from.value + 'T00:00:00'); d <= new Date(to.value + 'T00:00:00'); d.setDate(d.getDate() + 1)) {
                if (!weeklyOff.includes(d.getDay())) n++;
            }
            out.textContent = n + (n === 1 ? ' day' : ' days');
            return n;
        }

        function showBalance() {
            const box = document.getElementById('balanceBox'), b = balances[emp.value];
            if (!b) { box.textContent = 'Select an employee to see their balance.'; return; }
            box.innerHTML = Object.entries(b).map(([k, v]) => {
                const left = v.remaining === null ? 'no limit' : v.remaining + ' of ' + v.quota + ' left';
                const sel = k === type.value ? 'font-weight:600;color:var(--text)' : '';
                return `<div style="display:flex;justify-content:space-between;${sel}"><span>${v.label}</span><span>${left}</span></div>`;
            }).join('');
        }

        [from, to].forEach(el => el.addEventListener('change', () => { if (to.value < from.value) to.value = from.value; countDays(); }));
        emp.addEventListener('change', showBalance);
        type.addEventListener('change', showBalance);
        countDays(); showBalance();
    </script>
</x-layout>

<x-layout title="My Leaves" subtitle="Request leave and track its status.">
    @php
        $tone = [
            'pending'   => 'background:rgba(245,158,11,.16);color:#d97706',
            'approved'  => 'background:rgba(34,197,94,.14);color:#16a34a',
            'rejected'  => 'background:rgba(239,68,68,.14);color:#dc2626',
            'cancelled' => 'background:var(--surface-2);color:var(--muted)',
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($balances as $b)
            @php $pct = $b['quota'] ? min(100, round($b['used'] / $b['quota'] * 100)) : 0; @endphp
            <div class="card p-4">
                <div class="text-[12px] font-semibold">{{ $b['label'] }}</div>
                <div class="mt-2 text-[24px] font-bold tabular-nums">{{ $b['remaining'] ?? '∞' }}<span class="text-[11px] font-normal" style="color:var(--muted)"> {{ $b['quota'] ? 'of ' . $b['quota'] . ' left' : 'no limit' }}</span></div>
                @if ($b['quota'])<div class="mt-2 h-1.5 rounded-full" style="background:var(--bar)"><div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:var(--brand)"></div></div>@endif
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="p-5"><h2 class="text-[15px] font-semibold">My Requests</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead style="color:var(--muted)">
                        <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                            <th class="px-5 py-3 text-left font-medium">Type</th>
                            <th class="px-3 py-3 text-left font-medium">Dates</th>
                            <th class="px-3 py-3 text-right font-medium">Days</th>
                            <th class="px-3 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($leaves as $l)
                            <tr style="border-bottom:1px solid var(--border)">
                                <td class="px-5 py-3">
                                    <div class="font-medium">{{ $l->type_label }}</div>
                                    @if ($l->reason)<div class="max-w-[200px] truncate text-[11px]" style="color:var(--muted)" title="{{ $l->reason }}">{{ $l->reason }}</div>@endif
                                </td>
                                <td class="px-3 py-3 tabular-nums" style="color:var(--muted)">{{ $l->from_date->format('d M Y') }}@if (!$l->from_date->isSameDay($l->to_date)) → {{ $l->to_date->format('d M Y') }}@endif</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $l->days }}</td>
                                <td class="px-3 py-3">
                                    <span class="badge" style="border-color:transparent;{{ $tone[$l->status] ?? '' }}">{{ ucfirst($l->status) }}</span>
                                    @if ($l->decision_note)<div class="mt-1 text-[10px]" style="color:var(--muted)">HR: “{{ $l->decision_note }}”</div>@endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($l->status === 'pending')
                                        <form method="POST" action="{{ route('portal.leaves.cancel', $l->id) }}" onsubmit="return confirm('Withdraw this request?')">
                                            @csrf
                                            <button class="btn btn-danger" style="padding:6px 10px;font-size:12px" type="submit">Withdraw</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-12 text-center" style="color:var(--muted)">You have not requested any leave yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.leaves.store') }}" class="card h-fit p-5">
            @csrf
            <h2 class="mb-4 text-[15px] font-semibold">Request Leave</h2>
            <div class="space-y-3">
                <div>
                    <label class="label">Leave type *</label>
                    <select class="input" name="leave_type" required>
                        @foreach (config('leave.types') as $key => $t)<option value="{{ $key }}" @selected(old('leave_type') === $key)>{{ $t['label'] }}</option>@endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">From *</label><input class="input" type="date" name="from_date" id="from" min="{{ now()->toDateString() }}" value="{{ old('from_date', now()->toDateString()) }}" required></div>
                    <div><label class="label">To *</label><input class="input" type="date" name="to_date" id="to" min="{{ now()->toDateString() }}" value="{{ old('to_date', now()->toDateString()) }}" required></div>
                </div>
                <div class="text-[12px]" style="color:var(--muted)">Working days: <b id="daysCalc" style="color:var(--text)">—</b></div>
                <div><label class="label">Reason</label><textarea class="input" name="reason" rows="3" maxlength="500" placeholder="Optional">{{ old('reason') }}</textarea></div>
                <button class="btn btn-primary w-full" type="submit">Send Request</button>
                <p class="text-[11px]" style="color:var(--muted)">HR will approve or reject it. Weekly offs are not counted.</p>
            </div>
        </form>
    </div>
    <div>{{ $leaves->links() }}</div>

    <script>
        const weeklyOff = @json(config('leave.weekly_off'));
        const from = document.getElementById('from'), to = document.getElementById('to');
        function calc() {
            const out = document.getElementById('daysCalc');
            if (!from.value || !to.value || to.value < from.value) { out.textContent = '—'; return; }
            let n = 0;
            for (let d = new Date(from.value + 'T00:00:00'); d <= new Date(to.value + 'T00:00:00'); d.setDate(d.getDate() + 1)) if (!weeklyOff.includes(d.getDay())) n++;
            out.textContent = n;
        }
        [from, to].forEach(el => el.addEventListener('change', () => { if (to.value < from.value) to.value = from.value; calc(); }));
        calc();
    </script>
</x-layout>

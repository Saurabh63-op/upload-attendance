<x-layout title="Leaves" subtitle="Leave requests, approvals and balances.">
    @php $canManage = auth()->user()->canManage(); @endphp
    @if ($canManage)
        <x-slot name="actions">
            <a href="{{ route('leaves.create') }}" class="btn btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                New Leave Request
            </a>
        </x-slot>
    @endif

    @php
        $cards = [
            ['Pending',   $counts['pending']   ?? 0, '#f59e0b', 'Waiting for a decision', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
            ['Approved',  $counts['approved']  ?? 0, '#16a34a', 'Marked on attendance',   '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
            ['Rejected',  $counts['rejected']  ?? 0, '#dc2626', 'Declined',               '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>'],
            ['Cancelled', $counts['cancelled'] ?? 0, '#98a2b3', 'Withdrawn',              '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>'],
        ];
        $tone = [
            'pending'   => 'background:rgba(245,158,11,.16);color:#d97706',
            'approved'  => 'background:rgba(34,197,94,.14);color:#16a34a',
            'rejected'  => 'background:rgba(239,68,68,.14);color:#dc2626',
            'cancelled' => 'background:var(--surface-2);color:var(--muted)',
        ];
    @endphp
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as $c)
            <a href="{{ route('leaves.index', ['status' => strtolower($c[0])]) }}" class="card block p-4 transition hover:-translate-y-0.5">
                <div class="flex items-start justify-between">
                    <div class="text-[28px] font-bold leading-none tabular-nums">{{ $c[1] }}</div>
                    <span class="grid h-8 w-8 place-items-center rounded-full" style="background:var(--brand-soft);color:var(--brand)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $c[4] !!}</svg>
                    </span>
                </div>
                <div class="mt-3 text-[13px] font-semibold">{{ $c[0] }}</div>
                <div class="mt-1 flex items-center gap-1.5 text-[10px]" style="color:var(--muted)"><span style="width:7px;height:7px;border-radius:50%;background:{{ $c[2] }}"></span>{{ $c[3] }}</div>
            </a>
        @endforeach
    </div>

    <form method="GET" class="card flex flex-wrap items-end gap-3 p-5">
        <div class="min-w-[200px] flex-1">
            <label class="label">Employee</label>
            <select class="input" name="employee_id">
                <option value="">All employees</option>
                @foreach ($employees as $e)<option value="{{ $e->id }}" @selected($empId == $e->id)>{{ $e->employee_code }} — {{ $e->first_name }} {{ $e->last_name }}</option>@endforeach
            </select>
        </div>
        <div class="min-w-[160px]">
            <label class="label">Status</label>
            <select class="input" name="status">
                <option value="">All</option>
                @foreach (['pending','approved','rejected','cancelled'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Apply Filters</button>
        <a class="btn btn-outline" href="{{ route('leaves.index') }}">Reset</a>
    </form>

    @if ($balances)
        <div class="card p-5">
            <h2 class="mb-3 text-[15px] font-semibold">Leave Balance — {{ $year }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($balances as $b)
                    @php $pct = $b['quota'] ? min(100, round($b['used'] / $b['quota'] * 100)) : 0; @endphp
                    <div class="rounded-xl p-4" style="border:1px solid var(--border);background:var(--surface-2)">
                        <div class="text-[12px] font-semibold">{{ $b['label'] }}</div>
                        <div class="mt-2 text-[22px] font-bold tabular-nums">{{ $b['remaining'] ?? '∞' }}<span class="text-[11px] font-normal" style="color:var(--muted)"> {{ $b['quota'] ? 'of ' . $b['quota'] . ' left' : 'no limit · ' . $b['used'] . ' taken' }}</span></div>
                        @if ($b['quota'])<div class="mt-2 h-1.5 rounded-full" style="background:var(--bar)"><div class="h-1.5 rounded-full" style="width:{{ $pct }}%;background:var(--brand)"></div></div>@endif
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-[11px]" style="color:var(--muted)">Includes pending requests so the balance is not over-committed.</p>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="p-5"><h2 class="text-[15px] font-semibold">Leave Requests <span class="ml-2 text-[11px] font-normal" style="color:var(--muted)">{{ $leaves->total() }} total</span></h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead style="color:var(--muted)">
                    <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                        <th class="px-5 py-3 text-left font-medium">Employee</th>
                        <th class="px-3 py-3 text-left font-medium">Type</th>
                        <th class="px-3 py-3 text-left font-medium">Dates</th>
                        <th class="px-3 py-3 text-right font-medium">Days</th>
                        <th class="px-3 py-3 text-left font-medium">Reason</th>
                        <th class="px-3 py-3 text-left font-medium">Status</th>
                        @if ($canManage)<th class="px-5 py-3 text-right font-medium">Actions</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaves as $l)
                        <tr style="border-bottom:1px solid var(--border)">
                            <td class="px-5 py-3">
                                <div class="font-medium">{{ $l->employee?->full_name ?? '—' }}</div>
                                <div class="font-mono text-[10px]" style="color:var(--muted)">{{ $l->employee?->employee_code }}</div>
                            </td>
                            <td class="px-3 py-3">{{ $l->type_label }}</td>
                            <td class="px-3 py-3 tabular-nums" style="color:var(--muted)">
                                {{ $l->from_date->format('d M Y') }}@if (!$l->from_date->isSameDay($l->to_date)) → {{ $l->to_date->format('d M Y') }}@endif
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $l->days }}</td>
                            <td class="max-w-[220px] truncate px-3 py-3" style="color:var(--muted)" title="{{ $l->reason }}">{{ $l->reason ?: '—' }}</td>
                            <td class="px-3 py-3">
                                <span class="badge" style="border-color:transparent;{{ $tone[$l->status] ?? '' }}">{{ ucfirst($l->status) }}</span>
                                @if ($l->decider)<div class="mt-1 text-[10px]" style="color:var(--muted)">by {{ $l->decider->name }}</div>@endif
                                @if ($l->decision_note)<div class="mt-0.5 text-[10px]" style="color:var(--muted)">“{{ $l->decision_note }}”</div>@endif
                            </td>
                            @if ($canManage)
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($l->status === 'pending')
                                            <form method="POST" action="{{ route('leaves.approve', $l) }}">
                                                @csrf
                                                <button class="btn btn-primary" style="padding:6px 10px;font-size:12px" type="submit">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('leaves.reject', $l) }}"
                                                  onsubmit="const n = prompt('Reason for rejection (optional):'); if (n === null) return false; this.decision_note.value = n;">
                                                @csrf
                                                <input type="hidden" name="decision_note" value="">
                                                <button class="btn btn-outline" style="padding:6px 10px;font-size:12px" type="submit">Reject</button>
                                            </form>
                                        @endif
                                        @if (in_array($l->status, ['pending', 'approved']))
                                            <form method="POST" action="{{ route('leaves.cancel', $l) }}" onsubmit="return confirm('{{ $l->status === 'approved' ? 'Cancel this leave? The leave attendance records will be removed.' : 'Cancel this request?' }}')">
                                                @csrf
                                                <button class="btn btn-danger" style="padding:6px 10px;font-size:12px" type="submit">Cancel</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 7 : 6 }}" class="px-5 py-12 text-center" style="color:var(--muted)">No leave requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $leaves->links() }}</div>
</x-layout>

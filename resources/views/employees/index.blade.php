<x-layout title="Employees" subtitle="Manage your workforce.">
    @php $canManage = auth()->user()->canManage(); @endphp
    @if ($canManage)
        <x-slot name="actions">
            <a href="{{ route('employees.create') }}" class="btn btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                Add Employee
            </a>
        </x-slot>
    @endif

    @php
        $cards = [
            ['label' => 'Total Employees', 'value' => $stats['total'],       'note' => 'All records',        'dot' => '#3b6cf6', 'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>'],
            ['label' => 'Active',          'value' => $stats['active'],      'note' => 'Currently working',  'dot' => '#16a34a', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
            ['label' => 'Inactive',        'value' => $stats['inactive'],    'note' => 'Not tracked',        'dot' => '#dc2626', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>'],
            ['label' => 'Departments',     'value' => $stats['departments'], 'note' => 'Distinct teams',     'dot' => '#f59e0b', 'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
        ];
    @endphp
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as $c)
            <div class="card p-4">
                <div class="flex items-start justify-between">
                    <div class="text-[28px] font-bold leading-none tabular-nums">{{ $c['value'] }}</div>
                    <span class="grid h-8 w-8 place-items-center rounded-full" style="background:var(--brand-soft);color:var(--brand)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $c['icon'] !!}</svg>
                    </span>
                </div>
                <div class="mt-3 text-[13px] font-semibold">{{ $c['label'] }}</div>
                <div class="mt-1 flex items-center gap-1.5 text-[10px]" style="color:var(--muted)">
                    <span style="width:7px;height:7px;border-radius:50%;background:{{ $c['dot'] }}"></span>{{ $c['note'] }}
                </div>
            </div>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-wrap items-center gap-3 p-5">
            <h2 class="text-[15px] font-semibold">Employee List</h2>
            <label class="search" style="margin-left:24px;background:var(--surface);width:300px">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" name="q" value="{{ $q }}" placeholder="Search by code, name or department...">
            </label>
            <button class="btn btn-outline" type="submit">Search</button>
            @if ($q)<a href="{{ route('employees.index') }}" class="btn btn-ghost">Clear</a>@endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead style="color:var(--muted)">
                    <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                        <th class="px-5 py-3 text-left font-medium">ID</th>
                        <th class="px-3 py-3 text-left font-medium">Employee</th>
                        <th class="px-3 py-3 text-left font-medium">Department</th>
                        <th class="px-3 py-3 text-left font-medium">Designation</th>
                        <th class="px-3 py-3 text-left font-medium">Shift</th>
                        <th class="px-3 py-3 text-left font-medium">Status</th>
                        @if ($canManage)<th class="px-5 py-3 text-right font-medium">Actions</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $e)
                        <tr style="border-bottom:1px solid var(--border)">
                            <td class="px-5 py-3 font-mono text-[11px]" style="color:var(--muted)">{{ $e->employee_code }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-8 w-8 flex-none place-items-center rounded-full text-[11px] font-semibold" style="background:var(--brand-soft);color:var(--brand)">
                                        {{ strtoupper(mb_substr($e->first_name, 0, 1) . mb_substr($e->last_name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="font-medium">{{ $e->full_name }}</div>
                                        @if ($e->email)<div class="text-[11px]" style="color:var(--muted)">{{ $e->email }}</div>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $e->department ?? '—' }}</td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $e->designation ?? '—' }}</td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $e->shift?->name ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <span class="badge" style="border-color:transparent;{{ $e->is_active ? 'background:rgba(34,197,94,.14);color:#16a34a' : 'background:var(--surface-2);color:var(--muted)' }}">
                                    {{ $e->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('employees.edit', $e) }}" class="btn btn-ghost" style="padding:6px 10px;font-size:12px">Edit</a>
                                        <form method="POST" action="{{ route('employees.destroy', $e) }}" onsubmit="return confirm('Delete this employee?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger" style="padding:6px 10px;font-size:12px" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 7 : 6 }}" class="px-5 py-10 text-center" style="color:var(--muted)">No employees yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $employees->links() }}</div>
</x-layout>

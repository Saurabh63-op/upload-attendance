<x-layout title="Employees" subtitle="Manage your workforce.">
    <x-slot name="actions">
        <a href="{{ route('employees.create') }}" class="btn btn-primary">+ Add employee</a>
    </x-slot>

    <form method="GET" class="card-glass mb-4 flex items-center gap-2 p-3">
        <input class="input flex-1" name="q" value="{{ $q }}" placeholder="Search by code, name or department…">
        <button class="btn btn-outline" type="submit">Search</button>
        @if ($q)<a href="{{ route('employees.index') }}" class="btn btn-ghost">Clear</a>@endif
    </form>

    <div class="card-glass overflow-hidden">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="px-4 py-3 text-left">Code</th>
                    <th class="px-4 py-3 text-left">Name</th>
                    <th class="px-4 py-3 text-left">Department</th>
                    <th class="px-4 py-3 text-left">Designation</th>
                    <th class="px-4 py-3 text-left">Shift</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/80">
                @forelse ($employees as $e)
                    <tr class="hover:bg-white/60">
                        <td class="px-4 py-3 font-mono text-xs">{{ $e->employee_code }}</td>
                        <td class="px-4 py-3 font-medium">{{ $e->full_name }}</td>
                        <td class="px-4 py-3">{{ $e->department ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $e->designation ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $e->shift?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="badge {{ $e->is_active ? 'bg-green-200 text-green-950 border-green-400' : 'bg-slate-200 text-slate-900 border-slate-400' }}">
                                {{ $e->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('employees.edit', $e) }}" class="btn btn-ghost">Edit</a>
                            <form method="POST" action="{{ route('employees.destroy', $e) }}" class="inline" onsubmit="return confirm('Delete this employee?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center opacity-50">No employees yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $employees->links() }}</div>
</x-layout>

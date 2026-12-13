<x-layout title="Users" subtitle="Control who can sign in and what they can do.">
    @php
        $roleTone = [
            'admin'    => 'background:rgba(239,68,68,.14);color:#dc2626',
            'hr'       => 'background:rgba(59,108,246,.14);color:#3b6cf6',
            'viewer'   => 'background:var(--surface-2);color:var(--muted)',
            'employee' => 'background:rgba(34,197,94,.14);color:#16a34a',
        ];
    @endphp
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="p-5"><h2 class="text-[15px] font-semibold">All Users <span class="ml-2 text-[11px] font-normal" style="color:var(--muted)">{{ $users->count() }} total</span></h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead style="color:var(--muted)">
                        <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                            <th class="px-5 py-3 text-left font-medium">User</th>
                            <th class="px-3 py-3 text-left font-medium">Role</th>
                            <th class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr style="border-bottom:1px solid var(--border)">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-8 w-8 flex-none place-items-center rounded-full text-[11px] font-semibold" style="background:var(--brand-soft);color:var(--brand)">{{ $u->initials }}</span>
                                        <div>
                                            <div class="font-medium">{{ $u->name }} @if ($u->id === auth()->id())<span class="text-[10px]" style="color:var(--muted)">(you)</span>@endif</div>
                                            <div class="text-[11px]" style="color:var(--muted)">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="badge" style="border-color:transparent;{{ $roleTone[$u->role] ?? '' }}">{{ ucfirst($u->role) }}</span>
                                    @if ($u->employee)<div class="mt-1 font-mono text-[10px]" style="color:var(--muted)">{{ $u->employee->employee_code }}</div>@endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('users.edit', $u) }}" class="btn btn-ghost" style="padding:6px 10px;font-size:12px">Edit</a>
                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Delete this user?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-danger" style="padding:6px 10px;font-size:12px" type="submit">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <form class="card h-fit p-5" method="POST" action="{{ route('users.store') }}">
                @csrf
                <h2 class="mb-4 text-[15px] font-semibold">Add User</h2>
                <div class="space-y-3">
                    <div>
                        <label class="label">Role *</label>
                        <select class="input" name="role" id="roleSelect" required>
                            @foreach (\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected(old('role', 'viewer') === $r)>{{ ucfirst($r) }}</option>@endforeach
                        </select>
                    </div>
                    <div id="employeeBox" style="display:none">
                        <label class="label">Employee *</label>
                        <select class="input" name="employee_id" id="employeeSelect">
                            <option value="">Select employee…</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" data-name="{{ $e->first_name }} {{ $e->last_name }}" data-email="{{ $e->email }}" @selected(old('employee_id') == $e->id)>{{ $e->employee_code }} — {{ $e->first_name }} {{ $e->last_name }}</option>
                            @endforeach
                        </select>
                        @if ($employees->isEmpty())<p class="mt-1 text-[11px]" style="color:var(--muted)">Every active employee already has a login.</p>@endif
                    </div>
                    <div><label class="label">Name *</label><input class="input" name="name" id="nameInput" value="{{ old('name') }}" required></div>
                    <div><label class="label">Email *</label><input class="input" type="email" name="email" id="emailInput" value="{{ old('email') }}" required></div>
                    <div><label class="label">Password * (min 8)</label><input class="input" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
                    <button class="btn btn-primary w-full" type="submit">Create User</button>
                </div>
            </form>

            <div class="card p-5 text-[12px]" style="color:var(--muted)">
                <h3 class="mb-2 text-[13px] font-semibold" style="color:var(--text)">What each role can do</h3>
                <p><b style="color:var(--text)">Admin</b> — everything, including users.</p>
                <p class="mt-1.5"><b style="color:var(--text)">HR</b> — manage employees, shifts, attendance, imports and leaves.</p>
                <p class="mt-1.5"><b style="color:var(--text)">Viewer</b> — read-only access to everyone's data, and exports.</p>
                <p class="mt-1.5"><b style="color:var(--text)">Employee</b> — sees only their own attendance and leave, can request leave.</p>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const role = document.getElementById('roleSelect'), box = document.getElementById('employeeBox');
            const emp = document.getElementById('employeeSelect'), name = document.getElementById('nameInput'), email = document.getElementById('emailInput');
            function toggle() { box.style.display = role.value === 'employee' ? '' : 'none'; emp.required = role.value === 'employee'; }
            role.addEventListener('change', toggle); toggle();
            // Convenience: pre-fill name / email from the chosen employee (still editable).
            emp.addEventListener('change', () => {
                const o = emp.selectedOptions[0];
                if (o && o.value) { if (!name.value) name.value = o.dataset.name; if (!email.value && o.dataset.email) email.value = o.dataset.email; }
            });
        })();
    </script>
</x-layout>

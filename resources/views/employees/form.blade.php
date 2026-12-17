<x-layout title="{{ $employee->exists ? 'Edit Employee' : 'Add Employee' }}" subtitle="{{ $employee->exists ? 'Update the details of this employee.' : 'Create a new employee record.' }}">
    @php
        $initials = $employee->exists ? strtoupper(mb_substr($employee->first_name, 0, 1) . mb_substr($employee->last_name, 0, 1)) : null;
    @endphp
    <form method="POST" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($employee->exists) @method('PUT') @endif

        {{-- Summary card --}}
        <div class="card flex h-fit flex-col items-center p-6 text-center">
            <span id="avatarPreview" class="grid h-20 w-20 place-items-center rounded-full text-[24px] font-bold" style="background:var(--brand-soft);color:var(--brand)">
                @if ($initials){{ $initials }}@else
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                @endif
            </span>
            <div id="namePreview" class="mt-4 text-[15px] font-semibold">{{ $employee->exists ? $employee->full_name : 'New Employee' }}</div>
            <div id="rolePreview" class="mt-1 text-[12px]" style="color:var(--muted)">{{ $employee->designation ?: 'Designation' }}</div>

            <label class="mt-5 flex w-full cursor-pointer items-center justify-between rounded-lg px-4 py-3" style="border:1px solid var(--border);background:var(--surface-2)">
                <div class="text-left">
                    <div class="text-[13px] font-semibold">Active</div>
                    <div class="text-[11px]" style="color:var(--muted)">Include in attendance</div>
                </div>
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-[var(--brand)]" @checked(old('is_active', $employee->is_active ?? true))>
            </label>
        </div>

        {{-- Fields --}}
        <div class="card p-6 lg:col-span-2">
            <h2 class="mb-4 text-[15px] font-semibold">Personal Details</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">First name *</label>
                    <input class="input" id="first_name" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required>
                </div>
                <div>
                    <label class="label">Last name *</label>
                    <input class="input" id="last_name" name="last_name" value="{{ old('last_name', $employee->last_name) }}" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Email</label>
                    <input class="input" type="email" name="email" value="{{ old('email', $employee->email) }}" placeholder="name@company.com">
                </div>
            </div>

            <h2 class="mb-4 mt-8 text-[15px] font-semibold">Work Details</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Employee code</label>
                    <input class="input" value="{{ $employee->employee_code ?: 'Auto-generated on save' }}" readonly disabled style="opacity:.7">
                </div>
                <div>
                    <label class="label">Date of joining *</label>
                    <input class="input" type="date" name="date_of_joining" value="{{ old('date_of_joining', optional($employee->date_of_joining)->toDateString() ?? now()->toDateString()) }}" required>
                </div>
                <div>
                    <label class="label">Department</label>
                    <input class="input" name="department" value="{{ old('department', $employee->department) }}">
                </div>
                <div>
                    <label class="label">Designation</label>
                    <input class="input" id="designation" name="designation" value="{{ old('designation', $employee->designation) }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Shift</label>
                    <select class="input" name="shift_id">
                        <option value="">— No shift —</option>
                        @foreach ($shifts as $s)
                            <option value="{{ $s->id }}" @selected(old('shift_id', $employee->shift_id) == $s->id)>
                                {{ $s->name }} ({{ \App\Support\Fmt::time($s->start_time) }} – {{ \App\Support\Fmt::time($s->end_time) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-8 flex items-center justify-end gap-2 pt-5" style="border-top:1px solid var(--border)">
                <a href="{{ route('employees.index') }}" class="btn btn-outline">Cancel</a>
                <button class="btn btn-primary" type="submit">{{ $employee->exists ? 'Save Changes' : 'Add Employee' }}</button>
            </div>
        </div>
    </form>

    <script>
        (function () {
            const f = document.getElementById('first_name'), l = document.getElementById('last_name'), d = document.getElementById('designation');
            const av = document.getElementById('avatarPreview'), nm = document.getElementById('namePreview'), rl = document.getElementById('rolePreview');
            const placeholder = av.innerHTML;
            function update() {
                const a = f.value.trim(), b = l.value.trim();
                nm.textContent = (a + ' ' + b).trim() || 'New Employee';
                rl.textContent = d.value.trim() || 'Designation';
                const ini = ((a[0] || '') + (b[0] || '')).toUpperCase();
                av.innerHTML = ini || placeholder;
            }
            [f, l, d].forEach(el => el.addEventListener('input', update));
        })();
    </script>
</x-layout>

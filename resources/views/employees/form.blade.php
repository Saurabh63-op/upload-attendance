<x-layout title="{{ $employee->exists ? 'Edit employee' : 'Add employee' }}">
    <form method="POST" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}" class="card-glass mx-auto max-w-2xl p-6">
        @csrf
        @if ($employee->exists) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Employee code *</label>
                <input class="input" name="employee_code" value="{{ old('employee_code', $employee->employee_code) }}" placeholder="Auto (EMP0001)">
                @error('employee_code')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="label">Date of joining *</label>
                <input class="input" type="date" name="date_of_joining" value="{{ old('date_of_joining', optional($employee->date_of_joining)->toDateString() ?? now()->toDateString()) }}" required>
            </div>
            <div>
                <label class="label">First name *</label>
                <input class="input" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required>
            </div>
            <div>
                <label class="label">Last name *</label>
                <input class="input" name="last_name" value="{{ old('last_name', $employee->last_name) }}" required>
            </div>
            <div>
                <label class="label">Email</label>
                <input class="input" type="email" name="email" value="{{ old('email', $employee->email) }}">
            </div>
            <div>
                <label class="label">Department</label>
                <input class="input" name="department" value="{{ old('department', $employee->department) }}">
            </div>
            <div>
                <label class="label">Designation</label>
                <input class="input" name="designation" value="{{ old('designation', $employee->designation) }}">
            </div>
            <div>
                <label class="label">Shift</label>
                <select class="input" name="shift_id">
                    <option value="">— No shift —</option>
                    @foreach ($shifts as $s)
                        <option value="{{ $s->id }}" @selected(old('shift_id', $employee->shift_id) == $s->id)>
                            {{ $s->name }} ({{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 sm:col-span-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $employee->is_active ?? true))>
                <span class="text-sm">Active</span>
            </label>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2">
            <a href="{{ route('employees.index') }}" class="btn btn-ghost">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $employee->exists ? 'Save changes' : 'Add employee' }}</button>
        </div>
    </form>
</x-layout>

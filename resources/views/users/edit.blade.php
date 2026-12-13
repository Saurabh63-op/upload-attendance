<x-layout title="Edit User" subtitle="Update details, role or reset the password.">
    <form method="POST" action="{{ route('users.update', $user) }}" class="card mx-auto max-w-xl p-6">
        @csrf @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Name *</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div>
                <label class="label">Role *</label>
                <select class="input" name="role" id="roleSelect" required>
                    @foreach (\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ ucfirst($r) }}</option>@endforeach
                </select>
            </div>
            <div id="employeeBox" class="sm:col-span-2" style="display:none">
                <label class="label">Employee *</label>
                <select class="input" name="employee_id" id="employeeSelect">
                    <option value="">Select employee…</option>
                    @foreach ($employees as $e)
                        <option value="{{ $e->id }}" @selected(old('employee_id', $user->employee_id) == $e->id)>{{ $e->employee_code }} — {{ $e->first_name }} {{ $e->last_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2"><label class="label">Email *</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="sm:col-span-2">
                <label class="label">New password</label>
                <input class="input" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep the current password">
            </div>
        </div>
        <div class="mt-6 flex items-center justify-end gap-2 pt-5" style="border-top:1px solid var(--border)">
            <a href="{{ route('users.index') }}" class="btn btn-outline">Cancel</a>
            <button class="btn btn-primary" type="submit">Save Changes</button>
        </div>
    </form>
    <script>
        (function () {
            const role = document.getElementById('roleSelect'), box = document.getElementById('employeeBox'), emp = document.getElementById('employeeSelect');
            function toggle() { box.style.display = role.value === 'employee' ? '' : 'none'; emp.required = role.value === 'employee'; }
            role.addEventListener('change', toggle); toggle();
        })();
    </script>
</x-layout>

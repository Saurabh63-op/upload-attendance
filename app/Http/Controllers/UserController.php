<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::with('employee')->orderBy('name')->get(),
            'employees' => $this->employeesWithoutLogin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|max:100',
            'role' => ['required', Rule::in(User::ROLES)],
            'employee_id' => ['nullable', 'required_if:role,employee', 'exists:employees,id', 'unique:users,employee_id'],
        ], [
            'employee_id.required_if' => 'Choose which employee this login belongs to.',
            'employee_id.unique' => 'This employee already has a login.',
        ]);

        if ($data['role'] !== 'employee') {
            $data['employee_id'] = null;
        }

        User::create($data);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'employees' => $this->employeesWithoutLogin($user->employee_id),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|max:100',
            'role' => ['required', Rule::in(User::ROLES)],
            'employee_id' => ['nullable', 'required_if:role,employee', 'exists:employees,id', Rule::unique('users', 'employee_id')->ignore($user->id)],
        ], [
            'employee_id.required_if' => 'Choose which employee this login belongs to.',
            'employee_id.unique' => 'This employee already has a login.',
        ]);

        if ($user->isAdmin() && $data['role'] !== 'admin' && $this->isLastAdmin($user)) {
            return back()->with('error', 'You cannot remove the role of the last admin.')->withInput();
        }

        if ($data['role'] !== 'employee') {
            $data['employee_id'] = null;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        if ($user->isAdmin() && $this->isLastAdmin($user)) {
            return back()->with('error', 'You cannot delete the last admin.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    private function isLastAdmin(User $user): bool
    {
        return User::where('role', 'admin')->where('id', '!=', $user->id)->doesntExist();
    }

    /** Active employees that do not have a login yet (plus the one currently linked, when editing). */
    private function employeesWithoutLogin(?int $keepId = null)
    {
        return Employee::where('is_active', true)
            ->where(fn ($q) => $q->whereDoesntHave('user')->when($keepId, fn ($q2) => $q2->orWhere('id', $keepId)))
            ->orderBy('employee_code')
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'email']);
    }
}

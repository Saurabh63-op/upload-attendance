<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->get('q');
        $employees = Employee::with('shift')
            ->when($q, fn($qb) => $qb->where(function ($w) use ($q) {
                $w->where('employee_code', 'like', "%{$q}%")
                  ->orWhere('first_name', 'like', "%{$q}%")
                  ->orWhere('last_name', 'like', "%{$q}%")
                  ->orWhere('department', 'like', "%{$q}%");
            }))
            ->orderBy('employee_code')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total'       => Employee::count(),
            'active'      => Employee::where('is_active', true)->count(),
            'inactive'    => Employee::where('is_active', false)->count(),
            'departments' => Employee::whereNotNull('department')->where('department', '!=', '')->distinct()->count('department'),
        ];

        return view('employees.index', compact('employees', 'q', 'stats'));
    }

    public function create(): View
    {
        return view('employees.form', [
            'employee' => new Employee(),
            'shifts' => Shift::orderBy('start_time')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['employee_code'] = $this->nextCode();
        Employee::create($data);
        return redirect()->route('employees.index')->with('success', 'Employee added.');
    }

    public function edit(Employee $employee): View
    {
        return view('employees.form', [
            'employee' => $employee,
            'shifts' => Shift::orderBy('start_time')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validateData($request, $employee->id);
        unset($data['employee_code']); // code is system-generated and never changes
        $wasActive = $employee->is_active;
        $employee->update($data);

        // Employee just left: cut off app access and remove their biometric data right away.
        if ($wasActive && !$employee->is_active) {
            $this->offboard($employee);
            return redirect()->route('employees.index')
                ->with('success', 'Employee marked inactive. App logins were signed out and face data was deleted. Attendance history is kept.');
        }

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    /** Sign out every app login and delete face data + profile photo. Attendance records stay for payroll/audit. */
    private function offboard(Employee $employee): void
    {
        \App\Models\User::where('employee_id', $employee->id)->get()->each(fn ($u) => $u->tokens()->delete());
        $employee->faceTemplates()->delete();
        \App\Services\PunchPhoto::delete($employee->profile_photo);
        $employee->forceFill(['profile_photo' => null])->save();
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        \App\Services\PunchPhoto::purgeEmployee($employee->id); // also remove their selfies
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
    }

    /** Next code like EMP006: highest numeric suffix across all existing codes + 1. */
    private function nextCode(): string
    {
        $max = Employee::pluck('employee_code')
            ->map(fn ($c) => preg_match('/(\d+)$/', $c, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        do {
            $code = 'EMP' . str_pad((string) ++$max, 3, '0', STR_PAD_LEFT);
        } while (Employee::where('employee_code', $code)->exists());

        return $code;
    }

    private function validateData(Request $r, ?int $ignoreId = null): array
    {
        return $r->validate([
            'first_name'    => 'required|string|max:100',
            'last_name'     => 'required|string|max:100',
            'email'         => 'nullable|email|max:150',
            'department'    => 'nullable|string|max:100',
            'designation'   => 'nullable|string|max:100',
            'date_of_joining' => 'required|date',
            'shift_id'      => 'nullable|exists:shifts,id',
            'is_active'     => 'sometimes|boolean',
        ]) + ['is_active' => $r->boolean('is_active', true)];
    }
}

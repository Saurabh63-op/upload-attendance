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
        $employee->update($data);
        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
    }

    private function validateData(Request $r, ?int $ignoreId = null): array
    {
        return $r->validate([
            'employee_code' => 'required|string|max:50|unique:employees,employee_code,' . ($ignoreId ?? 'NULL'),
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

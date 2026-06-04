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

        return view('employees.index', compact('employees', 'q'));
    }

    public function create(): View
    {
        $employee = new Employee();
        $employee->employee_code = $this->nextEmployeeCode();

        return view('employees.form', [
            'employee' => $employee,
            'shifts' => Shift::orderBy('start_time')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $expectedCode = $this->nextEmployeeCode();
        $enteredCode = strtoupper(trim((string) ($data['employee_code'] ?? '')));

        if ($enteredCode === '') {
            $data['employee_code'] = $expectedCode;
        } elseif ($enteredCode !== $expectedCode) {
            return back()
                ->withErrors([
                    'employee_code' => "Invalid sequence. Next employee code must be {$expectedCode}.",
                ])
                ->withInput();
        } else {
            $data['employee_code'] = $enteredCode;
        }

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
            'employee_code' => 'nullable|string|max:50|unique:employees,employee_code,' . ($ignoreId ?? 'NULL'),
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

    private function nextEmployeeCode(): string
    {
        $lastCode = Employee::query()
            ->where('employee_code', 'regexp', '^EMP[0-9]+$')
            ->orderByRaw('CAST(SUBSTRING(employee_code, 4) AS UNSIGNED) DESC')
            ->value('employee_code');

        $nextNumber = 1;
        if ($lastCode && preg_match('/^EMP(\d+)$/', $lastCode, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        return 'EMP' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function trash()
    {
        $employees = Employee::onlyTrashed()->with('shift')->paginate(20);
        return view('employees.trash', compact('employees'));
    }

    public function restore($id): RedirectResponse
    {
        $employee = Employee::withTrashed()->find($id);
        if (! $employee) {
            return redirect()->route('employees.index')->with('error', 'Employee not found.');
        }
        $employee->restore();
        return redirect()->route('employees.index')->with('success', 'Employee restored.');
    }

    public function forceDelete(Employee $employee): RedirectResponse
    {
        $employee->forceDelete();
        return redirect()->route('employees.trash')->with('success', 'Employee deleted permanently.');
    }
}

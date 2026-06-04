<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceExport;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $status, $empId] = $this->filters($request);

        $records = $this->baseQuery($from, $to, $status, $empId)
            ->orderByDesc('duty_date')
            ->orderBy('employee_id')
            ->paginate(50)
            ->withQueryString();

        $employees = Employee::orderBy('employee_code')->get(['id', 'employee_code', 'first_name', 'last_name']);

        return view('attendance.index', compact('records', 'employees', 'from', 'to', 'status', 'empId'));
    }

    public function export(Request $request): Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        [$from, $to, $status, $empId] = $this->filters($request);
        $filename = 'attendance_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new AttendanceExport($from, $to, $status, $empId), $filename);
    }

    private function baseQuery(string $from, string $to, ?string $status, ?string $empId)
    {
        return Attendance::with(['employee.shift'])
            ->whereBetween('duty_date', [$from, $to])
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($empId, fn($q) => $q->where('employee_id', $empId));
    }

    private function filters(Request $request): array
    {
        return [
            $request->get('from', now()->subDays(7)->toDateString()),
            $request->get('to', now()->toDateString()),
            $request->get('status'),
            $request->get('employee_id'),
        ];
    }
}

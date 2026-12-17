<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Employee;
use App\Services\AttendanceCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    private const TRACKED = ['status', 'check_in', 'check_out', 'total_hours', 'overtime_hours', 'is_late', 'is_early_exit'];

    public function index(Request $request): View
    {
        [$from, $to, $status, $empId] = $this->filters($request);

        $records = $this->query($from, $to, $status, $empId)
            ->with(['employee.shift'])
            ->orderByDesc('duty_date')
            ->orderBy('employee_id')
            ->paginate(50)
            ->withQueryString();

        $employees = Employee::orderBy('employee_code')->get(['id', 'employee_code', 'first_name', 'last_name']);

        return view('attendance.index', compact('records', 'employees', 'from', 'to', 'status', 'empId'));
    }

    /** CSV download of the currently filtered records (opens in Excel). */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $status, $empId] = $this->filters($request);
        $query = $this->query($from, $to, $status, $empId)->with(['employee.shift'])
            ->orderBy('duty_date')->orderBy('employee_id');

        $filename = "attendance_{$from}_to_{$to}.csv";

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads it correctly
            fputcsv($out, ['Date', 'Employee Code', 'Employee', 'Department', 'Shift', 'Check-in', 'Check-out',
                'Work Hours', 'Overtime Hours', 'Status', 'Late', 'Early Exit', 'Source']);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, array_map([self::class, 'csvSafe'], [
                        $r->duty_date->toDateString(),
                        $r->employee?->employee_code,
                        $r->employee?->full_name,
                        $r->employee?->department,
                        $r->employee?->shift?->name,
                        $r->check_in?->format('H:i'),
                        $r->check_out?->format('H:i'),
                        number_format((float) $r->total_hours, 2, '.', ''),
                        number_format((float) $r->overtime_hours, 2, '.', ''),
                        $r->status,
                        $r->is_late ? 'Yes' : 'No',
                        $r->is_early_exit ? 'Yes' : 'No',
                        ucfirst((string) $r->source),
                    ]));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Printer-friendly page — use the browser's "Save as PDF". */
    public function print(Request $request): View
    {
        [$from, $to, $status, $empId] = $this->filters($request);
        $limit = 2000;

        $total = $this->query($from, $to, $status, $empId)->count();
        $records = $this->query($from, $to, $status, $empId)->with(['employee.shift'])
            ->orderBy('duty_date')->orderBy('employee_id')->limit($limit)->get();

        return view('attendance.print', compact('records', 'from', 'to', 'status', 'total', 'limit'));
    }

    public function create(Request $request): View
    {
        return view('attendance.form', [
            'record' => new Attendance([
                'employee_id' => $request->get('employee_id'),
                'duty_date' => $request->get('date', now()->toDateString()),
                'status' => 'present',
            ]),
            'employees' => $this->employeesWithShift(),
            'audits' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $employee = Employee::with('shift')->findOrFail($data['employee_id']);

        if (Attendance::where('employee_id', $employee->id)->whereDate('duty_date', $data['duty_date'])->exists()) {
            return back()->withInput()->with('error', 'A record already exists for this employee on that date. Edit it instead.');
        }

        $payload = $this->buildPayload($employee, $data['duty_date'], $data['status'], $data['check_in'] ?? null, $data['check_out'] ?? null);
        if (is_string($payload)) {
            return back()->withInput()->with('error', $payload);
        }

        DB::transaction(function () use ($payload) {
            $record = Attendance::create($payload);
            AttendanceAudit::record('created', $record, $this->plain(collect($payload)->only(self::TRACKED)->all()));
        });

        return redirect()->route('attendance.index', ['from' => $data['duty_date'], 'to' => $data['duty_date']])
            ->with('success', 'Attendance record added.');
    }

    public function edit(Attendance $attendance): View
    {
        return view('attendance.form', [
            'record' => $attendance->load('employee.shift'),
            'employees' => $this->employeesWithShift(),
            'audits' => AttendanceAudit::with('user')->where('attendance_id', $attendance->id)->latest()->limit(15)->get(),
        ]);
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $this->validated($request, false);
        $employee = Employee::with('shift')->findOrFail($attendance->employee_id);

        $payload = $this->buildPayload($employee, $attendance->duty_date->toDateString(), $data['status'], $data['check_in'] ?? null, $data['check_out'] ?? null);
        if (is_string($payload)) {
            return back()->withInput()->with('error', $payload);
        }

        DB::transaction(function () use ($attendance, $payload) {
            $old = $this->plain($attendance->only(self::TRACKED));
            $attendance->update($payload);
            $changes = [];
            foreach ($attendance->getChanges() as $field => $new) {
                if (in_array($field, self::TRACKED, true)) {
                    $changes[$field] = [$old[$field] ?? null, $this->plain([$field => $attendance->{$field}])[$field]];
                }
            }
            if ($changes) {
                AttendanceAudit::record('updated', $attendance, $changes);
            }
        });

        return redirect()->route('attendance.index', ['from' => $attendance->duty_date->toDateString(), 'to' => $attendance->duty_date->toDateString()])
            ->with('success', 'Attendance record updated.');
    }

    /** A punch selfie. Admin/HR only (route middleware); the file lives on the private disk. */
    public function photo(Attendance $attendance, string $type)
    {
        abort_unless(in_array($type, ['in', 'out'], true), 404);

        return \App\Services\PunchPhoto::response($type === 'in' ? $attendance->check_in_photo : $attendance->check_out_photo);
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        DB::transaction(function () use ($attendance) {
            AttendanceAudit::record('deleted', $attendance, $this->plain($attendance->only(self::TRACKED)));
            $attendance->delete();
        });

        return back()->with('success', 'Attendance record deleted.');
    }

    // ---------------------------------------------------------------------

    /** Make tracked values JSON-friendly (dates/booleans/decimals as plain scalars). */
    private function plain(array $values): array
    {
        return array_map(function ($v) {
            if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d H:i');
            if (is_bool($v)) return $v ? 1 : 0;
            if (is_numeric($v) && !is_int($v)) return (float) $v;
            return $v;
        }, $values);
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'status' => ['nullable', Rule::in(AttendanceCalculator::STATUSES)],
            'employee_id' => 'nullable|integer',
        ]);

        return [
            $request->get('from') ?: now()->subDays(7)->toDateString(),
            $request->get('to') ?: now()->toDateString(),
            $request->get('status'),
            $request->get('employee_id'),
        ];
    }

    private function query(string $from, string $to, ?string $status, $empId): Builder
    {
        return Attendance::query()
            ->whereBetween('duty_date', [$from, $to])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($empId, fn ($q) => $q->where('employee_id', $empId));
    }

    private function employeesWithShift()
    {
        return Employee::with('shift:id,name,start_time,end_time')->where('is_active', true)
            ->orderBy('employee_code')->get();
    }

    private function validated(Request $request, bool $creating): array
    {
        $time = ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'];

        return $request->validate(array_filter([
            'employee_id' => $creating ? 'required|exists:employees,id' : null,
            'duty_date' => $creating ? 'required|date' : null,
            'status' => ['required', Rule::in(AttendanceCalculator::STATUSES)],
            'check_in' => $time,
            'check_out' => $time,
        ]), ['check_in.regex' => 'Check-in must be a valid time.', 'check_out.regex' => 'Check-out must be a valid time.']);
    }

    /** Returns the DB payload, or an error message string. */
    private function buildPayload(Employee $employee, string $date, string $status, ?string $in, ?string $out): array|string
    {
        $hasTimes = in_array($status, ['present', 'half_day'], true);
        $in = $hasTimes ? AttendanceCalculator::normaliseTime($in) : null;
        $out = $hasTimes ? AttendanceCalculator::normaliseTime($out) : null;

        if ($out && !$in) {
            return 'Check-out needs a check-in time.';
        }
        if (($in || $out) && !$employee->shift) {
            return 'This employee has no shift assigned. Assign a shift first so hours and lateness can be calculated.';
        }

        $m = AttendanceCalculator::compute(
            $date, $in, $out,
            $employee->shift?->start_time ?? '00:00:00',
            $employee->shift?->end_time ?? '00:00:00'
        );

        return [
            'employee_id' => $employee->id,
            'shift_id' => $employee->shift_id,
            'duty_date' => $date,
            'check_in' => $m['check_in'],
            'check_out' => $m['check_out'],
            'status' => $status,
            'total_hours' => $m['total_hours'],
            'overtime_hours' => $m['overtime_hours'],
            'is_late' => $m['is_late'],
            'is_early_exit' => $m['is_early_exit'],
            // Entered or edited by HR/admin on the website (an edit takes over a face record).
            'source' => 'manual',
        ];
    }

    /** Stop spreadsheet formula injection from text fields. */
    public static function csvSafe($value)
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)
            ? "'" . $value
            : $value;
    }
}

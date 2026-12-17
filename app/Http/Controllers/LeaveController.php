<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'cancelled'])],
            'employee_id' => 'nullable|integer',
        ]);
        $status = $request->get('status');
        $empId = $request->get('employee_id');

        $leaves = LeaveRequest::with(['employee', 'requester', 'decider'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($empId, fn ($q) => $q->where('employee_id', $empId))
            ->orderByRaw("status = 'pending' desc")
            ->orderByDesc('from_date')
            ->paginate(20)
            ->withQueryString();

        $counts = LeaveRequest::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $employees = Employee::orderBy('employee_code')->get(['id', 'employee_code', 'first_name', 'last_name']);
        $year = now()->year;
        $balances = $empId ? LeaveService::balances((int) $empId, $year) : null;

        return view('leaves.index', compact('leaves', 'counts', 'employees', 'status', 'empId', 'balances', 'year'));
    }

    public function create(): View
    {
        $employees = Employee::where('is_active', true)->orderBy('employee_code')->get(['id', 'employee_code', 'first_name', 'last_name']);
        $year = now()->year;
        $balances = $employees->mapWithKeys(fn ($e) => [$e->id => LeaveService::balances($e->id, $year)]);

        return view('leaves.create', compact('employees', 'balances', 'year'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type' => ['required', Rule::in(array_keys(config('leave.types')))],
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'nullable|string|max:500',
        ]);

        $result = LeaveService::createRequest(
            (int) $data['employee_id'], $data['leave_type'], $data['from_date'], $data['to_date'],
            $data['reason'] ?? null, $request->user()->id
        );

        if (is_string($result)) {
            return back()->withInput()->with('error', $result);
        }

        return redirect()->route('leaves.index')->with('success', "Leave request created ({$result->days} day(s)). Approve it to mark attendance.");
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved.');
        }

        $from = $leave->from_date->toDateString();
        $to = $leave->to_date->toDateString();
        $dates = LeaveService::workingDates($from, $to);

        $remaining = LeaveService::remaining($leave->employee_id, $leave->leave_type, $leave->from_date->year, false, $leave->id);
        if ($remaining !== null && $leave->days > $remaining) {
            return back()->with('error', "Cannot approve: only {$remaining} day(s) of balance left.");
        }

        // Never overwrite real work data.
        $worked = Attendance::where('employee_id', $leave->employee_id)
            ->whereBetween('duty_date', [$from, $to])
            ->whereIn('status', ['present', 'half_day'])
            ->orderBy('duty_date')->pluck('duty_date')->map->format('d M')->all();
        if ($worked) {
            return back()->with('error', 'Cannot approve: attendance (present / half day) already exists on ' . implode(', ', $worked) . '. Edit or delete those records first.');
        }

        $employee = Employee::find($leave->employee_id);

        DB::transaction(function () use ($leave, $dates, $employee, $request) {
            foreach ($dates as $date) {
                $record = Attendance::where('employee_id', $leave->employee_id)->whereDate('duty_date', $date)->first();
                $before = $record?->status;

                $payload = [
                    'employee_id' => $leave->employee_id, 'shift_id' => $employee->shift_id, 'duty_date' => $date,
                    'check_in' => null, 'check_out' => null, 'status' => 'leave',
                    'total_hours' => 0, 'overtime_hours' => 0, 'is_late' => false, 'is_early_exit' => false,
                    'source' => 'leave',
                ];
                $record ? $record->update($payload) : $record = Attendance::create($payload);

                AttendanceAudit::record('leave', $record, ['status' => [$before, 'leave'], 'leave_request' => $leave->id]);
            }

            $leave->update(['status' => 'approved', 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => null]);
        });

        return back()->with('success', 'Leave approved and attendance marked as leave.');
    }

    public function reject(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be rejected.');
        }
        $data = $request->validate(['decision_note' => 'nullable|string|max:500']);

        $leave->update(['status' => 'rejected', 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['decision_note'] ?? null]);

        return back()->with('success', 'Leave request rejected.');
    }

    public function cancel(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if (!in_array($leave->status, ['pending', 'approved'], true)) {
            return back()->with('error', 'This request can no longer be cancelled.');
        }

        DB::transaction(function () use ($leave, $request) {
            if ($leave->status === 'approved') {
                // Remove the leave attendance this request created.
                $records = Attendance::where('employee_id', $leave->employee_id)
                    ->whereBetween('duty_date', [$leave->from_date->toDateString(), $leave->to_date->toDateString()])
                    ->where('status', 'leave')->get();
                foreach ($records as $r) {
                    AttendanceAudit::record('deleted', $r, ['status' => ['leave', null], 'leave_request' => $leave->id]);
                    $r->delete();
                }
            }
            $leave->update(['status' => 'cancelled', 'decided_by' => $request->user()->id, 'decided_at' => now()]);
        });

        return back()->with('success', 'Leave cancelled.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Employee self-service. EVERY query here is scoped to the signed-in
 * employee's own record — the employee id is never taken from the request.
 */
class PortalController extends Controller
{
    public function home(Request $request): View
    {
        $emp = $this->employee($request);
        $today = Carbon::today();

        $todayRecord = Attendance::where('employee_id', $emp->id)->whereDate('duty_date', $today)->first();
        $month = $this->monthSummary($emp->id, $today->copy()->startOfMonth());
        $recent = Attendance::where('employee_id', $emp->id)->orderByDesc('duty_date')->limit(7)->get();
        $balances = LeaveService::balances($emp->id, $today->year);
        $pending = LeaveRequest::where('employee_id', $emp->id)->where('status', 'pending')->count();
        $upcoming = LeaveRequest::where('employee_id', $emp->id)->where('status', 'approved')
            ->whereDate('to_date', '>=', $today)->orderBy('from_date')->first();

        return view('portal.home', compact('emp', 'todayRecord', 'month', 'recent', 'balances', 'pending', 'upcoming'));
    }

    public function attendance(Request $request): View
    {
        $emp = $this->employee($request);

        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $start = Carbon::createFromFormat('Y-m-d', ($request->get('month') ?: now()->format('Y-m')) . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $records = Attendance::where('employee_id', $emp->id)->whereBetween('duty_date', [$start, $end])
            ->orderBy('duty_date')->get();
        $byDate = $records->keyBy(fn ($r) => $r->duty_date->toDateString());

        // Calendar grid, Sunday-first.
        $cells = array_fill(0, $start->dayOfWeek, null);
        $weeklyOff = config('leave.weekly_off', [0]);
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $cells[] = [
                'day' => $d->day,
                'date' => $d->toDateString(),
                'record' => $byDate[$d->toDateString()] ?? null,
                'off' => in_array($d->dayOfWeek, $weeklyOff, true),
                'future' => $d->gt(today()),
                'today' => $d->isToday(),
            ];
        }

        $summary = $this->monthSummary($emp->id, $start);
        $prev = $start->copy()->subMonth()->format('Y-m');
        $next = $start->copy()->addMonth()->format('Y-m');
        $canNext = $start->copy()->addMonth()->lte(now()->endOfMonth());

        return view('portal.attendance', compact('emp', 'start', 'cells', 'records', 'summary', 'prev', 'next', 'canNext'));
    }

    public function leaves(Request $request): View
    {
        $emp = $this->employee($request);
        $year = now()->year;

        $leaves = LeaveRequest::where('employee_id', $emp->id)->orderByDesc('from_date')->paginate(10);
        $balances = LeaveService::balances($emp->id, $year);

        return view('portal.leaves', compact('emp', 'leaves', 'balances', 'year'));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $emp = $this->employee($request);

        $data = $request->validate([
            'leave_type' => ['required', Rule::in(array_keys(config('leave.types')))],
            'from_date' => 'required|date|after_or_equal:today',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'nullable|string|max:500',
        ], ['from_date.after_or_equal' => 'You can only request leave from today onwards. Ask HR for past dates.']);

        $result = LeaveService::createRequest(
            $emp->id, $data['leave_type'], $data['from_date'], $data['to_date'], $data['reason'] ?? null, $request->user()->id
        );

        if (is_string($result)) {
            return back()->withInput()->with('error', $result);
        }

        return redirect()->route('portal.leaves')->with('success', "Leave request sent ({$result->days} day(s)). HR will review it.");
    }

    public function cancelLeave(Request $request, int $leave): RedirectResponse
    {
        $emp = $this->employee($request);

        // Scoped lookup: another employee's request id simply 404s.
        $req = LeaveRequest::where('employee_id', $emp->id)->findOrFail($leave);

        if ($req->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be withdrawn. Contact HR to change an approved leave.');
        }

        $req->update(['status' => 'cancelled', 'decided_by' => $request->user()->id, 'decided_at' => now()]);

        return back()->with('success', 'Leave request withdrawn.');
    }

    public function profile(Request $request): View
    {
        $emp = $this->employee($request);

        return view('portal.profile', compact('emp'));
    }

    public function password(Request $request): RedirectResponse
    {
        $this->employee($request);

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|max:100|confirmed|different:current_password',
        ], ['password.different' => 'The new password must be different from the current one.']);

        $user = $request->user();
        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $user->update(['password' => $request->input('password')]);

        return back()->with('success', 'Password changed.');
    }

    // ---------------------------------------------------------------------

    private function employee(Request $request): Employee
    {
        $id = $request->user()->employee_id;
        abort_unless($id, 403, 'This login is not linked to an employee record. Please contact HR.');

        return Employee::with('shift')->findOrFail($id);
    }

    private function monthSummary(int $employeeId, Carbon $monthStart): array
    {
        $rows = Attendance::where('employee_id', $employeeId)
            ->whereBetween('duty_date', [$monthStart->copy()->startOfMonth(), $monthStart->copy()->endOfMonth()])
            ->get();

        return [
            'present' => $rows->whereIn('status', ['present', 'half_day'])->count(),
            'absent' => $rows->where('status', 'absent')->count(),
            'leave' => $rows->where('status', 'leave')->count(),
            'late' => $rows->where('is_late', true)->count(),
            'early' => $rows->where('is_early_exit', true)->count(),
            'hours' => round((float) $rows->sum('total_hours'), 2),
            'overtime' => round((float) $rows->sum('overtime_hours'), 2),
        ];
    }
}

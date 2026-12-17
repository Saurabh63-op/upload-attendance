<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Employee self-service leave. The employee id always comes from the login, never from the request. */
class LeaveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $emp = $this->employee($request);
        $year = now()->year;

        $types = [];
        foreach (config('leave.types') as $key => $t) {
            $types[] = ['key' => $key, 'label' => $t['label']];
        }

        return response()->json([
            'year' => $year,
            'types' => $types,
            'balances' => LeaveService::balances($emp->id, $year),
            'leaves' => LeaveRequest::where('employee_id', $emp->id)
                ->orderByDesc('from_date')->limit(30)->get()->map(fn ($l) => $this->row($l))->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $emp = $this->employee($request);

        $data = $request->validate([
            'leave_type' => ['required', Rule::in(array_keys(config('leave.types')))],
            'from_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'to_date' => 'required|date_format:Y-m-d|after_or_equal:from_date',
            'reason' => 'nullable|string|max:500',
        ], ['from_date.after_or_equal' => 'You can only request leave from today onwards. Ask HR for past dates.']);

        $result = LeaveService::createRequest(
            $emp->id, $data['leave_type'], $data['from_date'], $data['to_date'], $data['reason'] ?? null, $request->user()->id
        );

        if (is_string($result)) {
            return response()->json(['message' => $result], 422);
        }

        return response()->json([
            'message' => "Leave request sent ({$result->days} day(s)). HR will review it.",
            'leave' => $this->row($result),
        ], 201);
    }

    public function cancel(Request $request, int $leave): JsonResponse
    {
        $emp = $this->employee($request);

        // Scoped lookup: another employee's request id simply 404s.
        $req = LeaveRequest::where('employee_id', $emp->id)->findOrFail($leave);

        if ($req->status !== 'pending') {
            return response()->json(['message' => 'Only pending requests can be withdrawn. Contact HR to change an approved leave.'], 409);
        }

        $req->update(['status' => 'cancelled', 'decided_by' => $request->user()->id, 'decided_at' => now()]);

        return response()->json(['message' => 'Leave request withdrawn.', 'leave' => $this->row($req->fresh())]);
    }

    private function row(LeaveRequest $l): array
    {
        return [
            'id' => $l->id,
            'type' => $l->leave_type,
            'type_label' => config("leave.types.{$l->leave_type}.label", ucfirst($l->leave_type)),
            'from_date' => $l->from_date->toDateString(),
            'to_date' => $l->to_date->toDateString(),
            'days' => (int) $l->days,
            'reason' => $l->reason,
            'status' => $l->status,
            'decision_note' => $l->decision_note,
        ];
    }

    private function employee(Request $request): Employee
    {
        $id = $request->user()->employee_id;
        abort_unless($id, 403, 'This login is not linked to an employee record.');

        return Employee::findOrFail($id);
    }
}

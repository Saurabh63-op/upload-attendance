<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Employee;
use App\Services\AttendanceCalculator;
use App\Services\FaceMatcher;
use App\Services\PunchPhoto;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AttendanceController extends Controller
{
    public function today(Request $request): JsonResponse
    {
        $emp = $this->employee($request);
        $rec = Attendance::where('employee_id', $emp->id)->whereDate('duty_date', today())->first();

        return response()->json([
            'date' => today()->toDateString(),
            'record' => $rec ? $this->row($rec) : null,
            'next_action' => !$rec || !$rec->check_in ? 'check_in' : ($rec->check_out ? 'done' : 'check_out'),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $emp = $this->employee($request);
        $request->validate(['month' => 'nullable|date_format:Y-m']);

        $start = Carbon::createFromFormat('Y-m-d', ($request->get('month') ?: now()->format('Y-m')) . '-01')->startOfDay();
        $rows = Attendance::where('employee_id', $emp->id)
            ->whereBetween('duty_date', [$start, $start->copy()->endOfMonth()])
            ->orderByDesc('duty_date')->get();

        return response()->json(['month' => $start->format('Y-m'), 'records' => $rows->map(fn ($r) => $this->row($r))]);
    }

    /** Face-verified check-in / check-out. Which one is decided by today's record. */
    public function punch(Request $request): JsonResponse
    {
        $emp = $this->employee($request)->load('shift');

        $data = $request->validate([
            'embedding' => 'required|array|min:' . config('face.min_dims') . '|max:' . config('face.max_dims'),
            'embedding.*' => 'required|numeric',
            'liveness' => 'required|accepted',
            'photo' => 'required|string|max:900000', // base64 JPEG/PNG, re-encoded server-side
        ]);

        if (!$emp->is_active) {
            return response()->json(['message' => 'Your employee record is inactive.'], 403);
        }
        if (!$emp->shift) {
            return response()->json(['message' => 'No shift is assigned to you. Please contact HR.'], 422);
        }
        if (!$emp->faceTemplates()->exists()) {
            return response()->json(['message' => 'Enroll your face first.', 'code' => 'not_enrolled'], 409);
        }

        $score = FaceMatcher::bestScore($emp->id, $data['embedding']);
        if ($score < config('face.threshold')) {
            Log::warning('Face punch rejected', ['employee_id' => $emp->id, 'score' => round($score, 3)]);

            return response()->json(['message' => 'Face did not match. Please try again in good light.', 'code' => 'no_match'], 422);
        }

        $now = now();
        $date = $now->toDateString();
        $rec = Attendance::where('employee_id', $emp->id)->whereDate('duty_date', $date)->first();

        if ($rec && $rec->check_in && $rec->check_out) {
            return response()->json(['message' => 'You have already checked in and out today.', 'code' => 'done'], 409);
        }
        if ($rec && !$rec->check_in && in_array($rec->status, ['leave', 'holiday', 'weekoff'], true)) {
            return response()->json(['message' => "Today is marked as {$rec->status}. Contact HR if this is wrong."], 409);
        }

        $isCheckIn = !$rec || !$rec->check_in;

        try {
            $photoPath = PunchPhoto::store($emp->id, $date, $isCheckIn ? 'in' : 'out', $data['photo']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $in =$isCheckIn ? $now->format('H:i:s') : $rec->check_in->format('H:i:s');
        $out = $isCheckIn ? null : $now->format('H:i:s');

        $m = AttendanceCalculator::compute($date, $in, $out, $emp->shift->start_time, $emp->shift->end_time);
        $payload = [
            'employee_id' => $emp->id,
            'shift_id' => $emp->shift_id,
            'duty_date' => $date,
            'check_in' => $m['check_in'],
            'check_out' => $m['check_out'],
            'status' => 'present',
            'total_hours' => $m['total_hours'],
            'overtime_hours' => $m['overtime_hours'],
            'is_late' => $m['is_late'],
            'is_early_exit' => $m['is_early_exit'],
            'source' => 'face',
            $isCheckIn ? 'check_in_photo' : 'check_out_photo' => $photoPath,
        ];

        $rec = $rec ? tap($rec)->update($payload) : Attendance::create($payload);

        AttendanceAudit::create([
            'attendance_id' => $rec->id,
            'employee_id' => $emp->id,
            'duty_date' => $date,
            'user_id' => $request->user()->id,
            'action' => $isCheckIn ? 'face_check_in' : 'face_check_out',
            'changes' => ['time' => $now->format('H:i:s')],
        ]);

        return response()->json([
            'message' => $isCheckIn ? 'Checked in.' : 'Checked out.',
            'action' => $isCheckIn ? 'check_in' : 'check_out',
            'record' => $this->row($rec),
        ]);
    }

    private function row(Attendance $r): array
    {
        return [
            'date' => $r->duty_date->toDateString(),
            'status' => $r->status,
            'check_in' => $r->check_in?->format('H:i'),
            'check_out' => $r->check_out?->format('H:i'),
            'total_hours' => (float) $r->total_hours,
            'overtime_hours' => (float) $r->overtime_hours,
            'is_late' => (bool) $r->is_late,
            'is_early_exit' => (bool) $r->is_early_exit,
            'source' => $r->source,
            'has_in_photo' => (bool) $r->check_in_photo,
            'has_out_photo' => (bool) $r->check_out_photo,
        ];
    }

    /** The signed-in employee's OWN selfie only: the employee id never comes from the request. */
    public function photo(Request $request, string $date, string $type)
    {
        abort_unless(in_array($type, ['in', 'out'], true) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date), 404);
        $emp = $this->employee($request);

        $rec = Attendance::where('employee_id', $emp->id)->whereDate('duty_date', $date)->firstOrFail();

        return PunchPhoto::response($type === 'in' ? $rec->check_in_photo : $rec->check_out_photo);
    }

    private function employee(Request $request): Employee
    {
        $id = $request->user()->employee_id;
        abort_unless($id, 403, 'This login is not linked to an employee record.');

        return Employee::findOrFail($id);
    }
}

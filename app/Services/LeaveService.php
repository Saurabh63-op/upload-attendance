<?php

namespace App\Services;

use App\Models\LeaveRequest;
use Carbon\Carbon;

class LeaveService
{
    /** YYYY-MM-DD dates in the range that count as leave days (weekly offs excluded). */
    public static function workingDates(string $from, string $to): array
    {
        $off = config('leave.weekly_off', [0]);

        return array_values(array_filter(
            AttendanceCalculator::eachDayInclusive($from, $to),
            fn ($d) => !in_array(Carbon::parse($d)->dayOfWeek, $off, true)
        ));
    }

    public static function countDays(string $from, string $to): int
    {
        return count(self::workingDates($from, $to));
    }

    /**
     * Days already committed for an employee / type / year.
     * $includePending = true counts pending requests too.
     */
    public static function used(int $employeeId, string $type, int $year, bool $includePending = false, ?int $excludeId = null): int
    {
        return (int) LeaveRequest::where('employee_id', $employeeId)
            ->where('leave_type', $type)
            ->whereYear('from_date', $year)
            ->whereIn('status', $includePending ? ['approved', 'pending'] : ['approved'])
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->sum('days');
    }

    /** Remaining days, or null when the type has no quota. */
    public static function remaining(int $employeeId, string $type, int $year, bool $includePending = false, ?int $excludeId = null): ?int
    {
        $quota = config("leave.types.{$type}.quota");
        if ($quota === null) {
            return null;
        }

        return $quota - self::used($employeeId, $type, $year, $includePending, $excludeId);
    }

    /**
     * Validate and create a pending leave request.
     * Returns the new request, or an error message string.
     */
    public static function createRequest(int $employeeId, string $type, string $from, string $to, ?string $reason, ?int $requestedBy): LeaveRequest|string
    {
        $from = substr($from, 0, 10);
        $to = substr($to, 0, 10);

        if (substr($from, 0, 4) !== substr($to, 0, 4)) {
            return 'A leave cannot span two calendar years. Please split it into two requests.';
        }

        $days = self::countDays($from, $to);
        if ($days === 0) {
            return 'The selected dates only contain weekly offs — nothing to apply for.';
        }

        $overlap = LeaveRequest::where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('from_date', '<=', $to)->where('to_date', '>=', $from)->exists();
        if ($overlap) {
            return 'There is already a pending or approved leave overlapping these dates.';
        }

        $remaining = self::remaining($employeeId, $type, (int) substr($from, 0, 4), true);
        if ($remaining !== null && $days > $remaining) {
            return "Not enough balance: {$days} day(s) requested, only {$remaining} left for this leave type.";
        }

        return LeaveRequest::create([
            'employee_id' => $employeeId, 'leave_type' => $type,
            'from_date' => $from, 'to_date' => $to, 'days' => $days, 'reason' => $reason,
            'status' => 'pending', 'requested_by' => $requestedBy,
        ]);
    }

    /** [type => ['label','quota','used','remaining']] for one employee. */
    public static function balances(int $employeeId, int $year): array
    {
        $out = [];
        foreach (config('leave.types') as $key => $t) {
            $used = self::used($employeeId, $key, $year, true);
            $out[$key] = [
                'label' => $t['label'],
                'quota' => $t['quota'],
                'used' => $used,
                'remaining' => $t['quota'] === null ? null : $t['quota'] - $used,
            ];
        }

        return $out;
    }
}

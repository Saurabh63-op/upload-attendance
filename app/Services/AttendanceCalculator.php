<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Domain logic for attendance — same calculations as the React/PHP original.
 * Handles night shifts (check_out < check_in => next day), late detection,
 * early exit detection, total hours, and overtime.
 */
class AttendanceCalculator
{
    public const STATUSES = ['present', 'absent', 'leave', 'half_day', 'holiday', 'weekoff'];

    /**
     * @return array{
     *   check_in: ?string, check_out: ?string,
     *   total_hours: float, overtime_hours: float,
     *   is_late: bool, is_early_exit: bool
     * }
     */
    public static function compute(
        string $date,            // YYYY-MM-DD
        ?string $checkIn,        // HH:mm:ss or null
        ?string $checkOut,       // HH:mm:ss or null
        string $shiftStart,      // HH:mm:ss
        string $shiftEnd         // HH:mm:ss
    ): array {
        $checkInDT  = $checkIn ? Carbon::parse("{$date} {$checkIn}") : null;
        $checkOutDT = null;

        if ($checkOut) {
            if ($checkIn && $checkOut < $checkIn) {
                $checkOutDT = Carbon::parse("{$date} {$checkOut}")->addDay();
            } else {
                $checkOutDT = Carbon::parse("{$date} {$checkOut}");
            }
        }

        $shiftStartDT = Carbon::parse("{$date} {$shiftStart}");
        $shiftEndDT   = $shiftEnd < $shiftStart
            ? Carbon::parse("{$date} {$shiftEnd}")->addDay()
            : Carbon::parse("{$date} {$shiftEnd}");

        $totalHours = 0.0;
        $overtimeHours = 0.0;
        $isLate = false;
        $isEarlyExit = false;

        if ($checkInDT && $checkOutDT && $checkOutDT->gt($checkInDT)) {
            // Plain timestamp maths: Carbon 3's diff methods are signed, Carbon 2's are not.
            $totalHours = round(($checkOutDT->getTimestamp() - $checkInDT->getTimestamp()) / 3600, 2);
            $isLate     = $checkInDT->gt($shiftStartDT);
            $isEarlyExit = $checkOutDT->lt($shiftEndDT);
            $shiftDur = ($shiftEndDT->getTimestamp() - $shiftStartDT->getTimestamp()) / 3600;
            if ($totalHours > $shiftDur) {
                $overtimeHours = round($totalHours - $shiftDur, 2);
            }
        }

        return [
            'check_in'       => $checkInDT?->toDateTimeString(),
            'check_out'      => $checkOutDT?->toDateTimeString(),
            'total_hours'    => $totalHours,
            'overtime_hours' => $overtimeHours,
            'is_late'        => $isLate,
            'is_early_exit'  => $isEarlyExit,
        ];
    }

    /** Inclusive list of YYYY-MM-DD strings between two dates. */
    public static function eachDayInclusive(string $from, string $to): array
    {
        $out = [];
        $start = Carbon::parse($from)->startOfDay();
        $end   = Carbon::parse($to)->startOfDay();
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $out[] = $d->toDateString();
        }
        return $out;
    }

    public static function normaliseTime(?string $t): ?string
    {
        if (!$t) return null;
        $t = trim($t);
        if ($t === '') return null;
        if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $t, $m)) return null;
        return sprintf('%02d:%s:%s', (int) $m[1], $m[2], $m[3] ?? '00');
    }
}

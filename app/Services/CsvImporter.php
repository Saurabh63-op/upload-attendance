<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\UploadedFile;
use League\Csv\Reader;

/**
 * Parse + validate a bulk attendance CSV upload.
 * Returns rows + statistics that the preview screen renders before confirming.
 */
class CsvImporter
{
    public const VALID_STATUSES = ['present', 'absent', 'leave', 'half_day', 'holiday', 'weekoff'];
    public const REQUIRED_HEADERS = ['employee_code', 'date_from', 'date_to', 'check_in', 'check_out', 'status'];

    public function parse(UploadedFile $file): array
    {
        $csv = Reader::createFromPath($file->getRealPath());
        $csv->setHeaderOffset(0);

        $headers = collect($csv->getHeader())
            ->map(function ($h) {
                $h = (string) $h;
                $h = preg_replace('/^\xEF\xBB\xBF/', '', $h); // Strip UTF-8 BOM if present.
                return strtolower(trim($h));
            })
            ->values()
            ->all();

        if ($headers !== self::REQUIRED_HEADERS) {
            throw new \InvalidArgumentException(
                'Invalid CSV header. Expected exactly: ' . implode(',', self::REQUIRED_HEADERS)
            );
        }

        $records = [];
        foreach ($csv->getRecords() as $r) {
            $records[] = array_change_key_case(array_map('trim', $r), CASE_LOWER);
        }

        $codes = collect($records)->pluck('employee_code')->filter()->unique()->values()->all();

        $employees = Employee::with('shift')
            ->whereIn('employee_code', $codes ?: ['__none__'])
            ->get()
            ->keyBy('employee_code');

        // Pre-load existing attendance to flag duplicates
        $minDate = $maxDate = null;
        foreach ($records as $r) {
            $from = $r['date_from'] ?? '';
            $to   = $r['date_to'] ?? $from;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
                $minDate = !$minDate || $from < $minDate ? $from : $minDate;
                $maxDate = !$maxDate || $to > $maxDate ? $to : $maxDate;
            }
        }
        $existing = collect();
        if ($minDate && $maxDate && $employees->isNotEmpty()) {
            $existing = Attendance::whereIn('employee_id', $employees->pluck('id'))
                ->whereBetween('duty_date', [$minDate, $maxDate])
                ->get(['employee_id', 'duty_date'])
                ->map(fn($x) => $x->employee_id . '|' . $x->duty_date->toDateString())
                ->flip();
        }

        $rows = [];
        foreach ($records as $i => $r) {
            $code     = $r['employee_code'] ?? '';
            $dateFrom = $r['date_from'] ?? '';
            $dateTo   = ($r['date_to'] ?? '') ?: $dateFrom;
            $checkIn  = $r['check_in'] ?? '';
            $checkOut = $r['check_out'] ?? '';
            $statusRaw = strtolower($r['status'] ?? 'present');
            $status   = in_array($statusRaw, self::VALID_STATUSES, true) ? $statusRaw : 'present';

            $error = null;
            $emp   = $employees->get($code);

            if (!$code) {
                $error = 'Employee code missing';
            } elseif (!$emp) {
                $error = 'Employee not found';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $error = 'Invalid date_from (use YYYY-MM-DD)';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $error = 'Invalid date_to (use YYYY-MM-DD)';
            } elseif ($dateTo < $dateFrom) {
                $error = 'date_to is before date_from';
            } elseif (!$emp->shift) {
                $error = 'Employee has no shift assigned';
            } elseif ($checkIn && !preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $checkIn)) {
                $error = 'Invalid check_in time';
            } elseif ($checkOut && !preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $checkOut)) {
                $error = 'Invalid check_out time';
            }

            $days = !$error ? AttendanceCalculator::eachDayInclusive($dateFrom, $dateTo) : [];

            $exists = false;
            if (!$error && $emp) {
                foreach ($days as $d) {
                    if ($existing->has($emp->id . '|' . $d)) {
                        $exists = true;
                        break;
                    }
                }
            }

            $rows[] = [
                'line'          => $i + 2,
                'employee_code' => $code,
                'employee_name' => $emp ? $emp->full_name : 'Unknown',
                'date_from'     => $dateFrom,
                'date_to'       => $dateTo,
                'check_in'      => $checkIn,
                'check_out'     => $checkOut,
                'status'        => $status,
                'day_count'     => count($days),
                'error'         => $error,
                'exists'        => $exists,
            ];
        }

        return [
            'rows' => $rows,
            'employees' => $employees->map(fn($e) => [
                'id' => $e->id,
                'shift_id' => $e->shift_id,
                'shift_start' => optional($e->shift)->start_time,
                'shift_end'   => optional($e->shift)->end_time,
            ])->toArray(),
        ];
    }

    /**
     * Save the validated rows. Returns counts.
     */
    public function save(array $rows, array $employees): array
    {
        $inserted = 0;
        $updated  = 0;
        $skipped  = 0;

        foreach ($rows as $row) {
            if ($row['error']) { $skipped++; continue; }

            $emp = $employees[$row['employee_code']] ?? null;
            if (!$emp) { $skipped++; continue; }

            $days = AttendanceCalculator::eachDayInclusive($row['date_from'], $row['date_to']);
            foreach ($days as $date) {
                $checkIn  = AttendanceCalculator::normaliseTime($row['check_in'] ?: null);
                $checkOut = AttendanceCalculator::normaliseTime($row['check_out'] ?: null);

                $metrics = AttendanceCalculator::compute(
                    $date, $checkIn, $checkOut,
                    $emp['shift_start'], $emp['shift_end']
                );

                $existing = Attendance::where('employee_id', $emp['id'])
                    ->where('duty_date', $date)
                    ->first();

                $payload = [
                    'employee_id'    => $emp['id'],
                    'shift_id'       => $emp['shift_id'],
                    'duty_date'      => $date,
                    'check_in'       => $metrics['check_in'],
                    'check_out'      => $metrics['check_out'],
                    'status'         => $row['status'],
                    'total_hours'    => $metrics['total_hours'],
                    'overtime_hours' => $metrics['overtime_hours'],
                    'is_late'        => $metrics['is_late'],
                    'is_early_exit'  => $metrics['is_early_exit'],
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    Attendance::create($payload);
                    $inserted++;
                }
            }
        }

        return compact('inserted', 'updated', 'skipped');
    }
}

<?php

namespace App\Exports;

use App\Models\Attendance;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AttendanceExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly string $from,
        private readonly string $to,
        private readonly ?string $status,
        private readonly ?string $employeeId
    ) {}

    public function collection(): Collection
    {
        return Attendance::with(['employee.shift'])
            ->whereBetween('duty_date', [$this->from, $this->to])
            ->when($this->status, fn($q) => $q->where('status', $this->status))
            ->when($this->employeeId, fn($q) => $q->where('employee_id', $this->employeeId))
            ->orderByDesc('duty_date')
            ->orderBy('employee_id')
            ->get();
    }

    public function headings(): array
    {
        return ['Date', 'Employee Code', 'Employee Name', 'Shift', 'In', 'Out', 'Hours', 'OT', 'Status', 'Flags'];
    }

    public function map($r): array
    {
        $flags = [];
        if ($r->is_late) {
            $flags[] = 'Late';
        }
        if ($r->is_early_exit) {
            $flags[] = 'Early';
        }

        return [
            optional($r->duty_date)->format('Y-m-d'),
            $r->employee?->employee_code ?? '',
            $r->employee?->full_name ?? '',
            $r->employee?->shift?->name ?? '',
            optional($r->check_in)->format('H:i:s'),
            optional($r->check_out)->format('H:i:s'),
            number_format((float) $r->total_hours, 2, '.', ''),
            number_format((float) $r->overtime_hours, 2, '.', ''),
            (string) $r->status,
            implode(', ', $flags),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|\Illuminate\Http\RedirectResponse
    {
        // Employees never see company-wide numbers — send them to their own portal.
        if (auth()->user()->isEmployee()) {
            return redirect()->route('portal.home');
        }

        // Use today if it has records, otherwise the latest day that has data.
        $today = Carbon::today();
        $latest = Attendance::max('duty_date');
        $refDate = (Attendance::whereDate('duty_date', $today)->exists() || !$latest)
            ? $today
            : Carbon::parse($latest)->startOfDay();

        $totalEmployees = Employee::where('is_active', true)->count();

        $summary = fn (Carbon $date) => $this->summarize($date);
        $cur = $summary($refDate);
        $prev = $summary($refDate->copy()->subDay());

        $stats = [
            ['label' => 'Total Employees', 'value' => $totalEmployees,   'delta' => null,                                   'icon' => 'users',  'good' => true],
            ['label' => 'On Time',         'value' => $cur['on_time'],   'delta' => $cur['on_time'] - $prev['on_time'],     'icon' => 'check',  'good' => true],
            ['label' => 'Absent',          'value' => $cur['absent'],    'delta' => $cur['absent'] - $prev['absent'],       'icon' => 'cloud',  'good' => false],
            ['label' => 'Late Arrival',    'value' => $cur['late'],      'delta' => $cur['late'] - $prev['late'],           'icon' => 'clock',  'good' => false],
            ['label' => 'Early Departures','value' => $cur['early'],     'delta' => $cur['early'] - $prev['early'],         'icon' => 'moon',   'good' => false],
            ['label' => 'Time-off',        'value' => $cur['leave'],     'delta' => $cur['leave'] - $prev['leave'],         'icon' => 'cal',    'good' => false],
        ];

        // Attendance % for the last 15 days up to the reference date.
        $from = $refDate->copy()->subDays(14);
        $byDay = Attendance::whereBetween('duty_date', [$from, $refDate])
            ->get(['duty_date', 'status'])
            ->groupBy(fn ($a) => $a->duty_date->toDateString());

        $trend = [];
        for ($d = $from->copy(); $d->lte($refDate); $d->addDay()) {
            $rows = $byDay[$d->toDateString()] ?? collect();
            $present = $rows->whereIn('status', ['present', 'half_day'])->count();
            $trend[] = [
                'label' => $d->format('d M'),
                'value' => $totalEmployees ? round($present / $totalEmployees * 100) : 0,
            ];
        }

        // Attendance % by department on the reference date.
        $todayRows = Attendance::with('employee')->whereDate('duty_date', $refDate)->get();
        $deptTotals = Employee::where('is_active', true)->get()->groupBy(fn ($e) => $e->department ?: 'Unassigned')->map->count();
        $deptPresent = $todayRows->whereIn('status', ['present', 'half_day'])
            ->groupBy(fn ($a) => $a->employee?->department ?: 'Unassigned')->map->count();
        $depts = $deptTotals->map(fn ($total, $name) => [
            'label' => $name,
            'value' => $total ? round(($deptPresent[$name] ?? 0) / $total * 100) : 0,
        ])->sortByDesc('value')->take(6)->values();

        $records = Attendance::with('employee.shift')->whereDate('duty_date', $refDate)
            ->orderByDesc('check_in')->limit(10)->get();

        return view('dashboard', [
            'stats' => $stats,
            'trend' => $trend,
            'depts' => $depts,
            'records' => $records,
            'refDate' => $refDate,
            'isToday' => $refDate->isSameDay($today),
        ]);
    }

    private function summarize(Carbon $date): array
    {
        $rows = Attendance::whereDate('duty_date', $date)->get();
        $present = $rows->where('status', 'present');

        return [
            'on_time' => $present->where('is_late', false)->count(),
            'late'    => $rows->where('is_late', true)->count(),
            'early'   => $rows->where('is_early_exit', true)->count(),
            'absent'  => $rows->where('status', 'absent')->count(),
            'leave'   => $rows->where('status', 'leave')->count(),
        ];
    }
}

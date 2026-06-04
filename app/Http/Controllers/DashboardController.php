<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();
        $weekStart = $today->copy()->subDays(6);

        $totalEmployees = Employee::where('is_active', true)->count();
        $todayAttendance = Attendance::whereDate('duty_date', $today)->get();

        $stats = [
            'total_employees' => $totalEmployees,
            'present_today'   => $todayAttendance->where('status', 'present')->count(),
            'absent_today'    => $todayAttendance->where('status', 'absent')->count(),
            'on_leave_today'  => $todayAttendance->where('status', 'leave')->count(),
        ];

        $weeklyTrend = Attendance::whereBetween('duty_date', [$weekStart, $today])
            ->get(['duty_date', 'status'])
            ->groupBy(fn($a) => $a->duty_date->toDateString())
            ->map(fn($g) => [
                'present' => $g->where('status', 'present')->count(),
                'absent'  => $g->where('status', 'absent')->count(),
                'leave'   => $g->where('status', 'leave')->count(),
            ]);

        $days = [];
        for ($d = $weekStart->copy(); $d->lte($today); $d->addDay()) {
            $key = $d->toDateString();
            $days[] = [
                'label' => $d->format('D'),
                'date'  => $key,
                'present' => $weeklyTrend[$key]['present'] ?? 0,
                'absent'  => $weeklyTrend[$key]['absent'] ?? 0,
                'leave'   => $weeklyTrend[$key]['leave'] ?? 0,
            ];
        }

        return view('dashboard', compact('stats', 'days'));
    }
}

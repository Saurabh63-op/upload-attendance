<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\CsvImporter;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class BulkImportController extends Controller
{
    public function form(): View
    {
        return view('import.upload');
    }

    public function sample()
    {
        $today = now()->toDateString();
        $rows = [['employee_code', 'date_from', 'date_to', 'check_in', 'check_out', 'status']];

        $employees = Employee::query()
            ->where('is_active', true)
            ->orderBy('employee_code')
            ->limit(25)
            ->pluck('employee_code')
            ->values();

        if ($employees->isEmpty()) {
            $rows[] = ['EMP001', $today, $today, '09:00:00', '18:00:00', 'present'];
            $rows[] = ['EMP002', $today, $today, '', '', 'absent'];
            $rows[] = ['EMP003', $today, $today, '', '', 'leave'];
        } else {
            foreach ($employees as $i => $code) {
                $status = match ($i % 6) {
                    1 => 'absent',
                    2 => 'leave',
                    3 => 'half_day',
                    4 => 'weekoff',
                    5 => 'holiday',
                    default => 'present',
                };

                $checkIn = in_array($status, ['present', 'half_day'], true) ? '09:00:00' : '';
                $checkOut = in_array($status, ['present', 'half_day'], true) ? '18:00:00' : '';
                $rows[] = [$code, $today, $today, $checkIn, $checkOut, $status];
            }
        }

        $csv = "\xEF\xBB\xBF";
        foreach ($rows as $r) $csv .= implode(',', $r) . "\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="attendance_sample.csv"',
        ]);
    }

    public function preview(Request $request, CsvImporter $importer): View|RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        try {
            $parsed = $importer->parse($request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (empty($parsed['rows'])) {
            return back()->with('error', 'CSV is empty or has no data rows.');
        }

        Session::put('import.payload', $parsed);
        Session::put('import.filename', $request->file('file')->getClientOriginalName());

        $rows = $parsed['rows'];
        $stats = [
            'total'      => count($rows),
            'valid'      => collect($rows)->whereNull('error')->where('exists', false)->count(),
            'errors'     => collect($rows)->whereNotNull('error')->count(),
            'duplicates' => collect($rows)->whereNull('error')->where('exists', true)->count(),
        ];

        return view('import.preview', [
            'rows' => $rows,
            'stats' => $stats,
            'filename' => Session::get('import.filename'),
        ]);
    }

    public function failedRows(): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        $payload = Session::get('import.payload');
        if (!$payload || empty($payload['rows'])) {
            return redirect()->route('import.form')->with('error', 'No import preview available.');
        }

        $failedRows = collect($payload['rows'])->whereNotNull('error')->values();
        if ($failedRows->isEmpty()) {
            return redirect()->route('import.form')->with('error', 'No failed rows found to export.');
        }

        $csv = "\xEF\xBB\xBF";
        $csv .= "line,employee_code,date_from,date_to,check_in,check_out,status,error\n";
        foreach ($failedRows as $row) {
            $fields = [
                $row['line'] ?? '',
                $row['employee_code'] ?? '',
                $row['date_from'] ?? '',
                $row['date_to'] ?? '',
                $row['check_in'] ?? '',
                $row['check_out'] ?? '',
                $row['status'] ?? '',
                $row['error'] ?? '',
            ];
            $escaped = array_map(
                fn($value) => '"' . str_replace('"', '""', (string) $value) . '"',
                $fields
            );
            $csv .= implode(',', $escaped) . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="attendance_failed_rows.csv"',
        ]);
    }

    public function confirm(CsvImporter $importer): RedirectResponse
    {
        $payload = Session::get('import.payload');
        if (!$payload) return redirect()->route('import.form')->with('error', 'No import in progress.');

        $result = $importer->save($payload['rows'], $payload['employees']);
        Session::forget(['import.payload', 'import.filename']);
        return redirect()->route('import.done')->with('result', $result);
    }

    public function done(): View
    {
        return view('import.done', [
            'result' => session('result', ['inserted' => 0, 'updated' => 0, 'skipped' => 0]),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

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
        $rows = [
            ['employee_code', 'date_from', 'date_to', 'check_in', 'check_out', 'status'],
            ['AS0001', $today, $today, '09:00:00', '18:00:00', 'present'],
            ['AS0002', $today, $today, '09:15:00', '18:30:00', 'present'],
            ['AS0003', $today, $today, '', '', 'leave'],
        ];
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

        $parsed = $importer->parse($request->file('file'));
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

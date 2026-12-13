<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $shifts = Shift::withCount('employees')->orderBy('start_time')->get();
        return view('shifts.index', compact('shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        Shift::create($data);
        return redirect()->route('shifts.index')->with('success', 'Shift added.');
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $data = $this->validateData($request);
        $shift->update($data);
        return redirect()->route('shifts.index')->with('success', 'Shift updated.');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        $shift->delete();
        return redirect()->route('shifts.index')->with('success', 'Shift deleted.');
    }

    private function validateData(Request $r): array
    {
        return $r->validate([
            'name'       => 'required|string|max:100',
            'start_time' => 'required|date_format:H:i:s',
            'end_time'   => 'required|date_format:H:i:s',
        ]);
    }
}

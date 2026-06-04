<x-layout title="Import Preview" subtitle="{{ $filename }} · review before confirming">
    <x-slot name="actions">
        <a class="btn btn-ghost" href="{{ route('import.form') }}">← Cancel</a>
        @if ($stats['errors'] > 0)
            <a class="btn btn-outline" href="{{ route('import.failed_rows') }}">⬇ Download failed rows</a>
        @endif
        <form method="POST" action="{{ route('import.confirm') }}" onsubmit="return confirm('Save {{ $stats['valid'] + $stats['duplicates'] }} records?')">
            @csrf
            <button class="btn btn-primary" type="submit" @disabled($stats['valid'] + $stats['duplicates'] === 0)>
                ✓ Confirm &amp; save
            </button>
        </form>
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Total rows',  $stats['total'],      'bg-slate-200 text-slate-900 border-slate-400'],
            ['Valid',       $stats['valid'],      'bg-green-200 text-green-950 border-green-400'],
            ['Duplicates',  $stats['duplicates'], 'bg-amber-200 text-amber-950 border-amber-400'],
            ['Errors',      $stats['errors'],     'bg-red-200 text-red-950 border-red-400'],
        ] as $s)
            <div class="card-glass p-5">
                <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $s[0] }}</div>
                <div class="mt-2 flex items-end justify-between">
                    <div class="font-display text-3xl font-bold tabular-nums">{{ $s[1] }}</div>
                    <span class="badge {{ $s[2] }}">{{ $s[0] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    @if ($stats['errors'] > 0)
        <div class="mt-4 rounded-xl border border-red-300 bg-red-100 px-4 py-3 text-sm text-red-900">
            {{ $stats['errors'] }} row(s) have errors. Download failed rows CSV, fix it, and re-upload.
        </div>
    @endif

    <div class="card-glass mt-6 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-white/70 text-xs uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-3 py-3 text-left">#</th>
                    <th class="px-3 py-3 text-left">Code</th>
                    <th class="px-3 py-3 text-left">Employee</th>
                    <th class="px-3 py-3 text-left">From → To</th>
                    <th class="px-3 py-3 text-left">In</th>
                    <th class="px-3 py-3 text-left">Out</th>
                    <th class="px-3 py-3 text-left">Status</th>
                    <th class="px-3 py-3 text-right">Days</th>
                    <th class="px-3 py-3 text-left">Result</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/80">
                @foreach ($rows as $r)
                    <tr class="{{ $r['error'] ? 'bg-red-50/40' : ($r['exists'] ? 'bg-amber-50/40' : '') }}">
                        <td class="px-3 py-2 font-mono text-[10px] text-slate-400">L{{ $r['line'] }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $r['employee_code'] }}</td>
                        <td class="px-3 py-2">{{ $r['employee_name'] }}</td>
                        <td class="px-3 py-2 font-mono text-xs tabular-nums">{{ $r['date_from'] }} → {{ $r['date_to'] }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $r['check_in'] ?: '—' }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $r['check_out'] ?: '—' }}</td>
                        <td class="px-3 py-2"><span class="badge bg-slate-200 text-slate-900 border-slate-400">{{ str_replace('_', ' ', $r['status']) }}</span></td>
                        <td class="px-3 py-2 text-right font-mono tabular-nums">{{ $r['day_count'] }}</td>
                        <td class="px-3 py-2 text-xs">
                            @if ($r['error'])
                                <span class="badge bg-red-200 text-red-950 border-red-400">✗ {{ $r['error'] }}</span>
                            @elseif ($r['exists'])
                                <span class="badge bg-amber-200 text-amber-950 border-amber-400">↻ Will overwrite</span>
                            @else
                                <span class="badge bg-green-200 text-green-950 border-green-400">✓ Ready</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layout>

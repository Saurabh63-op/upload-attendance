<x-layout title="Import Preview" subtitle="{{ $filename }} · review before confirming">
    <x-slot name="actions">
        <a class="btn btn-outline" href="{{ route('import.form') }}">Cancel</a>
        <form method="POST" action="{{ route('import.confirm') }}" onsubmit="return confirm('Save {{ $stats['valid'] + $stats['duplicates'] }} records?')">
            @csrf
            <button class="btn btn-primary" type="submit" @disabled($stats['valid'] + $stats['duplicates'] === 0) style="{{ $stats['valid'] + $stats['duplicates'] === 0 ? 'opacity:.5;cursor:not-allowed' : '' }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                Confirm &amp; Save
            </button>
        </form>
    </x-slot>

    @php
        $cards = [
            ['Total Rows', $stats['total'],      '#3b6cf6', 'In the file',            '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/>'],
            ['Valid',      $stats['valid'],      '#16a34a', 'Ready to insert',        '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
            ['Duplicates', $stats['duplicates'], '#f59e0b', 'Will overwrite existing','<path d="M3 12a9 9 0 0 1 15.5-6.3L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.3L3 16M3 21v-5h5"/>'],
            ['Errors',     $stats['errors'],     '#dc2626', 'Will be skipped',        '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/>'],
        ];
    @endphp
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as $c)
            <div class="card p-4">
                <div class="flex items-start justify-between">
                    <div class="text-[28px] font-bold leading-none tabular-nums">{{ $c[1] }}</div>
                    <span class="grid h-8 w-8 place-items-center rounded-full" style="background:var(--brand-soft);color:var(--brand)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $c[4] !!}</svg>
                    </span>
                </div>
                <div class="mt-3 text-[13px] font-semibold">{{ $c[0] }}</div>
                <div class="mt-1 flex items-center gap-1.5 text-[10px]" style="color:var(--muted)">
                    <span style="width:7px;height:7px;border-radius:50%;background:{{ $c[2] }}"></span>{{ $c[3] }}
                </div>
            </div>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center gap-3 p-5">
            <h2 class="text-[15px] font-semibold">Parsed Rows</h2>
            <span class="text-[11px]" style="color:var(--muted)">{{ count($rows) }} rows</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead style="color:var(--muted)">
                    <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                        <th class="px-5 py-3 text-left font-medium">#</th>
                        <th class="px-3 py-3 text-left font-medium">Code</th>
                        <th class="px-3 py-3 text-left font-medium">Employee</th>
                        <th class="px-3 py-3 text-left font-medium">From → To</th>
                        <th class="px-3 py-3 text-left font-medium">In</th>
                        <th class="px-3 py-3 text-left font-medium">Out</th>
                        <th class="px-3 py-3 text-left font-medium">Status</th>
                        <th class="px-3 py-3 text-right font-medium">Days</th>
                        <th class="px-5 py-3 text-left font-medium">Result</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr style="border-bottom:1px solid var(--border);{{ $r['error'] ? 'background:rgba(239,68,68,.06)' : ($r['exists'] ? 'background:rgba(245,158,11,.06)' : '') }}">
                            <td class="px-5 py-3 font-mono text-[10px]" style="color:var(--muted)">L{{ $r['line'] }}</td>
                            <td class="px-3 py-3 font-mono text-[11px]">{{ $r['employee_code'] }}</td>
                            <td class="px-3 py-3 font-medium">{{ $r['employee_name'] }}</td>
                            <td class="px-3 py-3 tabular-nums" style="color:var(--muted)">{{ $r['date_from'] }} → {{ $r['date_to'] }}</td>
                            <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r['check_in'] ?: null) }}</td>
                            <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r['check_out'] ?: null) }}</td>
                            <td class="px-3 py-3"><span class="badge" style="border-color:transparent;background:var(--surface-2);color:var(--muted)">{{ ucfirst(str_replace('_', ' ', $r['status'])) }}</span></td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $r['day_count'] }}</td>
                            <td class="px-5 py-3">
                                @if ($r['error'])
                                    <span class="badge" style="border-color:transparent;background:rgba(239,68,68,.14);color:#dc2626">✗ {{ $r['error'] }}</span>
                                @elseif ($r['exists'])
                                    <span class="badge" style="border-color:transparent;background:rgba(245,158,11,.16);color:#d97706">↻ Will overwrite</span>
                                @else
                                    <span class="badge" style="border-color:transparent;background:rgba(34,197,94,.14);color:#16a34a">✓ Ready</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layout>

<x-layout title="Import Complete" subtitle="Your attendance records have been processed.">
    <div class="card mx-auto max-w-2xl p-8 text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full" style="background:rgba(34,197,94,.14);color:#16a34a">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
        </span>
        <h2 class="mt-4 text-[20px] font-bold tracking-tight">Import finished</h2>
        <p class="mt-1 text-[13px]" style="color:var(--muted)">Your attendance records are now in the database.</p>

        <div class="mt-7 grid gap-3 sm:grid-cols-3">
            @foreach ([['Inserted', $result['inserted'], '#16a34a'], ['Updated', $result['updated'], '#f59e0b'], ['Skipped', $result['skipped'], '#dc2626']] as $s)
                <div class="rounded-xl p-4" style="border:1px solid var(--border);background:var(--surface-2)">
                    <div class="text-[28px] font-bold leading-none tabular-nums">{{ $s[1] }}</div>
                    <div class="mt-3 flex items-center justify-center gap-1.5 text-[12px] font-semibold">
                        <span style="width:7px;height:7px;border-radius:50%;background:{{ $s[2] }}"></span>{{ $s[0] }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-7 flex justify-center gap-2">
            <a class="btn btn-outline" href="{{ route('import.form') }}">Import Another</a>
            <a class="btn btn-primary" href="{{ route('attendance.index') }}">View Attendance</a>
        </div>
    </div>
</x-layout>

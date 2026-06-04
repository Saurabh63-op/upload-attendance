<x-layout title="Import Complete">
    <div class="card-glass mx-auto max-w-xl p-8 text-center">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-green-100 text-2xl text-green-700">✓</div>
        <h2 class="mt-4 font-display text-xl font-bold">Import finished</h2>
        <p class="mt-1 text-sm text-slate-500">Your attendance records are now in the database.</p>

        <div class="mt-6 grid grid-cols-3 gap-3 text-center">
            <div class="rounded-lg border border-white/80 bg-white/60 p-3">
                <div class="text-xs uppercase tracking-wider text-slate-500">Inserted</div>
                <div class="mt-1 font-display text-2xl font-bold text-green-700 tabular-nums">{{ $result['inserted'] }}</div>
            </div>
            <div class="rounded-lg border border-white/80 bg-white/60 p-3">
                <div class="text-xs uppercase tracking-wider text-slate-500">Updated</div>
                <div class="mt-1 font-display text-2xl font-bold text-amber-700 tabular-nums">{{ $result['updated'] }}</div>
            </div>
            <div class="rounded-lg border border-white/80 bg-white/60 p-3">
                <div class="text-xs uppercase tracking-wider text-slate-500">Skipped</div>
                <div class="mt-1 font-display text-2xl font-bold text-red-700 tabular-nums">{{ $result['skipped'] }}</div>
            </div>
        </div>

        <div class="mt-6 flex justify-center gap-2">
            <a class="btn btn-outline" href="{{ route('import.form') }}">Import another</a>
            <a class="btn btn-primary" href="{{ route('attendance.index') }}">View attendance</a>
        </div>
    </div>
</x-layout>

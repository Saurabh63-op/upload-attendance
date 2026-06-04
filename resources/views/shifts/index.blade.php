<x-layout title="Shifts" subtitle="Define work timings used to compute lateness and overtime.">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card-glass p-5 lg:col-span-2">
            <h2 class="mb-3 font-display text-base font-semibold">All shifts</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @forelse ($shifts as $s)
                    <div class="rounded-xl border border-white/80 bg-white/60 p-4 backdrop-blur">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="font-display font-semibold">{{ $s->name }}</div>
                                <div class="mt-1 font-mono text-sm tabular-nums text-slate-500">
                                    {{ substr($s->start_time, 0, 5) }} → {{ substr($s->end_time, 0, 5) }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('shifts.destroy', $s) }}" onsubmit="return confirm('Delete this shift?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full py-8 text-center text-slate-500">No shifts yet — add one to get started.</p>
                @endforelse
            </div>
        </div>

        <form class="card-glass p-5" method="POST" action="{{ route('shifts.store') }}">
            @csrf
            <h2 class="mb-3 font-display text-base font-semibold">Add a shift</h2>
            <div class="space-y-3">
                <div>
                    <label class="label">Shift name *</label>
                    <input class="input" name="name" placeholder="Day (9-6)" required>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Start time</label>
                        <input class="input" type="time" step="1" name="start_time" value="09:00:00" required>
                    </div>
                    <div>
                        <label class="label">End time</label>
                        <input class="input" type="time" step="1" name="end_time" value="18:00:00" required>
                    </div>
                </div>
                <p class="text-xs text-slate-500">Tip: end &lt; start ⇒ night shift (ends next day).</p>
                <button class="btn btn-primary w-full justify-center" type="submit">Add shift</button>
            </div>
        </form>
    </div>
</x-layout>

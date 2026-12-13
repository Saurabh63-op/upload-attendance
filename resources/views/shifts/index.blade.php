<x-layout title="Shifts" subtitle="Define work timings used to compute lateness and overtime.">
    @php $canManage = auth()->user()->canManage(); @endphp
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5 {{ $canManage ? 'lg:col-span-2' : 'lg:col-span-3' }}">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-[15px] font-semibold">All Shifts</h2>
                <span class="text-[11px]" style="color:var(--muted)">{{ $shifts->count() }} total</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @forelse ($shifts as $s)
                    @php
                        [$sh, $sm] = array_map('intval', explode(':', $s->start_time));
                        [$eh, $em] = array_map('intval', explode(':', $s->end_time));
                        $start = $sh * 60 + $sm;
                        $end = $eh * 60 + $em;
                        $night = $end <= $start;
                        $mins = $night ? (1440 - $start + $end) : ($end - $start);
                        $left = $start / 1440 * 100;
                        $width = min($mins / 1440 * 100, 100 - $left);
                    @endphp
                    <div class="rounded-xl p-4" style="border:1px solid var(--border);background:var(--surface-2)">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 place-items-center rounded-full" style="background:var(--brand-soft);color:var(--brand)">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        @if ($night)<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>@else<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@endif
                                    </svg>
                                </span>
                                <div>
                                    <div class="text-[14px] font-semibold">{{ $s->name }}</div>
                                    <div class="text-[11px]" style="color:var(--muted)">{{ $night ? 'Night shift' : 'Day shift' }} · {{ floor($mins / 60) }}h {{ $mins % 60 ? ($mins % 60) . 'm' : '' }}</div>
                                </div>
                            </div>
                            @if ($canManage)
                                <form method="POST" action="{{ route('shifts.destroy', $s) }}" onsubmit="return confirm('Delete this shift?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger" style="padding:5px 9px;font-size:12px" type="submit">Delete</button>
                                </form>
                            @endif
                        </div>

                        <div class="mt-4 flex items-baseline gap-2 tabular-nums">
                            <span class="text-[22px] font-bold">{{ \App\Support\Fmt::time($s->start_time) }}</span>
                            <span style="color:var(--muted)">→</span>
                            <span class="text-[22px] font-bold">{{ \App\Support\Fmt::time($s->end_time) }}</span>
                        </div>

                        <div class="relative mt-3 h-1.5 rounded-full" style="background:var(--bar)">
                            <div class="absolute h-1.5 rounded-full" style="left:{{ $left }}%;width:{{ $width }}%;background:var(--brand)"></div>
                            @if ($night)<div class="absolute h-1.5 rounded-full" style="left:0;width:{{ $end / 1440 * 100 }}%;background:var(--brand)"></div>@endif
                        </div>
                        <div class="mt-1 flex justify-between text-[9px]" style="color:var(--muted)"><span>12 AM</span><span>12 PM</span><span>12 AM</span></div>

                        <div class="mt-3 text-[11px]" style="color:var(--muted)">{{ $s->employees_count }} {{ \Illuminate\Support\Str::plural('employee', $s->employees_count) }} assigned</div>
                    </div>
                @empty
                    <p class="col-span-full py-10 text-center text-[13px]" style="color:var(--muted)">No shifts yet — add one to get started.</p>
                @endforelse
            </div>
        </div>

        @if ($canManage)
        <form class="card h-fit p-5" method="POST" action="{{ route('shifts.store') }}">
            @csrf
            <h2 class="mb-4 text-[15px] font-semibold">Add a Shift</h2>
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
                <p class="text-[11px]" style="color:var(--muted)">Tip: end &lt; start ⇒ night shift (ends next day).</p>
                <button class="btn btn-primary w-full" type="submit">Add Shift</button>
            </div>
        </form>
        @endif
    </div>
</x-layout>

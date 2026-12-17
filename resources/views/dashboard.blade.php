<x-layout title="Attendance Insights" subtitle="{{ $isToday ? 'Today at a glance.' : 'Showing latest available data: ' . $refDate->format('d M Y') }}">
    @php
        $icons = [
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
            'cloud' => '<path d="M18 10h-1.3A7 7 0 1 0 4 15.3M8 17l4 4 4-4M12 12v9"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'moon'  => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
            'cal'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        ];
    @endphp

    {{-- Clock card + stat cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card flex flex-col justify-between gap-6 p-5 sm:col-span-2 xl:col-span-1 xl:row-span-2">
            <div>
                <div class="flex items-center gap-3">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.6" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    <div>
                        <div id="clock" class="text-xl font-semibold tabular-nums" style="color:var(--muted)">--:--:--</div>
                        <div class="text-[11px]" style="color:var(--muted)">Realtime Insight</div>
                    </div>
                </div>
            </div>
            <div>
                <div class="text-[15px] font-semibold leading-snug">Today:<br>{{ now()->format('jS F Y') }}</div>
                @if (auth()->user()->canManage())
                    <a href="{{ route('import.form') }}" class="btn btn-primary mt-4 w-full" style="font-size:12px">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                        Import Attendance
                    </a>
                @else
                    <a href="{{ route('attendance.index') }}" class="btn btn-primary mt-4 w-full" style="font-size:12px">View Attendance</a>
                @endif
            </div>
        </div>

        <div class="contents">
            @foreach ($stats as $s)
                @php
                    $d = $s['delta'];
                    $up = $d !== null && $d > 0;
                    $good = $d === null ? true : ($d == 0 ? true : ($s['good'] ? $up : !$up));
                    $color = $good ? '#16a34a' : '#dc2626';
                @endphp
                <div class="card p-4">
                    <div class="flex items-start justify-between">
                        <div class="text-[28px] font-bold leading-none tabular-nums">{{ $s['value'] }}</div>
                        <span class="grid h-8 w-8 place-items-center rounded-full" style="background:var(--brand-soft);color:var(--brand)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$s['icon']] !!}</svg>
                        </span>
                    </div>
                    <div class="mt-3 text-[13px] font-semibold">{{ $s['label'] }}</div>
                    <div class="mt-1 flex items-center gap-1.5 text-[10px]" style="color:var(--muted)">
                        <span style="width:7px;height:7px;border-radius:50%;background:{{ $color }}"></span>
                        @if ($d === null)
                            Active employees
                        @elseif ($d == 0)
                            No change vs previous day
                        @else
                            {{ $d > 0 ? '+' : '' }}{{ $d }} {{ $d > 0 ? 'more' : 'fewer' }} than previous day
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Charts --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-[13px] font-semibold">Attendance Comparison Chart</h2>
                <span class="text-[11px]" style="color:var(--brand)">● Last 15 days</span>
            </div>
            <div id="lineChart" style="height:210px"></div>
        </div>
        <div class="card p-5">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-[13px] font-semibold">Attendance by Department</h2>
            </div>
            <div id="barChart" style="height:210px"></div>
        </div>
    </div>

    {{-- Overview table --}}
    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 p-5">
            <h2 class="text-[15px] font-semibold">Attendance Overview</h2>
            <label class="search" style="margin-left:24px;background:var(--surface);width:280px">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="tableSearch" placeholder="Quick Search...">
            </label>
            <span class="button-pill" style="margin-left:auto;font-weight:500;color:var(--muted)">{{ $refDate->format('d M Y') }}</span>
            <a href="{{ route('attendance.index') }}" class="btn btn-primary">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-[12px]" id="overviewTable">
                <thead style="color:var(--muted)">
                    <tr style="border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
                        <th class="px-5 py-3 text-left font-medium">ID</th>
                        <th class="px-3 py-3 text-left font-medium">Employee</th>
                        <th class="px-3 py-3 text-left font-medium">Department</th>
                        <th class="px-3 py-3 text-left font-medium">Shift</th>
                        <th class="px-3 py-3 text-left font-medium">Status</th>
                        <th class="px-3 py-3 text-left font-medium">Check-in</th>
                        <th class="px-3 py-3 text-left font-medium">Check-out</th>
                        <th class="px-5 py-3 text-right font-medium">Work hours</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $tone = [
                            'present' => 'background:rgba(34,197,94,.14);color:#16a34a',
                            'absent' => 'background:rgba(239,68,68,.14);color:#dc2626',
                            'leave' => 'background:rgba(59,108,246,.14);color:#3b6cf6',
                            'half_day' => 'background:rgba(245,158,11,.16);color:#d97706',
                            'holiday' => 'background:var(--surface-2);color:var(--muted)',
                            'weekoff' => 'background:var(--surface-2);color:var(--muted)',
                        ];
                    @endphp
                    @forelse ($records as $r)
                        <tr style="border-bottom:1px solid var(--border)">
                            <td class="px-5 py-3 font-mono text-[11px]" style="color:var(--muted)">{{ $r->employee?->employee_code }}</td>
                            <td class="px-3 py-3 font-medium">{{ $r->employee?->full_name ?? '—' }}</td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $r->employee?->department ?? '—' }}</td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $r->employee?->shift?->name ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <span class="badge" style="border-color:transparent;{{ $tone[$r->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>
                                @if ($r->is_late)<span class="badge" style="border-color:transparent;background:rgba(245,158,11,.16);color:#d97706">Late</span>@endif
                            </td>
                            <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_in) }}</td>
                            <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_out) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ number_format((float) $r->total_hours, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center" style="color:var(--muted)">No attendance records yet. Import a CSV to get started.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const trend = @json($trend);
        const depts = @json($depts);
        const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();

        // Live clock
        (function tick() {
            document.getElementById('clock').textContent = new Date().toLocaleTimeString('en-US');
            setTimeout(tick, 1000);
        })();

        // Quick search (table + top bar)
        function bindFilter(id) {
            document.getElementById(id).addEventListener('input', e => {
                const q = e.target.value.toLowerCase();
                document.querySelectorAll('#overviewTable tbody tr').forEach(tr => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }
        bindFilter('tableSearch'); bindFilter('globalSearch');

        function axes(w, h, pad) {
            let s = '';
            [0, 20, 40, 60, 80, 100].forEach(v => {
                const y = pad.t + (1 - v / 100) * (h - pad.t - pad.b);
                s += `<line x1="${pad.l}" x2="${w - pad.r}" y1="${y}" y2="${y}" stroke="${css('--grid')}"/>` +
                     `<text x="${pad.l - 8}" y="${y + 3}" text-anchor="end" font-size="9" fill="${css('--muted')}">${v}%</text>`;
            });
            return s;
        }

        function drawLine() {
            const el = document.getElementById('lineChart');
            const w = el.clientWidth, h = el.clientHeight, pad = { l: 36, r: 12, t: 10, b: 24 };
            const n = trend.length, brand = css('--brand');
            const pts = trend.map((p, i) => [pad.l + (n === 1 ? 0 : i / (n - 1)) * (w - pad.l - pad.r), pad.t + (1 - p.value / 100) * (h - pad.t - pad.b), p]);
            let d = `M${pts[0][0]},${pts[0][1]}`;
            for (let i = 1; i < pts.length; i++) {
                const [x0, y0] = pts[i - 1], [x1, y1] = pts[i], cx = (x0 + x1) / 2;
                d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`;
            }
            const base = h - pad.b;
            let svg = `<svg width="${w}" height="${h}"><defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${brand}" stop-opacity=".25"/><stop offset="1" stop-color="${brand}" stop-opacity="0"/></linearGradient></defs>`;
            svg += axes(w, h, pad);
            svg += `<path d="${d} L${pts[n - 1][0]},${base} L${pts[0][0]},${base} Z" fill="url(#g)"/>`;
            svg += `<path d="${d}" fill="none" stroke="${brand}" stroke-width="2"/>`;
            pts.forEach(([x, y, p], i) => {
                svg += `<circle cx="${x}" cy="${y}" r="3" fill="${css('--surface')}" stroke="${brand}" stroke-width="1.5"><title>${p.label}: ${p.value}%</title></circle>`;
                if (i % 2 === 0 || n < 9) svg += `<text x="${x}" y="${h - 6}" text-anchor="middle" font-size="9" fill="${css('--muted')}">${p.label}</text>`;
            });
            el.innerHTML = svg + '</svg>';
        }

        function drawBars() {
            const el = document.getElementById('barChart');
            if (!depts.length) { el.innerHTML = '<div style="padding-top:80px;text-align:center;font-size:12px;color:var(--muted)">No department data</div>'; return; }
            const w = el.clientWidth, h = el.clientHeight, pad = { l: 36, r: 6, t: 10, b: 30 };
            const n = depts.length, slot = (w - pad.l - pad.r) / n, bw = Math.min(26, slot * .55);
            const max = Math.max(...depts.map(d => d.value));
            let svg = `<svg width="${w}" height="${h}">` + axes(w, h, pad);
            depts.forEach((p, i) => {
                const bh = p.value / 100 * (h - pad.t - pad.b), x = pad.l + slot * i + (slot - bw) / 2, y = h - pad.b - bh;
                svg += `<rect x="${x}" y="${y}" width="${bw}" height="${bh}" rx="3" fill="${p.value === max ? css('--brand') : css('--bar')}"><title>${p.label}: ${p.value}%</title></rect>`;
                const lbl = p.label.length > 9 ? p.label.slice(0, 8) + '…' : p.label;
                svg += `<text x="${x + bw / 2}" y="${h - 14}" text-anchor="middle" font-size="9" fill="${css('--muted')}">${lbl}</text>`;
            });
            el.innerHTML = svg + '</svg>';
        }

        function draw() { drawLine(); drawBars(); }
        draw();
        addEventListener('resize', draw);
        document.addEventListener('themechange', draw);
    </script>
</x-layout>

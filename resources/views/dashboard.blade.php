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
        <div class="card flex flex-col justify-between gap-6 p-6 sm:col-span-2 xl:col-span-1 xl:row-span-2">
            <div>
                <div class="flex items-center gap-2 text-[12px]" style="color:var(--muted)">
                    <span style="width:8px;height:8px;border-radius:50%;background:var(--pos)"></span>
                    Local time
                </div>
                <div id="clock" class="mono mt-2 text-[32px] font-medium leading-none tabular-nums">--:--:--</div>
            </div>
            <div>
                <div class="text-[14px] leading-5" style="color:var(--text-2)">{{ now()->format('l') }}<br>{{ now()->format('j F Y') }}</div>
                @if (auth()->user()->canManage())
                    <a href="{{ route('import.form') }}" class="btn btn-primary mt-4 w-full">

                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                        Import attendance
                    </a>
                @else
                    <a href="{{ route('attendance.index') }}" class="btn btn-primary mt-4 w-full">View attendance</a>
                @endif
            </div>
        </div>

        <div class="contents">
            @foreach ($stats as $s)
                @php
                    $d = $s['delta'];
                    $up = $d !== null && $d > 0;
                    $good = $d === null ? true : ($d == 0 ? true : ($s['good'] ? $up : !$up));
                    $color = $good ? 'var(--pos)' : 'var(--neg)';
                @endphp
                <div class="card p-5">
                    <div class="text-[13px] leading-5" style="color:var(--text-2)">{{ $s['label'] }}</div>
                    <div class="mt-2 text-[32px] font-medium leading-none tabular-nums">{{ $s['value'] }}</div>
                    <div class="mt-3 flex items-center gap-2 text-[12px] leading-4" style="color:var(--muted)">
                        <span style="width:6px;height:6px;border-radius:50%;background:{{ $color }}"></span>
                        @if ($d === null)
                            Active employees
                        @elseif ($d == 0)
                            No change vs previous day
                        @else
                            {{ $d > 0 ? '+' : '' }}{{ $d }} vs previous day
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Charts --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-[14px] font-medium">Attendance rate</h2>
                <span class="mono text-[12px]" style="color:var(--muted)">Last 15 days</span>
            </div>
            <div id="lineChart" style="height:280px"></div>
        </div>
        <div class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-[14px] font-medium">By department</h2>
            </div>
            <div id="barChart" style="height:280px"></div>
        </div>
    </div>

    {{-- Overview table --}}
    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 p-5">
            <h2 class="text-[14px] font-medium">Attendance overview</h2>
            <label class="search" style="margin-left:24px;background:var(--surface);width:280px">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="tableSearch" placeholder="Search">
            </label>
            <span class="button-pill mono" style="margin-left:auto;font-weight:400;color:var(--muted)">{{ $refDate->format('d M Y') }}</span>
            <a href="{{ route('attendance.index') }}" class="btn btn-primary">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" id="overviewTable">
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
                            'present' => 'background:color-mix(in srgb,var(--pos) 14%,transparent);color:var(--pos)',
                            'absent' => 'background:color-mix(in srgb,var(--neg) 14%,transparent);color:var(--neg)',
                            'leave' => 'background:var(--brand-soft);color:var(--brand)',
                            'half_day' => 'background:var(--surface-2);color:var(--text-2)',
                            'holiday' => 'background:var(--surface-2);color:var(--muted)',
                            'weekoff' => 'background:var(--surface-2);color:var(--muted)',
                        ];
                    @endphp
                    @forelse ($records as $r)
                        <tr style="border-bottom:1px solid var(--border)">
                            <td class="px-5 py-3 font-mono text-[11px]" style="color:var(--muted)">{{ $r->employee?->employee_code }}</td>
                            <td class="px-3 py-3 font-medium">{{ $r->employee?->full_name ?? 'â€”' }}</td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $r->employee?->department ?? 'â€”' }}</td>
                            <td class="px-3 py-3" style="color:var(--muted)">{{ $r->employee?->shift?->name ?? 'â€”' }}</td>
                            <td class="px-3 py-3">
                                <span class="badge" style="border-color:transparent;{{ $tone[$r->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span>
                                @if ($r->is_late)<span class="badge" style="border-color:transparent;background:color-mix(in srgb,var(--neg) 14%,transparent);color:var(--neg)">Late</span>@endif
                            </td>
                            <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_in) }}</td>
                            <td class="px-3 py-3 tabular-nums">{{ \App\Support\Fmt::time($r->check_out) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ number_format((float) $r->total_hours, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center" style="color:var(--muted)">No attendance records yet. Import a CSV to add the first ones.</td></tr>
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
                     `<text x="${pad.l - 8}" y="${y + 4}" text-anchor="end" font-size="11" font-family="Geist Mono, monospace" fill="${css('--muted')}">${v}%</text>`;
            });
            return s;
        }

        function drawLine() {
            const el = document.getElementById('lineChart');
            const w = el.clientWidth, h = el.clientHeight, pad = { l: 44, r: 12, t: 12, b: 28 };
            const n = trend.length, brand = css('--brand');
            const pts = trend.map((p, i) => [pad.l + (n === 1 ? 0 : i / (n - 1)) * (w - pad.l - pad.r), pad.t + (1 - p.value / 100) * (h - pad.t - pad.b), p]);
            let d = `M${pts[0][0]},${pts[0][1]}`;
            for (let i = 1; i < pts.length; i++) {
                const [x0, y0] = pts[i - 1], [x1, y1] = pts[i], cx = (x0 + x1) / 2;
                d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`;
            }
            const base = h - pad.b;
            let svg = `<svg width="${w}" height="${h}">`;
            svg += axes(w, h, pad);
            svg += `<path d="${d}" fill="none" stroke="${brand}" stroke-width="2"/>`;
            pts.forEach(([x, y, p], i) => {
                const last = i === n - 1;
                svg += `<circle cx="${x}" cy="${y}" r="${last ? 4 : 2.5}" fill="${last ? brand : css('--surface')}" stroke="${brand}" stroke-width="1.5"><title>${p.label}: ${p.value}%</title></circle>`;
                if (i % 2 === 0 || n < 9) svg += `<text x="${x}" y="${h - 8}" text-anchor="middle" font-size="11" font-family="Geist Mono, monospace" fill="${css('--muted')}">${p.label}</text>`;
            });
            el.innerHTML = svg + '</svg>';
        }

        function drawBars() {
            const el = document.getElementById('barChart');
            if (!depts.length) { el.innerHTML = '<div style="padding-top:80px;text-align:center;font-size:12px;color:var(--muted)">No department data</div>'; return; }
            const w = el.clientWidth, h = el.clientHeight, pad = { l: 44, r: 6, t: 12, b: 34 };
            const n = depts.length, slot = (w - pad.l - pad.r) / n, bw = Math.min(26, slot * .55);
            const max = Math.max(...depts.map(d => d.value));
            let svg = `<svg width="${w}" height="${h}">` + axes(w, h, pad);
            depts.forEach((p, i) => {
                const bh = p.value / 100 * (h - pad.t - pad.b), x = pad.l + slot * i + (slot - bw) / 2, y = h - pad.b - bh;
                svg += `<rect x="${x}" y="${y}" width="${bw}" height="${bh}" rx="4" fill="${p.value === max ? css('--brand') : css('--bar')}"><title>${p.label}: ${p.value}%</title></rect>`;
                const lbl = p.label.length > 7 ? p.label.slice(0, 6) + 'â€¦' : p.label;
                svg += `<text x="${x + bw / 2}" y="${h - 14}" text-anchor="middle" font-size="11" font-family="Geist Mono, monospace" fill="${css('--muted')}">${lbl}</text>`;
            });
            el.innerHTML = svg + '</svg>';
        }

        function draw() { drawLine(); drawBars(); }
        draw();
        addEventListener('resize', draw);
        document.addEventListener('themechange', draw);
    </script>
</x-layout>

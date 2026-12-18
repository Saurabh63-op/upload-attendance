<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Medusa' }} â€” Medusa Attendance</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: ['class', '[data-theme="dark"]'],
            theme: { extend: {
                fontFamily: { sans: ['Geist', 'system-ui', 'sans-serif'], display: ['Geist', 'system-ui', 'sans-serif'], mono: ['Geist Mono', 'ui-monospace', 'monospace'] },
                colors: { brand: { 50: '#eef2ff', 100: '#dbe4ff', 200: '#b6c8ff', 500: '#3b6cf6', 600: '#1f4fff', 700: '#1a40d1' } }
            } }
        };
        // Apply saved theme before paint (no flash)
        (function () {
            var t = localStorage.getItem('atlasTheme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.dataset.theme = t;
        })();
    </script>
    <style>
        :root {
            --bg: #f1f1f2; --surface: #ffffff; --surface-2: #f6f6f7; --text: #171717; --text-2: #525252; --muted: #737373;
            --border: rgba(23,23,23,.12); --brand: #1f4fff; --brand-soft: #eef2ff; --shadow: 0 1px 2px rgba(0,0,0,.06), 0 1px 1px rgba(0,0,0,.03);
            --grid: rgba(23,23,23,.08); --bar: #d4d4d8; --pos: #16a34a; --neg: #dc2626;
            --ease: cubic-bezier(0.22, 1, 0.36, 1);
        }
        [data-theme="dark"] {
            --bg: #141415; --surface: #19191b; --surface-2: #232325; --text: #ededed; --text-2: #a1a1a6; --muted: #85858b;
            --border: rgba(237,237,237,.08); --brand: #4d73ff; --brand-soft: rgba(77,115,255,.14); --shadow: none;
            --grid: rgba(237,237,237,.07); --bar: #3a3a3f; --pos: #4cc38a; --neg: #e5484d;
        }
        .mono { font-family: 'Geist Mono', ui-monospace, monospace; }
        html { background: var(--bg); color-scheme: light; }
        html[data-theme="dark"] { color-scheme: dark; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: Geist, system-ui, sans-serif; }
        .shell { display: flex; gap: 20px; padding: 20px; min-height: 100vh; }
        .sidebar { position: sticky; top: 20px; align-self: flex-start; height: calc(100vh - 40px); width: 64px; flex: none;
            background: var(--surface); border: 1px solid var(--border); border-radius: 14px; box-shadow: var(--shadow);
            display: flex; flex-direction: column; align-items: center; padding: 18px 0; gap: 6px; }
        .side-link { position: relative; display: grid; place-items: center; width: 40px; height: 40px; border-radius: 10px; color: var(--muted); transition: color 150ms var(--ease), background-color 150ms var(--ease); }
        .side-link:hover { background: var(--surface-2); color: var(--text); }
        .side-link.active { color: var(--brand); background: var(--brand-soft); }
        .side-link.active::after { content: ""; position: absolute; right: -12px; top: 8px; bottom: 8px; width: 3px; border-radius: 3px; background: var(--brand); }
        .side-link svg { width: 20px; height: 20px; }
        .content { flex: 1; min-width: 0; }
        .topbar { display: flex; align-items: center; gap: 16px; background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; box-shadow: var(--shadow); padding: 14px 22px; }
        .logo { display: flex; align-items: center; gap: 8px; font-weight: 600; font-size: 18px; line-height: 1; }
        .logo-mark { width: 28px; height: 28px; border-radius: 8px; background: var(--text); color: var(--surface); display: grid; place-items: center; font-size: 14px; font-weight: 600; }
        .search { margin-left: auto; display: flex; align-items: center; gap: 8px; width: 260px; max-width: 100%; background: var(--surface-2);
            border: 1px solid var(--border); border-radius: 8px; padding: 8px 12px; color: var(--muted); font-size: 13px; }
        .search input { background: transparent; border: 0; outline: 0; width: 100%; color: var(--text); font-size: 13px; }
        .icon-btn { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border);
            background: var(--surface-2); color: var(--muted); cursor: pointer; transition: color 150ms var(--ease), background-color 150ms var(--ease); }
        .icon-btn:hover { color: var(--text); }
        .icon-btn svg { width: 18px; height: 18px; }
        .avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--surface-2); border: 1px solid var(--border); color: var(--text-2); display: grid; place-items: center; font-size: 12px; font-weight: 500; }
        .crumbs { margin: 24px 4px 12px; font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 8px; }
        .crumbs b { color: var(--text-2); font-weight: 500; }
        .page-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 0 4px 24px; }
        .page-head h1 { font-size: 28px; line-height: 1.15; font-weight: 500; letter-spacing: -.01em; margin: 0; }
        .page-head p { margin: 4px 0 0; font-size: 14px; line-height: 20px; color: var(--muted); }

        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; box-shadow: var(--shadow); }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 8px; padding: 9px 14px; font-size: 13px; font-weight: 500; cursor: pointer; border: 1px solid transparent; transition: background-color 150ms var(--ease), transform 150ms var(--ease); text-decoration: none; }
        .btn:active { transform: scale(.98); }
        .btn:focus-visible, .icon-btn:focus-visible, .side-link:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        .btn-primary { background: var(--text); color: var(--surface); }
        .btn-primary:hover { background: var(--text-2); }
        .btn-outline { background: var(--surface); border-color: var(--border); color: var(--text); }
        .btn-outline:hover { background: var(--surface-2); }
        .btn-ghost { color: var(--muted); }
        .btn-ghost:hover { background: var(--surface-2); color: var(--text); }
        .btn-danger { color: #dc2626; }
        .btn-danger:hover { background: rgba(220,38,38,.1); }
        .button-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); padding: 8px 14px; font-size: 13px; font-weight: 500; color: var(--text); }
        .input { width: 100%; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--text); padding: 9px 12px; font-size: 13px; outline: none; transition: border-color 150ms var(--ease), box-shadow 150ms var(--ease); }
        .input:focus { border-color: var(--brand); box-shadow: 0 0 0 3px var(--brand-soft); }
        .label { display: block; margin-bottom: 8px; font-size: 12px; font-weight: 500; color: var(--text-2); }
        .badge { display: inline-flex; align-items: center; border-radius: 6px; border: 1px solid; padding: 2px 8px; font-size: 12px; line-height: 16px; font-weight: 500; }

        /* Dark-mode mapping for utility classes used by inner pages */
        [data-theme="dark"] .bg-white, [data-theme="dark"] .bg-slate-50 { background: var(--surface-2) !important; }
        [data-theme="dark"] .hover\:bg-slate-50\/60:hover, [data-theme="dark"] .hover\:bg-slate-50:hover { background: var(--surface-2) !important; }
        [data-theme="dark"] .text-slate-400, [data-theme="dark"] .text-slate-500 { color: var(--muted) !important; }
        [data-theme="dark"] .text-slate-600, [data-theme="dark"] .text-slate-700, [data-theme="dark"] .text-slate-800, [data-theme="dark"] .text-slate-900 { color: var(--text) !important; }
        [data-theme="dark"] .divide-slate-100 > :not([hidden]) ~ :not([hidden]), [data-theme="dark"] .border-slate-200, [data-theme="dark"] .border-slate-100 { border-color: var(--border) !important; }
        [data-theme="dark"] .bg-green-50 { background: rgba(34,197,94,.14) !important; } [data-theme="dark"] .text-green-700, [data-theme="dark"] .text-green-800 { color: #4ade80 !important; }
        [data-theme="dark"] .bg-red-50 { background: rgba(239,68,68,.14) !important; } [data-theme="dark"] .text-red-700, [data-theme="dark"] .text-red-800 { color: #f87171 !important; }
        [data-theme="dark"] .bg-amber-50 { background: rgba(245,158,11,.14) !important; } [data-theme="dark"] .text-amber-700, [data-theme="dark"] .text-amber-800 { color: #fbbf24 !important; }
        [data-theme="dark"] .bg-blue-50, [data-theme="dark"] .bg-brand-50 { background: rgba(59,108,246,.16) !important; } [data-theme="dark"] .text-blue-700, [data-theme="dark"] .text-brand-700 { color: #8aa8ff !important; }
        [data-theme="dark"] .bg-orange-50 { background: rgba(249,115,22,.14) !important; } [data-theme="dark"] .text-orange-800 { color: #fb923c !important; }
        [data-theme="dark"] .bg-slate-100 { background: var(--surface-2) !important; }
        [data-theme="dark"] .border-green-200, [data-theme="dark"] .border-red-200, [data-theme="dark"] .border-amber-200, [data-theme="dark"] .border-blue-200, [data-theme="dark"] .border-orange-200 { border-color: var(--border) !important; }

        .flash { border-radius: 10px; border: 1px solid; padding: 10px 14px; font-size: 13px; margin-bottom: 14px; }
        @media (max-width: 820px) { .shell { padding: 10px; gap: 10px; } .sidebar { width: 52px; } .search { display: none; } }
    </style>
</head>
<body class="antialiased">
@php
    $icons = [
        'dashboard'  => '<path d="M3 3h7v9H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 16h7v5H3z"/>',
        'employees'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'shifts'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'attendance' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4"/>',
        'import'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'leaves'     => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10zM2 21c0-3 1.9-5.5 5-7"/>',
        'users'      => '<path d="M12 2 4 5v6c0 5 3.4 9.3 8 11 4.6-1.7 8-6 8-11V5z"/><path d="m9 12 2 2 4-4"/>',
    ];
    $me = auth()->user();
    $nav = $me?->isEmployee()
        ? [
            ['route' => 'portal.home',       'key' => 'dashboard',  'label' => 'Home'],
            ['route' => 'portal.attendance', 'key' => 'attendance', 'label' => 'My Attendance'],
            ['route' => 'portal.leaves',     'key' => 'leaves',     'label' => 'My Leaves'],
            ['route' => 'portal.profile',    'key' => 'employees',  'label' => 'My Profile'],
        ]
        : array_values(array_filter([
            ['route' => 'dashboard',        'key' => 'dashboard',  'label' => 'Dashboard'],
            ['route' => 'attendance.index', 'key' => 'attendance', 'label' => 'Attendance'],
            ['route' => 'leaves.index',     'key' => 'leaves',     'label' => 'Leaves'],
            ['route' => 'employees.index',  'key' => 'employees',  'label' => 'Employees'],
            ['route' => 'shifts.index',     'key' => 'shifts',     'label' => 'Shifts'],
            $me?->canManage() ? ['route' => 'import.form', 'key' => 'import', 'label' => 'Import'] : null,
            $me?->isAdmin()   ? ['route' => 'users.index', 'key' => 'users',  'label' => 'Users'] : null,
        ]));
    $current = request()->route()?->getName() ?? '';
@endphp
<div class="shell">
    <aside class="sidebar">
        @foreach ($nav as $n)
            @php $active = $current === $n['route'] || (!str_starts_with($n['route'], 'portal.') && $n['route'] !== 'dashboard' && str_starts_with($current, explode('.', $n['route'])[0] . '.')); @endphp
            <a href="{{ route($n['route']) }}" title="{{ $n['label'] }}" class="side-link {{ $active ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$n['key']] !!}</svg>
            </a>
        @endforeach
    </aside>

    <div class="content">
        <header class="topbar">
            <div class="logo"><span class="logo-mark">M</span> Medusa</div>
            <label class="search">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="globalSearch" placeholder="Search">
            </label>
            <button id="themeToggle" type="button" class="icon-btn" title="Toggle theme" aria-label="Toggle theme"></button>
            <div style="display:flex;align-items:center;gap:10px;padding-left:12px;border-left:1px solid var(--border)">
                <div class="avatar">{{ $me->initials }}</div>
                <div style="font-size:11px;line-height:1.3"><div style="font-weight:600">{{ $me->name }}</div><div style="color:var(--muted)">{{ ucfirst($me->role) }} Â· {{ $me->email }}</div></div>
                <form method="POST" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="icon-btn" title="Sign out" aria-label="Sign out">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    </button>
                </form>
            </div>
        </header>

        <div class="crumbs">{{ $me->isEmployee() ? 'Home' : 'Dashboard' }} <span>/</span> <b>{{ $title ?? 'Medusa' }}</b></div>

        <div class="page-head">
            <div>
                <h1>{{ $title ?? 'Medusa' }}</h1>
                @isset($subtitle)<p>{{ $subtitle }}</p>@endisset
            </div>
            @isset($actions)<div style="display:flex;flex-wrap:wrap;gap:8px">{{ $actions }}</div>@endisset
        </div>

        <main class="space-y-4">
            @if (session('success'))
                <div class="flash" style="background:rgba(34,197,94,.12);border-color:rgba(34,197,94,.3);color:#15803d">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash" style="background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.3);color:#b91c1c">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash" style="background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.3);color:#b91c1c">
                    <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
<script>
    (function () {
        var sun = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
        var moon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
        var btn = document.getElementById('themeToggle');
        function paint() { btn.innerHTML = document.documentElement.dataset.theme === 'dark' ? sun : moon; }
        btn.addEventListener('click', function () {
            var t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = t;
            localStorage.setItem('atlasTheme', t);
            paint();
            document.dispatchEvent(new Event('themechange'));
        });
        paint();
    })();
</script>
</body>
</html>

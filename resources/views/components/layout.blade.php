<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Atlas' }} — Atlas Attendance</title>
    {{-- Vite Assets --}}
    @vite(['resources/css/main.css', 'resources/js/main.js'])
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    {{-- Dark Mode Anti-Flash Script --}}
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="font-sans text-slate-800 antialiased" style="background: radial-gradient(circle at 0% 0%, var(--bg-grad-1) 0%, var(--bg-grad-2) 28%, var(--bg-grad-3) 54%, var(--bg-grad-4) 100%);">
<div class="flex min-h-screen">
    {{-- Sidebar Overlay (Mobile) --}}
    <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-slate-900/50 backdrop-blur-sm lg:hidden"></div>

    <aside id="main-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full border-r border-white/60 bg-white/55 p-5 backdrop-blur-2xl transition-transform duration-300 lg:static lg:block lg:translate-x-0 dark:border-slate-800/60 dark:bg-slate-900/40">
        <div class="mb-8 flex items-center justify-between px-2">
            <div class="flex items-center gap-3">
                <div class="grid h-9 w-9 place-items-center rounded-xl bg-slate-900 font-display text-sm font-bold text-white shadow-lg shadow-slate-900/30">A</div>
                <div>
                    <div class="font-display text-sm font-bold text-slate-900 dark:text-white">Hero</div>
                    <div class="text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400">Attendance</div>
                </div>
            </div>
            {{-- Close Button (Mobile Only) --}}
            <button id="close-sidebar" class="grid h-8 w-8 place-items-center rounded-lg hover:bg-slate-200 lg:hidden dark:hover:bg-slate-800">
                <span class="text-xl">✕</span>
            </button>
        </div>
        <nav class="space-y-2text-sm">
            @php
                $nav = [
                    ['route' => 'dashboard',        'label' => 'Dashboard',   'icon' => '📊'],
                    ['route' => 'employees.index',  'label' => 'Employees',   'icon' => '👥'],
                    ['route' => 'shifts.index',     'label' => 'Shifts',      'icon' => '🕐'],
                    ['route' => 'attendance.index', 'label' => 'Attendance',  'icon' => '📋'],
                    ['route' => 'import.form',      'label' => 'Bulk Import', 'icon' => '⬆️'],
                    ['route' => 'trash.employees',  'label' => 'Trash',       'icon' => '🗑️'],
                ];
            @endphp
            @foreach ($nav as $n)
                @php $active = request()->routeIs($n['route']) || str_starts_with(request()->route()->getName() ?? '', explode('.', $n['route'])[0]); @endphp
                <a href="{{ route($n['route']) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition no-underline {{ $active ? 'bg-slate-900 text-white shadow-md shadow-slate-900/20 dark:bg-primary dark:shadow-primary/20' : 'text-slate-700 hover:bg-white/80 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <span class="text-base">{{ $n['icon'] }}</span>{{ $n['label'] }}
                </a>
            @endforeach
        </nav>
    </aside>

    <main class="flex-1">
        <header class="border-b border-white/60 bg-white/55 backdrop-blur-xl dark:border-slate-800/60 dark:bg-slate-900/40">
            <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-5">
                <div class="flex items-center gap-4">
                    {{-- Hamburger Button (Mobile Only) --}}
                    <button id="open-sidebar" class="grid h-10 w-10 place-items-center rounded-xl bg-white/50 text-slate-700 shadow-sm transition hover:bg-white lg:hidden dark:bg-slate-800/50 dark:text-slate-300 dark:hover:bg-slate-800">
                        <span class="text-xl">☰</span>
                    </button>
                    <div>
                        <h1 class="font-display text-xl font-bold text-slate-900 dark:text-white">{{ $title ?? 'Atlas' }}</h1>
                        @isset($subtitle)<p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>@endisset
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button id="theme-toggle" class="grid h-10 w-10 place-items-center rounded-xl bg-white/50 text-slate-700 shadow-sm transition hover:bg-white dark:bg-slate-800/50 dark:text-slate-300 dark:hover:bg-slate-800">
                        <span id="theme-toggle-light-icon" class="hidden text-lg">☀️</span>
                        <span id="theme-toggle-dark-icon" class="hidden text-lg">🌙</span>
                    </button>

                    {{-- User Profile Button --}}
                    <div class="relative group">
                        <button class="flex items-center gap-2 rounded-xl bg-white/50 px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-white dark:bg-slate-800/50 dark:text-slate-300 dark:hover:bg-slate-800">
                            <span>👤</span>
                            <span class="hidden sm:inline text-slate-700 dark:text-slate-300">{{ auth()->user()->name ?? 'User' }}</span>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 rounded-lg border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800 hidden group-hover:block z-50">
                            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                                <p class="text-sm font-medium text-slate-900 dark:text-white">{{ auth()->user()->name ?? 'User' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email ?? 'user@example.com' }}</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}" class="p-0">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-slate-700/50 font-medium">
                                    🚪 Logout
                                </button>
                            </form>
                        </div>
                    </div>

                    @isset($actions)<div class="flex items-center gap-2">{{ $actions }}</div>@endisset
                </div>
            </div>
        </header>

        <div class="px-6 py-6 lg:px-8">
            <div class="glass-strong">
                @if (session('success'))
                    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-2.5 text-sm text-green-800">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-800">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>  
    </main>
</div>
</body>
</html>

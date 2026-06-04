<x-layout title="Bulk Import" subtitle="Upload a CSV — we'll validate every row before saving anything.">
    <x-slot name="actions">
        <a class="btn btn-outline" href="{{ route('import.sample') }}">⬇ Download sample</a>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-3">
        <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data"
              class="card-glass flex flex-col items-center justify-center gap-3 p-12 text-center lg:col-span-2">
            @csrf
            <div class="grid h-14 w-14 place-items-center rounded-full bg-brand-600 text-2xl text-white shadow">⬆</div>
            <h2 class="font-display text-lg font-semibold">Upload attendance CSV</h2>
            <p class="max-w-sm text-sm text-slate-500">Choose a CSV file. We'll show a full preview with validation results before saving.</p>
            <input type="file" name="file" accept=".csv,text/csv,text/plain" required
                   class="block w-full max-w-sm text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100">
            <button class="btn btn-primary mt-2" type="submit">Parse &amp; preview →</button>
            <p class="text-xs text-slate-400">CSV or TXT · max 5 MB</p>
        </form>

        <div class="card-glass p-5">
            <h3 class="font-display text-sm font-semibold">Expected columns</h3>
            <ul class="mt-3 space-y-1.5 text-xs">
                @foreach (['employee_code','date_from','date_to','check_in','check_out','status'] as $h)
                    <li class="flex items-center gap-2 font-mono"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>{{ $h }}</li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-2 rounded-md bg-white/60 p-3 text-xs text-slate-700">
                <p>· Set <code>date_to</code> = <code>date_from</code> for single-day records.</p>
                <p>· Use <code>HH:mm:ss</code> for times. Leave blank for absences.</p>
                <p>· If <code>check_out</code> is earlier than <code>check_in</code>, it's treated as a night shift.</p>
                <p>· Header must be exactly: <code>employee_code,date_from,date_to,check_in,check_out,status</code></p>
            </div>
        </div>
    </div>
</x-layout>

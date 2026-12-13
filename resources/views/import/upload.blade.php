<x-layout title="Bulk Import" subtitle="Upload a CSV — every row is validated before anything is saved.">
    <x-slot name="actions">
        <a class="btn btn-outline" href="{{ route('import.sample') }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
            Download Sample
        </a>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-3">
        <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data" class="card p-6 lg:col-span-2">
            @csrf
            <h2 class="mb-4 text-[15px] font-semibold">Upload Attendance CSV</h2>

            <label id="dropzone" for="fileInput" class="flex cursor-pointer flex-col items-center justify-center gap-3 rounded-xl px-6 py-14 text-center transition"
                   style="border:2px dashed var(--border);background:var(--surface-2)">
                <span class="grid h-14 w-14 place-items-center rounded-full" style="background:var(--brand-soft);color:var(--brand)">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                </span>
                <div id="dzTitle" class="text-[14px] font-semibold">Drag &amp; drop your CSV here</div>
                <div id="dzSub" class="text-[12px]" style="color:var(--muted)">or <span style="color:var(--brand);font-weight:600">browse files</span> · CSV or TXT · max 5 MB</div>
                <input id="fileInput" type="file" name="file" accept=".csv,text/csv,text/plain" required class="sr-only">
            </label>

            <div class="mt-5 flex items-center justify-between gap-3">
                <p class="text-[12px]" style="color:var(--muted)">You'll see a full preview with validation results before saving.</p>
                <button class="btn btn-primary" type="submit">Parse &amp; Preview
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </div>
        </form>

        <div class="card h-fit p-6">
            <h3 class="text-[15px] font-semibold">Expected Columns</h3>
            <ul class="mt-4 space-y-2">
                @foreach (['employee_code','date_from','date_to','check_in','check_out','status'] as $h)
                    <li class="flex items-center gap-2.5 font-mono text-[12px]">
                        <span class="h-1.5 w-1.5 rounded-full" style="background:var(--brand)"></span>{{ $h }}
                    </li>
                @endforeach
            </ul>
            <div class="mt-5 space-y-2 rounded-lg p-4 text-[12px] leading-relaxed" style="background:var(--surface-2);color:var(--muted)">
                <p>• Set <code>date_to</code> = <code>date_from</code> for single-day records.</p>
                <p>• Use <code>HH:mm:ss</code> for times. Leave blank for absences.</p>
                <p>• If <code>check_out</code> is earlier than <code>check_in</code>, it's treated as a night shift.</p>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const dz = document.getElementById('dropzone'), input = document.getElementById('fileInput');
            const title = document.getElementById('dzTitle'), sub = document.getElementById('dzSub');
            const idleTitle = title.textContent, idleSub = sub.innerHTML;
            function show() {
                const f = input.files[0];
                if (!f) { title.textContent = idleTitle; sub.innerHTML = idleSub; return; }
                title.textContent = f.name;
                sub.textContent = (f.size / 1024).toFixed(1) + ' KB · ready to preview';
                dz.style.borderColor = 'var(--brand)';
            }
            input.addEventListener('change', show);
            ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.style.borderColor = 'var(--brand)'; dz.style.background = 'var(--brand-soft)'; }));
            ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.style.borderColor = 'var(--border)'; dz.style.background = 'var(--surface-2)'; }));
            dz.addEventListener('drop', e => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(); } });
        })();
    </script>
</x-layout>

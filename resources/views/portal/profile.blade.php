<x-layout title="My Profile" subtitle="Your details and password.">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card flex h-fit flex-col items-center p-6 text-center">
            <span class="grid h-20 w-20 place-items-center rounded-full text-[24px] font-bold" style="background:var(--brand-soft);color:var(--brand)">
                {{ strtoupper(mb_substr($emp->first_name, 0, 1) . mb_substr($emp->last_name, 0, 1)) }}
            </span>
            <div class="mt-4 text-[16px] font-semibold">{{ $emp->full_name }}</div>
            <div class="mt-0.5 text-[12px]" style="color:var(--muted)">{{ $emp->designation ?: 'Employee' }}</div>
            <span class="badge mt-3" style="border-color:transparent;background:rgba(34,197,94,.14);color:#16a34a">Active</span>
        </div>

        <div class="space-y-4 lg:col-span-2">
            <div class="card p-6">
                <h2 class="mb-4 text-[15px] font-semibold">Employment Details</h2>
                <dl class="grid gap-4 text-[13px] sm:grid-cols-2">
                    @foreach ([
                        ['Employee code', $emp->employee_code],
                        ['Department', $emp->department ?: '—'],
                        ['Designation', $emp->designation ?: '—'],
                        ['Date of joining', $emp->date_of_joining->format('d M Y')],
                        ['Email', $emp->email ?: '—'],
                        ['Shift', $emp->shift ? $emp->shift->name . ' (' . \App\Support\Fmt::time($emp->shift->start_time) . ' – ' . \App\Support\Fmt::time($emp->shift->end_time) . ')' : 'Not assigned'],
                    ] as [$k, $v])
                        <div><dt class="label" style="margin-bottom:2px">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>
                    @endforeach
                </dl>
                <p class="mt-4 text-[11px]" style="color:var(--muted)">To change any of these details, please contact HR.</p>
            </div>

            <form method="POST" action="{{ route('portal.password') }}" class="card p-6">
                @csrf @method('PUT')
                <h2 class="mb-4 text-[15px] font-semibold">Change Password</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label">Current password</label>
                        <input class="input" type="password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div>
                        <label class="label">New password (min 8)</label>
                        <input class="input" type="password" name="password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div>
                        <label class="label">Confirm new password</label>
                        <input class="input" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                </div>
                <div class="mt-5 flex justify-end"><button class="btn btn-primary" type="submit">Update Password</button></div>
            </form>
        </div>
    </div>
</x-layout>

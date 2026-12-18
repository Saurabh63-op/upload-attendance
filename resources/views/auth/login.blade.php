<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — Medusa Attendance</title>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        document.documentElement.dataset.theme = localStorage.getItem('atlasTheme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>
    <style>
        :root { --bg:#f1f1f2; --surface:#fff; --surface-2:#f6f6f7; --text:#171717; --text-2:#525252; --muted:#737373; --border:rgba(23,23,23,.12); --brand:#1f4fff; --brand-soft:#eef2ff; --neg:#dc2626; --ease:cubic-bezier(0.22, 1, 0.36, 1); }
        [data-theme="dark"] { --bg:#141415; --surface:#19191b; --surface-2:#232325; --text:#ededed; --text-2:#a1a1a6; --muted:#85858b; --border:rgba(237,237,237,.08); --brand:#4d73ff; --brand-soft:rgba(77,115,255,.14); --neg:#e5484d; }
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:var(--bg); color:var(--text); font-family:Geist,system-ui,sans-serif; padding:20px; }
        .box { width:100%; max-width:400px; background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:32px; box-shadow:0 1px 2px rgba(0,0,0,.06); }
        .logo { display:flex; align-items:center; gap:8px; font-weight:600; font-size:18px; line-height:1; }
        .mark { width:28px; height:28px; border-radius:8px; background:var(--text); color:var(--surface); display:grid; place-items:center; font-size:14px; font-weight:600; }
        h1 { font-size:24px; line-height:1.15; font-weight:500; margin:32px 0 8px; }
        p.sub { margin:0 0 24px; font-size:14px; line-height:20px; color:var(--muted); }
        label { display:block; margin-bottom:8px; font-size:12px; font-weight:500; color:var(--text-2); }
        input[type=email], input[type=password] { width:100%; padding:12px; border-radius:8px; border:1px solid var(--border); background:var(--surface); color:var(--text); font-size:14px; outline:none; font-family:inherit; transition:border-color 150ms var(--ease), box-shadow 150ms var(--ease); }
        input:focus { border-color:var(--brand); box-shadow:0 0 0 3px var(--brand-soft); }
        .field { margin-bottom:16px; }
        .row { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--muted); margin-bottom:24px; }
        button { width:100%; padding:12px; border:0; border-radius:8px; background:var(--text); color:var(--surface); font-size:14px; font-weight:500; cursor:pointer; font-family:inherit; transition:background-color 150ms var(--ease), transform 150ms var(--ease); }
        button:hover { background:var(--text-2); }
        button:active { transform:scale(.98); }
        button:focus-visible { outline:2px solid var(--brand); outline-offset:2px; }
        .err { background:color-mix(in srgb,var(--neg) 12%,transparent); border:1px solid color-mix(in srgb,var(--neg) 30%,transparent); color:var(--neg); border-radius:8px; padding:12px; font-size:13px; margin-bottom:16px; }
    </style>
</head>
<body>
    <div class="box">
        <div class="logo"><span class="mark">M</span> Medusa</div>
        <h1>Sign in</h1>
        <p class="sub">Enter your credentials to open the attendance dashboard.</p>

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="row" style="font-weight:400;margin-bottom:24px">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>
            <button type="submit">Sign in</button>
        </form>
    </div>
</body>
</html>

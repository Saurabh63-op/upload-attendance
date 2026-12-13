<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — Medusa Attendance</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        document.documentElement.dataset.theme = localStorage.getItem('atlasTheme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>
    <style>
        :root { --bg:#f1f4fa; --surface:#fff; --surface-2:#f5f7fb; --text:#101828; --muted:#667085; --border:#e6eaf2; --brand:#1f4fff; }
        [data-theme="dark"] { --bg:#000; --surface:#17181c; --surface-2:#202127; --text:#f2f4f7; --muted:#98a2b3; --border:#272a31; --brand:#2f5bff; }
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:var(--bg); color:var(--text); font-family:Inter,system-ui,sans-serif; padding:20px; }
        .box { width:100%; max-width:400px; background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:32px; }
        .logo { display:flex; align-items:center; gap:10px; font-weight:700; font-size:22px; letter-spacing:-.02em; }
        .mark { width:34px; height:34px; border-radius:9px; background:var(--brand); color:#fff; display:grid; place-items:center; font-size:17px; }
        h1 { font-size:20px; margin:26px 0 4px; letter-spacing:-.02em; }
        p.sub { margin:0 0 22px; font-size:13px; color:var(--muted); }
        label { display:block; margin-bottom:6px; font-size:11px; font-weight:600; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
        input[type=email], input[type=password] { width:100%; padding:11px 12px; border-radius:8px; border:1px solid var(--border); background:var(--surface); color:var(--text); font-size:14px; outline:none; font-family:inherit; }
        input:focus { border-color:var(--brand); box-shadow:0 0 0 3px rgba(47,91,255,.15); }
        .field { margin-bottom:16px; }
        .row { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--muted); margin-bottom:20px; }
        button { width:100%; padding:11px; border:0; border-radius:8px; background:var(--brand); color:#fff; font-size:14px; font-weight:600; cursor:pointer; font-family:inherit; }
        button:hover { filter:brightness(1.1); }
        .err { background:rgba(239,68,68,.12); border:1px solid rgba(239,68,68,.3); color:#dc2626; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:16px; }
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
            <label class="row" style="text-transform:none;letter-spacing:0;font-weight:400;margin-bottom:20px">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>
            <button type="submit">Sign in</button>
        </form>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Pipeline</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="login-wrap">
        <h1>Pipeline</h1>
        <p class="muted small">A small multi-tenant CRM: leads, stages and an activity log, one workspace per team.</p>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('login') }}" class="card">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email', 'amira@northwind.example') }}" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
            </div>
            <button class="btn" type="submit">Sign in</button>
        </form>

        <p class="muted small" style="margin-top: 14px;">
            Two demo workspaces: <span class="mono">amira@northwind.example</span> and
            <span class="mono">omar@delta.example</span>, password <span class="mono">password</span>.
            Sign in as one, then the other, to see that neither can see the other's leads.
        </p>
    </div>
</body>
</html>

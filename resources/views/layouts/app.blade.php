<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pipeline')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <div class="row" style="gap: 18px;">
                <a class="brand" href="{{ route('pipeline.index') }}">Pipeline <span>· {{ auth()->user()?->tenant?->name }}</span></a>
                <a class="small" href="{{ route('pipeline.index') }}">Board</a>
                <a class="small" href="{{ route('leads.create') }}">New lead</a>
            </div>
            <div class="right">
                <span>{{ auth()->user()?->name }}</span>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-quiet btn-small" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main>
        <div class="wrap">
            @if (session('status'))
                <div class="alert alert-ok">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </div>
    </main>
</body>
</html>

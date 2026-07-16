<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') &mdash; SchoolCare</title>
    @vite(['resources/css/app.css', 'resources/css/auth.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-aside">
            <a class="auth-brand" href="{{ route('frontend.home') }}">
                <span><i class="bi bi-shield-check"></i></span>
                <strong>SchoolCare</strong>
            </a>

            <div>
                <p class="auth-kicker">CARE &middot; CONNECT &middot; RESOLVE</p>
                <h1>A better way to support your school community.</h1>
                <p>Bring requests, concerns and resolutions together in one secure workspace.</p>
            </div>

            <small>&copy; {{ now()->year }} SchoolCare</small>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Please check the form.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>

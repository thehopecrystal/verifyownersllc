<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Error') — VerifyOwners</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f8fafc;
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card {
            text-align: center;
            padding: 3rem 2rem;
            max-width: 480px;
            width: 100%;
        }
        .code {
            font-size: 6rem;
            font-weight: 800;
            color: #2563eb;
            line-height: 1;
        }
        .message {
            margin-top: 1.25rem;
            font-size: 1.125rem;
            color: #475569;
        }
        .back {
            margin-top: 2rem;
            display: inline-block;
            padding: 0.6rem 1.5rem;
            background: #2563eb;
            color: #fff;
            border-radius: 0.375rem;
            text-decoration: none;
            font-size: 0.95rem;
        }
        .back:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">@yield('code', '500')</div>
        <p class="message">@yield('message', 'An unexpected error occurred. Please try again later.')</p>
        <a href="{{ url('/') }}" class="back">Go to homepage</a>
    </div>
</body>
</html>

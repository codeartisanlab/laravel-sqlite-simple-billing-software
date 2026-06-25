<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Demo Analytics</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="app-bg flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="glass-panel-strong p-8">
            <h1 class="text-lg font-semibold text-slate-900">Demo analytics</h1>
            <p class="mt-1 text-sm text-slate-500">Enter the analytics password to view visit statistics.</p>

            <form method="POST" action="{{ route('analytics.authenticate') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="password" class="glass-label">Password</label>
                    <input id="password" type="password" name="password" required autofocus class="glass-input @error('password') border-rose-400/50 @enderror">
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn-primary w-full">Unlock</button>
            </form>
        </div>
    </div>
</body>
</html>

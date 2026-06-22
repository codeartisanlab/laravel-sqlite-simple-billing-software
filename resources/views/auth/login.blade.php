@extends('layouts.guest')

@section('content')
<div class="w-full max-w-md">
    <div class="mb-8 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-500/20 text-sky-300">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
        <h1 class="text-2xl font-semibold text-white">Code Artisan Lab</h1>
        <p class="mt-1 text-sm text-slate-400">Professional billing & invoicing</p>
    </div>

    <div class="glass-panel-strong p-8">
        <h2 class="mb-6 text-lg font-semibold text-white">Sign in to your account</h2>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="glass-label">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="glass-input @error('email') border-rose-400/50 @enderror">
                @error('email')
                    <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="glass-label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="glass-input @error('password') border-rose-400/50 @enderror">
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input type="checkbox" name="remember" class="rounded border-white/20 bg-white/5 text-sky-500 focus:ring-sky-400/30">
                Remember me
            </label>

            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>
    </div>
</div>
@endsection

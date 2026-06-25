@extends('layouts.guest')

@section('content')
<div class="w-full max-w-md">
    <div class="mb-8">
        @include('partials.app-brand', ['variant' => 'login', 'subtitle' => 'Professional billing & invoicing'])
    </div>

    <div class="glass-panel-strong p-8">
        <h2 class="mb-6 text-lg font-semibold text-slate-900">Sign in to your account</h2>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="glass-label">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="glass-input @error('email') border-rose-400/50 @enderror">
                @error('email')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="glass-label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="glass-input @error('password') border-rose-400/50 @enderror">
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 bg-white text-teal-600 focus:ring-teal-400/30">
                Remember me
            </label>

            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>
    </div>
</div>
@endsection

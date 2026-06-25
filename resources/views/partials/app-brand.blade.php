@props([
    'variant' => 'sidebar',
    'subtitle' => null,
])

@php
    $isLogin = $variant === 'login';
    $logoClass = $isLogin ? 'h-14' : 'h-9';
    $wrapperClass = $isLogin ? 'flex flex-col items-center text-center' : 'flex items-center gap-3';
@endphp

<div {{ $attributes->merge(['class' => $wrapperClass]) }}>
    @if ($company->logo_path)
        <img
            src="{{ $company->logoUrl() }}"
            alt="{{ $company->company_name }}"
            class="{{ $logoClass }} w-auto shrink-0 rounded-lg object-contain"
        >
    @else
        <div class="{{ $isLogin ? 'mb-4' : '' }} flex {{ $isLogin ? 'h-14 w-14' : 'h-9 w-9' }} shrink-0 items-center justify-center rounded-xl bg-teal-100 text-teal-600">
            <svg class="{{ $isLogin ? 'h-7 w-7' : 'h-5 w-5' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
    @endif

    <div class="{{ $isLogin ? 'mt-0' : 'min-w-0' }}">
        @if (! $isLogin || ! $company->logo_path)
            <p class="{{ $isLogin ? 'text-2xl' : 'text-sm' }} font-semibold text-slate-900">{{ $company->company_name }}</p>
        @endif
        @if ($subtitle)
            <p class="{{ $isLogin ? 'mt-1 text-sm' : 'text-xs' }} text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
</div>

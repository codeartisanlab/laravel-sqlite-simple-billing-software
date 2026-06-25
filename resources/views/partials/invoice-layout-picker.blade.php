@php
    $name = $name ?? 'invoice_layout';
    $selected = $selected ?? 'classic';
    $idPrefix = $idPrefix ?? 'layout';
    $inputClass = $inputClass ?? 'invoice-layout-radio';
@endphp

<div class="grid gap-3 sm:grid-cols-3" data-invoice-layout-picker>
    @foreach($layouts as $layout)
        <label
            for="{{ $idPrefix }}-{{ $layout->value }}"
            class="invoice-layout-option cursor-pointer rounded-xl border p-4 transition {{ $selected === $layout->value ? 'border-teal-400 bg-teal-50 ring-2 ring-teal-400/30' : 'border-slate-200 bg-white/60 hover:border-slate-300' }}"
            data-layout-value="{{ $layout->value }}"
        >
            <input
                type="radio"
                id="{{ $idPrefix }}-{{ $layout->value }}"
                name="{{ $name }}"
                value="{{ $layout->value }}"
                class="{{ $inputClass }} sr-only"
                @checked($selected === $layout->value)
            >
            <p class="font-semibold text-slate-900">{{ $layout->label() }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $layout->description() }}</p>
        </label>
    @endforeach
</div>

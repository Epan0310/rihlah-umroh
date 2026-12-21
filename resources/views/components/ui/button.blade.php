@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
])

@php
    $sizes = match ($size) {
        'sm' => 'px-4 py-2 text-xs sm:text-sm gap-1.5',
        'lg' => 'px-7 py-3.5 text-sm sm:text-base gap-2',
        default => 'px-5 py-2.5 text-sm gap-2',
    };

    $variants = match ($variant) {
        'gold' => 'bg-[#b58432] text-[#fffdf8] hover:bg-[#9c7028] dark:bg-[#d9b36c] dark:text-[#120d05] dark:hover:bg-[#e5c484] shadow-xs',
        'outline' => 'border border-hairline-strong bg-transparent text-ink hover:bg-surface-alt hover:border-gold/60',
        'ghost' => 'bg-transparent text-ink-muted hover:text-ink hover:bg-surface-alt',
        'surface-dark' => 'bg-white text-[#0b4a3b] hover:bg-[#f7eedc] shadow-sm',
        default => 'bg-brand text-brand-ink hover:bg-brand-hover shadow-xs',
    };

    $classes = "inline-flex items-center justify-center rounded-full font-semibold tracking-tight transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold disabled:opacity-50 {$sizes} {$variants}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
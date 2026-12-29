@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
])

@php
    $sizes = match ($size) {
        'sm' => 'px-4 py-2 text-xs gap-1.5',
        'lg' => 'px-6 py-3.5 text-sm gap-2.5',
        default => 'px-5 py-2.5 text-sm gap-2',
    };

    $variants = match ($variant) {
        'soft' => 'bg-surface/85 text-ink border border-hairline hover:bg-surface backdrop-blur-md dark:bg-surface-alt/80',
        'outline' => 'border border-hairline-strong bg-transparent text-ink hover:bg-surface-alt/70',
        'ghost' => 'bg-transparent text-ink-muted hover:text-ink',
        'obsidian' => 'bg-[#0c3b32] text-[#f5f2ed] hover:bg-[#125044]',
        'ivory' => 'bg-[#f4f1ec] text-[#0c3b32] hover:bg-white',
        default => 'bg-primary text-primary-ink hover:bg-primary-hover shadow-[0_6px_20px_-8px_rgba(16,25,37,0.45)]',
    };

    $classes = "inline-flex items-center justify-center rounded-full font-medium tracking-[-0.005em] transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-warm disabled:opacity-50 {$sizes} {$variants}";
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
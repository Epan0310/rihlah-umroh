@props(['variant' => 'brand'])

@php
    $styles = match ($variant) {
        'gold' => 'border-gold/35 bg-gold-soft text-gold-ink',
        'neutral' => 'border-hairline bg-surface-alt text-ink-muted',
        'dark-gold' => 'border-[#d9b36c]/40 bg-[#d9b36c]/15 text-[#f0d7a3]',
        default => 'border-brand/20 bg-brand-soft text-brand dark:text-[#6ad3b2]',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold tracking-wide {$styles}",
]) }}>
    {{ $slot }}
</span>
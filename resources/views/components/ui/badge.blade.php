@props(['variant' => 'muted'])

@php
    $styles = match ($variant) {
        'dark' => 'border-white/15 bg-white/10 text-[#e8e1d7]',
        'ink' => 'border-hairline-strong bg-transparent text-ink',
        default => 'border-hairline bg-surface-alt/70 text-ink-muted',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em] {$styles}",
]) }}>
    {{ $slot }}
</span>
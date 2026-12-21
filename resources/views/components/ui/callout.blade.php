@props(['variant' => 'gold', 'title' => null])

@php
    $styles = match ($variant) {
        'brand' => 'border-brand/25 bg-brand-soft text-ink',
        'neutral' => 'border-hairline bg-surface-alt text-ink',
        default => 'border-gold/35 bg-gold-soft text-ink',
    };
@endphp

<div role="note" {{ $attributes->merge(['class' => "rounded-2xl border p-4 sm:p-5 text-start {$styles}"]) }}>
    @if ($title)
        <p class="mb-1 text-sm font-semibold text-gold-ink">{{ $title }}</p>
    @endif
    <div class="text-sm leading-relaxed text-ink-muted">{{ $slot }}</div>
</div>
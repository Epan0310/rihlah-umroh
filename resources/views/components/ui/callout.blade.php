@props(['variant' => 'neutral', 'title' => null])

<div role="note" {{ $attributes->merge(['class' => 'border-s-2 border-warm/60 ps-4 py-1 text-start']) }}>
    @if ($title)
        <p class="mb-0.5 text-xs font-semibold uppercase tracking-[0.12em] text-ink">{{ $title }}</p>
    @endif
    <div class="text-xs leading-relaxed text-ink-muted">{{ $slot }}</div>
</div>
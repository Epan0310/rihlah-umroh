@props(['variant' => 'neutral'])

@php
    $styles = match ($variant) {
        'success' => 'bg-emerald-100 text-emerald-900 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
        'warning' => 'bg-amber-100 text-amber-900 border-amber-200 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
        'danger' => 'bg-red-100 text-red-900 border-red-200 dark:bg-red-950/60 dark:text-red-200 dark:border-red-800',
        'info' => 'bg-sky-100 text-sky-900 border-sky-200 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
        default => 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium {$styles}",
]) }}>
    {{ $slot }}
</span>
@props(['padding' => 'p-5 sm:p-6'])

<div {{ $attributes->merge([
    'class' => "rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-xs transition-colors dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 {$padding}",
]) }}>
    {{ $slot }}
</div>
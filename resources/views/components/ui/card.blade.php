@props(['padding' => 'p-6 sm:p-7'])

<div {{ $attributes->merge([
    'class' => "rounded-2xl border border-hairline bg-surface text-ink shadow-[0_1px_2px_rgba(22,33,29,0.04)] transition-colors duration-200 dark:shadow-none {$padding}",
]) }}>
    {{ $slot }}
</div>
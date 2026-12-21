@props(['padding' => 'p-6 sm:p-7'])

<div {{ $attributes->merge([
    'class' => "rounded-2xl border border-hairline bg-surface text-ink transition-colors duration-200 {$padding}",
]) }}>
    {{ $slot }}
</div>
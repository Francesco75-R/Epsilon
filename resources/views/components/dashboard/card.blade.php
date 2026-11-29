@props([
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => "shell-card shell-cascade-item {$padding}"]) }}>
    {{ $slot }}
</div>

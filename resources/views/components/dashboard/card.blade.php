@props([
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => "shell-card shell-cascade-item zoom-lg {$padding}"]) }}>
    {{ $slot }}
</div>

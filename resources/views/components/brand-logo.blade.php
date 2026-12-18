@props([
    'size' => 'md',
])
@php
    $logoSize = $size === 'sm' ? 'h-11' : 'h-24';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center']) }}>
    <x-application-logo class="{{ $logoSize }}" />
</span>

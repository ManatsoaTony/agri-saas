@props([
    'variant' => 'dark',
    'size' => 'md',
    'showName' => true,
    'nameClass' => '',
])
@php
    $badge = $variant === 'light' ? 'bg-green-950/40 text-white backdrop-blur-sm ring-1 ring-white/20' : 'bg-green-800 text-white';
    $badgeSize = $size === 'sm' ? 'h-9 w-9 rounded-xl' : 'h-11 w-11 rounded-2xl';
    $nameSize = $size === 'sm' ? 'text-lg' : 'text-xl';
    $nameColor = $variant === 'light' ? 'text-white' : 'text-green-950';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-3']) }}>
    <span class="flex shrink-0 items-center justify-center {{ $badgeSize }} {{ $badge }}">
        <x-application-logo class="h-6 w-6 fill-current" />
    </span>
    @if ($showName)
        <span class="{{ $nameSize }} font-semibold tracking-tight {{ $nameColor }} {{ $nameClass }}">AgriSaaS</span>
    @endif
</span>

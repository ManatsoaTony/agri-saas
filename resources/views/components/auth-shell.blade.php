@props(['title' => 'Connexion'])
@php
    $check = '<path d="M20 6 9 17l-5-5"/>';
    $points = [
        "Stocks d'intrants suivis avec alertes de niveau critique",
        'Traitements tracés et délai avant récolte respecté',
        'Données isolées pour chaque exploitation',
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · AgriSaaS</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-gray-800 antialiased">
<div class="grid min-h-screen bg-white lg:grid-cols-[minmax(0,1.05fr)_minmax(26rem,0.95fr)]">
    <aside class="auth-hero-background relative flex min-h-[19rem] flex-col justify-between overflow-hidden px-6 py-7 text-white sm:min-h-[22rem] sm:px-10 sm:py-9 lg:min-h-screen lg:px-14 lg:py-12">
        <x-brand-logo class="relative" variant="light" />

        <div class="relative my-10 max-w-xl sm:my-14 lg:my-auto lg:py-16">
            <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-green-50/90">Gestion agricole</p>
            <h2 class="text-3xl font-bold leading-tight sm:text-4xl lg:text-5xl">Votre exploitation, sous contrôle.</h2>
            <p class="mt-4 max-w-lg text-base leading-relaxed text-white/90 sm:text-lg">Suivez vos campagnes, vos stocks et vos coûts depuis un seul tableau de bord.</p>
            <ul class="mt-8 hidden space-y-4 sm:block">
                @foreach ($points as $point)
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/20">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $check !!}</svg>
                        </span>
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </aside>

    <main class="-mt-7 flex min-h-[calc(100vh-17rem)] items-center justify-center rounded-t-[2rem] bg-white px-6 py-12 sm:px-10 lg:mt-0 lg:min-h-screen lg:rounded-none lg:px-16">
        <div class="w-full max-w-md">
            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>

@props(['title' => 'Connexion'])
@php
    $logo = '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>';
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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-gray-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">

    <aside class="relative hidden overflow-hidden p-12 text-white lg:flex lg:flex-col lg:justify-between"
           style="background: linear-gradient(160deg, #0b3d2a 0%, #14532d 55%, #166534 100%);">
        <div class="pointer-events-none absolute inset-0" style="background-image: repeating-linear-gradient(115deg, rgba(255,255,255,.05) 0, rgba(255,255,255,.05) 2px, transparent 2px, transparent 28px);"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full" style="background: rgba(74,222,128,.15);"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full" style="background: rgba(255,255,255,.06);"></div>

        <div class="relative flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $logo !!}</svg>
            </span>
            <span class="text-xl font-semibold tracking-tight">AgriSaaS</span>
        </div>

        <div class="relative max-w-md">
            <h2 class="text-4xl font-bold leading-tight">Votre exploitation, sous contrôle.</h2>
            <p class="mt-4 text-green-100">Suivez vos campagnes, vos stocks et vos coûts depuis un seul tableau de bord.</p>
            <ul class="mt-8 space-y-4">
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

        <p class="relative text-sm text-green-200">ESMIA · Licence 3 SIO · Framework PHP / Laravel</p>
    </aside>

    <main class="flex items-center justify-center px-6 py-10 sm:px-12">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 rounded-2xl p-4 text-white lg:hidden" style="background: linear-gradient(160deg, #0b3d2a 0%, #166534 100%);">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $logo !!}</svg>
                </span>
                <div>
                    <p class="font-semibold">AgriSaaS</p>
                    <p class="text-sm text-green-100">Gestion d'exploitation maraîchère</p>
                </div>
            </div>

            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>

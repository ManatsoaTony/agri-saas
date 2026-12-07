@props(['title' => 'AgriSaaS'])
@php
    // Icônes Lucide (SVG en ligne, héritent de la couleur du texte)
    $icons = [
        'logo' => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'package' => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
    ];

    // Uniquement des pages qui existent déjà (pas de lien mort)
    $items = [
        ['route' => 'dashboard', 'label' => 'Accueil', 'icon' => 'dashboard'],
        ['route' => 'stocks.index', 'label' => 'Stocks', 'icon' => 'package'],
        ['route' => 'profile.edit', 'label' => 'Profil', 'icon' => 'user'],
    ];

    $base = 'flex flex-col items-center justify-center gap-1 min-h-[56px] rounded-xl text-xs font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-green-700 focus-visible:ring-offset-2';
    $inactive = 'text-gray-600 hover:bg-green-50 hover:text-green-800';
    $active = 'bg-green-800 text-white';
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
<body class="bg-[#f1f5f2] text-gray-800 antialiased">
<a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-green-800">Aller au contenu</a>

<div class="min-h-screen md:flex">

    {{-- Barre latérale (ordinateur) --}}
    <aside class="hidden md:flex w-24 shrink-0 flex-col items-center gap-2 border-r border-gray-200 bg-white px-2 py-6 sticky top-0 h-screen" aria-label="Navigation principale">
        <a href="{{ route('dashboard') }}" aria-label="AgriSaaS, retour à l'accueil"
           class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-green-800 text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-green-700 focus-visible:ring-offset-2">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons['logo'] !!}</svg>
        </a>

        @foreach ($items as $item)
            @php $current = request()->routeIs($item['route']); @endphp
            <a href="{{ route($item['route']) }}" @if ($current) aria-current="page" @endif
               class="{{ $base }} w-full {{ $current ? $active : $inactive }}">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$item['icon']] !!}</svg>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach

        <form method="POST" action="{{ route('logout') }}" class="mt-auto w-full border-t border-gray-100 pt-3">
            @csrf
            <button type="submit" class="{{ $base }} {{ $inactive }} w-full">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons['logout'] !!}</svg>
                <span>Quitter</span>
            </button>
        </form>
    </aside>

    <main id="contenu" class="flex-1 space-y-6 p-4 pb-28 md:p-8 md:pb-8">
        {{ $slot }}
    </main>
</div>

{{-- Barre d'onglets (mobile) --}}
<nav class="fixed inset-x-0 bottom-0 z-40 flex gap-1 border-t border-gray-200 bg-white px-2 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] md:hidden" aria-label="Navigation principale">
    @foreach ($items as $item)
        @php $current = request()->routeIs($item['route']); @endphp
        <a href="{{ route($item['route']) }}" @if ($current) aria-current="page" @endif
           class="{{ $base }} flex-1 {{ $current ? $active : $inactive }}">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$item['icon']] !!}</svg>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    <form method="POST" action="{{ route('logout') }}" class="flex-1">
        @csrf
        <button type="submit" class="{{ $base }} {{ $inactive }} w-full">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons['logout'] !!}</svg>
            <span>Quitter</span>
        </button>
    </form>
</nav>
</body>
</html>

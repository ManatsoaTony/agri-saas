@props(['title' => 'Hay Tany', 'breadcrumbs' => []])
@php
    $user = auth()->user();
    $farm = $user?->farm;
    $roles = ['admin' => 'Administrateur', 'manager' => 'Responsable', 'agent' => 'Agent'];
    $initials = \Illuminate\Support\Str::upper(
        collect(explode(' ', trim($user?->name ?? '')))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')
    );

    // Icônes Lucide (SVG en ligne, héritent de la couleur du texte)
    $icons = [
        'logo' => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'sprout' => '<path d="M12 22v-8"/><path d="M12 14c-5.5 0-8.5-3-9-8 5.5 0 9 3.2 9 8Z"/><path d="M12 11c0-5.5 3-8.5 9-9 0 5.5-3.2 9-9 9Z"/><path d="M4 19c2.4 1.5 5.1 2.2 8 2.2s5.6-.7 8-2.2"/>',
        'package' => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
    ];
    $svg = fn ($name, $class = 'h-5 w-5') => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';

    // Uniquement des pages qui existent déjà (pas de lien mort)
    $sections = [
        ['title' => 'Pilotage', 'items' => [['route' => 'dashboard', 'label' => 'Tableau de bord', 'shortLabel' => 'Accueil', 'icon' => 'dashboard']]],
        ['title' => 'Production', 'items' => [
            ['route' => 'campaigns.index', 'match' => 'campaigns.*', 'label' => 'Campagnes', 'icon' => 'sprout'],
            ['route' => 'activities.index', 'match' => 'activities.*', 'label' => 'Activités', 'icon' => 'sprout'],
        ]],
        ['title' => 'Ressources', 'items' => [
            ['route' => 'stocks.index', 'match' => 'stocks.*', 'label' => 'Stocks', 'icon' => 'package'],
            ['route' => 'finance.index', 'match' => 'finance.*', 'label' => 'Finances', 'icon' => 'package'],
        ]],
        ['title' => 'Administration', 'items' => $user?->isAdmin() ? [['route' => 'admin.index', 'match' => 'admin.*', 'label' => 'Exploitation', 'icon' => 'user']] : []],
        ['title' => 'Compte', 'items' => [['route' => 'profile.edit', 'label' => 'Mon profil', 'icon' => 'user']]],
    ];
    $flat = collect($sections)->flatMap(fn ($s) => $s['items'])->all();
    $ring = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Hay Tany</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-gray-800 antialiased">
<a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-green-800">Aller au contenu</a>

{{-- Barre supérieure --}}
<header class="sticky top-0 z-40 flex h-16 items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 text-gray-800 shadow-sm sm:px-6">
    <div class="flex min-w-0 items-center gap-3">
        <a href="{{ route('dashboard') }}" aria-label="Hay Tany, retour au tableau de bord" class="rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
            <x-brand-logo size="sm" />
        </a>
        @if ($farm)
            <div class="min-w-0 border-l border-gray-200 pl-3 leading-tight sm:pl-4">
                <p class="truncate text-xs font-semibold text-gray-800 sm:text-sm">{{ $farm->name }}</p>
                <p class="hidden truncate text-xs text-gray-500 sm:block">{{ $farm->location }}</p>
            </div>
        @endif
    </div>

    <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
        <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-haspopup="menu" aria-controls="menu-utilisateur"
                aria-label="Menu du compte de {{ $user?->name }}" class="flex min-h-11 items-center gap-2 rounded-xl px-2 transition-colors hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 sm:gap-3 sm:px-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-green-50 text-sm font-semibold text-green-900 ring-1 ring-green-100" aria-hidden="true">{{ $initials }}</span>
            <span class="hidden text-left leading-tight md:block">
                <span class="block text-sm font-medium">{{ $user?->name }}</span>
                <span class="block text-xs text-gray-500">{{ $roles[$user?->role ?? ''] ?? '' }}</span>
            </span>
            {!! $svg('chevron', 'hidden h-4 w-4 text-gray-400 md:block') !!}
        </button>
        <div id="menu-utilisateur" x-show="open" style="display: none;" role="menu"
             class="absolute right-0 mt-2 w-60 rounded-xl border border-gray-200 bg-white p-1.5 text-gray-800 shadow-lg">
            <div class="border-b border-gray-100 px-3 py-2">
                <p class="truncate text-sm font-semibold text-gray-900">{{ $user?->name }}</p>
                <p class="truncate text-xs text-gray-500">{{ $roles[$user?->role ?? ''] ?? '' }}</p>
            </div>
            <a role="menuitem" href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-950 {{ $ring }}">{!! $svg('user', 'h-4 w-4 text-gray-400') !!} Mon profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" role="menuitem" class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-left text-sm text-gray-700 transition-colors hover:bg-red-50 hover:text-red-700 {{ $ring }}">{!! $svg('logout', 'h-4 w-4 text-gray-400') !!} Se déconnecter</button>
            </form>
        </div>
    </div>
</header>

<div class="flex min-h-[calc(100vh-4rem)]">
    {{-- Barre latérale (ordinateur) --}}
    <aside class="sticky top-16 hidden h-[calc(100vh_-_4rem)] w-64 shrink-0 flex-col overflow-y-auto border-r border-gray-200 bg-white p-5 md:flex" aria-label="Navigation principale">
        <nav class="space-y-6">
            @foreach ($sections as $section)
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-gray-500">{{ $section['title'] }}</p>
                    <ul class="mt-2 space-y-1.5">
                        @foreach ($section['items'] as $item)
                            @php $current = request()->routeIs($item['match'] ?? $item['route']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}" @if ($current) aria-current="page" @endif
                                   class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors duration-150 {{ $ring }} {{ $current ? 'bg-green-50 text-green-950 shadow-sm ring-1 ring-inset ring-green-100' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                                    {!! $svg($item['icon'], 'h-5 w-5 shrink-0 ' . ($current ? 'text-green-800' : 'text-gray-400')) !!}
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="mt-auto border-t border-gray-100 pt-3">
            @csrf
            <button type="submit" class="flex min-h-[44px] w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-gray-600 transition-colors duration-150 hover:bg-red-50 hover:text-red-700 {{ $ring }}">
                {!! $svg('logout', 'h-5 w-5 text-gray-400') !!}
                <span>Se déconnecter</span>
            </button>
        </form>
    </aside>

    <main id="contenu" class="min-w-0 flex-1 space-y-6 p-4 pb-28 md:p-8 md:pb-8">
        @if (count($breadcrumbs))
            <nav aria-label="Fil d'Ariane" class="text-sm text-gray-500">
                <ol class="flex flex-wrap items-center gap-2">
                    @foreach ($breadcrumbs as $crumb)
                        <li class="flex items-center gap-2">
                            @if (! $loop->first)<span aria-hidden="true">/</span>@endif
                            @if ($crumb[1] && ! $loop->last)
                                <a href="{{ $crumb[1] }}" class="hover:text-green-800 hover:underline">{{ $crumb[0] }}</a>
                            @elseif ($loop->last)
                                <span aria-current="page" class="font-medium text-gray-800">{{ $crumb[0] }}</span>
                            @else
                                <span>{{ $crumb[0] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        {{ $slot }}
    </main>
</div>

{{-- Barre d'onglets (mobile) --}}
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 px-2 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-8px_24px_rgba(15,23,42,0.06)] backdrop-blur md:hidden" aria-label="Navigation rapide">
    <ul class="grid grid-cols-4 gap-1">
    @foreach ($flat as $item)
        @php $current = request()->routeIs($item['match'] ?? $item['route']); @endphp
        <li>
            <a href="{{ route($item['route']) }}" aria-label="{{ $item['label'] }}" @if ($current) aria-current="page" @endif
               class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-medium leading-tight transition-colors duration-150 {{ $ring }} {{ $current ? 'bg-green-50 text-green-950' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900' }}">
                {!! $svg($item['icon'], 'h-5 w-5 ' . ($current ? 'text-green-800' : 'text-gray-400')) !!}
                <span class="max-w-full truncate">{{ $item['shortLabel'] ?? $item['label'] }}</span>
            </a>
        </li>
    @endforeach
    </ul>
</nav>
</body>
</html>

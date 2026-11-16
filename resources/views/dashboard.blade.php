<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Vue d'ensemble · {{ $farm->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 antialiased">
<div class="flex min-h-screen">

    {{-- Sidebar étroite --}}
    <aside class="w-20 bg-white border-r border-gray-200 flex flex-col items-center py-6 gap-4">
        <div class="w-10 h-10 rounded-xl bg-green-800 text-white flex items-center justify-center text-xl">🌱</div>
        <a href="{{ route('dashboard') }}" title="Tableau de bord"
           class="w-10 h-10 rounded-xl bg-green-800 text-white flex items-center justify-center">▦</a>
        <a href="{{ route('profile.edit') }}" title="Profil"
           class="w-10 h-10 rounded-xl text-gray-500 hover:bg-gray-100 flex items-center justify-center">👤</a>
        <form method="POST" action="{{ route('logout') }}" class="mt-auto">
            @csrf
            <button type="submit" title="Déconnexion"
                    class="w-10 h-10 rounded-xl text-gray-500 hover:bg-gray-100 flex items-center justify-center">⎋</button>
        </form>
    </aside>

    <main class="flex-1 p-8 space-y-6">
        <header class="flex items-start justify-between">
            <div>
                <h1 class="text-3xl font-bold">Vue d'ensemble</h1>
                <p class="text-gray-500 mt-1">Bon retour, {{ auth()->user()->name }} : voici ce qui se passe sur {{ $farm->name }}.</p>
            </div>
            <span class="px-4 py-2 rounded-lg bg-green-100 text-green-800 text-sm font-medium">
                {{ ucfirst(auth()->user()->role) }} · {{ $farm->location }}
            </span>
        </header>

        {{-- Indicateurs --}}
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @php
                $cards = [
                    ['Campagnes actives', $stats['active_campaigns'], ''],
                    ['Unités de production', $stats['plots'], ''],
                    ['Dépenses', number_format($stats['expenses'], 0, ',', ' '), 'Ar'],
                    ['Recettes', number_format($stats['incomes'], 0, ',', ' '), 'Ar'],
                    ['Marge simplifiée', number_format($stats['margin'], 0, ',', ' '), 'Ar'],
                ];
            @endphp
            @foreach ($cards as [$label, $value, $unit])
                <div class="bg-white rounded-2xl shadow-sm p-5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-bold {{ $label === 'Marge simplifiée' ? ($stats['margin'] >= 0 ? 'text-green-700' : 'text-red-600') : '' }}">
                        {{ $value }} <span class="text-sm font-medium text-gray-400">{{ $unit }}</span>
                    </p>
                </div>
            @endforeach
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Récoltes par mois --}}
            <div class="bg-white rounded-2xl shadow-sm p-6 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Récoltes des 6 derniers mois</h2>
                    <span class="text-sm text-gray-400">Total : {{ number_format($stats['harvest_total'], 0, ',', ' ') }} kg</span>
                </div>
                <div class="mt-6 flex items-end gap-4 h-48">
                    @foreach ($stats['months'] as $m)
                        <div class="flex-1 flex flex-col items-center justify-end h-full">
                            <span class="text-xs text-gray-500 mb-1">{{ $m['qty'] > 0 ? number_format($m['qty'], 0, ',', ' ') : '' }}</span>
                            <div class="w-full rounded-t-lg bg-green-500" style="height: {{ max($m['pct'], 3) }}%"></div>
                            <span class="mt-2 text-xs text-gray-400">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6 grid grid-cols-2 gap-4 border-t pt-4">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-400">Rendement</p>
                        <p class="text-xl font-bold">{{ number_format($stats['yield_per_ha'], 1, ',', ' ') }} <span class="text-sm text-gray-400">kg/ha</span></p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-400">Coût de production</p>
                        <p class="text-xl font-bold">{{ number_format($stats['cost_per_kg'], 0, ',', ' ') }} <span class="text-sm text-gray-400">Ar/kg</span></p>
                    </div>
                </div>
            </div>

            {{-- État des stocks --}}
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">État des stocks</h2>
                    @if ($stats['critical_count'] > 0)
                        <span class="text-xs px-2 py-1 rounded-full bg-red-100 text-red-700">{{ $stats['critical_count'] }} critique(s)</span>
                    @endif
                </div>
                <div class="mt-5 space-y-4">
                    @forelse ($stats['stocks'] as $s)
                        <div>
                            <div class="flex justify-between text-sm">
                                <span>{{ $s['name'] }}</span>
                                <span class="{{ $s['critical'] ? 'text-red-600 font-semibold' : 'text-gray-500' }}">
                                    {{ rtrim(rtrim(number_format($s['quantity'], 2, ',', ' '), '0'), ',') }} {{ $s['unit'] }}
                                </span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100">
                                <div class="h-2 rounded-full {{ $s['critical'] ? 'bg-red-500' : 'bg-green-500' }}" style="width: {{ max($s['pct'], 4) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Aucun intrant enregistré.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Activités récentes --}}
            <div class="bg-white rounded-2xl shadow-sm p-6 lg:col-span-2">
                <h2 class="font-semibold">Activités récentes</h2>
                <div class="mt-4 divide-y">
                    @forelse ($stats['recent_activities'] as $a)
                        <div class="py-3 flex items-start justify-between gap-4">
                            <div>
                                <p class="text-sm font-medium">{{ $a['type'] }}</p>
                                <p class="text-xs text-gray-400">{{ $a['description'] ?: $a['campaign'] }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500">{{ $a['date'] }}</p>
                                <p class="text-xs text-gray-400">{{ $a['user'] }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400 py-3">Aucune activité enregistrée.</p>
                    @endforelse
                </div>
            </div>

            {{-- Alertes --}}
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="font-semibold">Alertes</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($alerts as $n)
                        <div class="rounded-xl bg-red-50 border border-red-100 p-3 text-sm text-red-800">
                            {{ $n->data['message'] ?? 'Alerte' }}
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Aucune alerte.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>

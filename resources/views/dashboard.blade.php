<x-app-shell title="Tableau de bord" :breadcrumbs="[['Accueil', route('dashboard')], ['Tableau de bord', null]]">
    @php
        $icons = [
            'sprout' => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
            'pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
            'bars' => '<line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/>',
            'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            'down' => '<polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/><polyline points="16 17 22 17 22 11"/>',
            'up' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
            'cash' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
            'gauge' => '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
        ];
        $svg = fn ($name, $class = 'h-4 w-4') => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';

        $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
        $fmtQty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $short = fn ($v) => $v >= 1000000
            ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ' '), '0'), ',') . ' M'
            : ($v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1, ',', ' '), '0'), ',') . ' k' : (string) round($v));

        $kpis = [
            ['label' => 'Campagnes actives', 'value' => $stats['active_campaigns'], 'unit' => '', 'icon' => 'sprout'],
            ['label' => 'Unités de production', 'value' => $stats['plots'], 'unit' => '', 'icon' => 'pin'],
            ['label' => 'Récolte totale', 'value' => $fmt($stats['harvest_total']), 'unit' => 'kg', 'icon' => 'bars', 'note' => 'Rendement : ' . number_format($stats['yield_per_ha'], 1, ',', ' ') . ' kg/ha'],
            ['label' => 'Stocks critiques', 'value' => $stats['critical_count'], 'unit' => '', 'icon' => 'alert', 'tone' => $stats['critical_count'] > 0 ? 'bad' : 'ok', 'note' => $stats['critical_count'] > 0 ? 'Réapprovisionnement à prévoir' : 'Tous les niveaux sont suffisants'],
            ['label' => 'Dépenses', 'value' => $fmt($stats['expenses']), 'unit' => 'Ar', 'icon' => 'down'],
            ['label' => 'Recettes', 'value' => $fmt($stats['incomes']), 'unit' => 'Ar', 'icon' => 'up'],
            ['label' => 'Marge simplifiée', 'value' => $fmt($stats['margin']), 'unit' => 'Ar', 'icon' => 'cash', 'tone' => $stats['margin'] >= 0 ? 'ok' : 'bad', 'note' => 'Recettes − Dépenses'],
            ['label' => 'Coût de production', 'value' => $fmt($stats['cost_per_kg']), 'unit' => 'Ar/kg', 'icon' => 'gauge', 'note' => 'Dépenses ÷ récolte'],
        ];

        $months = $stats['months'];
        $n = count($months);

        // Graphique 1 : courbes dépenses / recettes (SVG)
        $cw = 360; $ch = 190; $pl = 48; $pr = 12; $pt = 12; $pb = 28;
        $maxVal = max(1, ...array_column($months, 'expenses'), ...array_column($months, 'incomes'));
        $unitVal = 10 ** (strlen((string) (int) $maxVal) - 1);
        $niceMax = (int) (ceil($maxVal / $unitVal) * $unitVal);
        $px = fn ($i) => $pl + $i * (($cw - $pl - $pr) / max(1, $n - 1));
        $py = fn ($v) => $pt + (1 - $v / $niceMax) * ($ch - $pt - $pb);
        $line = fn ($key) => collect($months)->map(fn ($m, $i) => round($px($i), 1) . ',' . round($py($m[$key]), 1))->implode(' ');

        // Graphiques 2 et 3
        $cats = $stats['categories'];
        $maxCat = max(1, ...array_column($cats, 'amount') ?: [1]);
        $maxHarvest = max(1, ...array_column($months, 'harvest'));
        $barColors = ['#166534', '#16a34a', '#65a30d', '#ca8a04', '#0d9488', '#4d7c0f'];
        $statusStyles = ['en_cours' => 'bg-green-100 text-green-800', 'terminee' => 'bg-gray-100 text-gray-700', 'annulee' => 'bg-red-100 text-red-700'];
        $card = 'rounded-lg border border-gray-200 bg-white p-5';
    @endphp

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Tableau de bord</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $farm->name }} · {{ $farm->location }} · {{ number_format((float) $farm->area, 1, ',', ' ') }} ha</p>
        </div>
        <p class="text-xs text-gray-500">Données mises à jour à {{ $stats['generated_at'] }} (actualisées à chaque modification)</p>
    </header>

    {{-- Indicateurs --}}
    <section aria-label="Indicateurs clés" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($kpis as $k)
            @php $tone = $k['tone'] ?? null; @endphp
            <div class="{{ $card }} !p-4">
                <div class="flex items-center gap-2 text-gray-500">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md bg-green-50 text-green-800">{!! $svg($k['icon']) !!}</span>
                    <p class="text-xs font-medium">{{ $k['label'] }}</p>
                </div>
                <p class="mt-3 text-2xl font-semibold tabular-nums {{ $tone === 'bad' ? 'text-red-600' : ($tone === 'ok' ? 'text-green-700' : 'text-gray-900') }}">
                    {{ $k['value'] }}
                    @if ($k['unit'] !== '')<span class="text-sm font-normal text-gray-500">{{ $k['unit'] }}</span>@endif
                </p>
                @if (! empty($k['note']))<p class="mt-1 text-xs text-gray-500">{{ $k['note'] }}</p>@endif
            </div>
        @endforeach
    </section>

    {{-- Graphiques --}}
    <section aria-label="Graphiques" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="{{ $card }}">
            <h2 class="text-sm font-semibold text-gray-900">Dépenses et recettes par mois</h2>
            <div class="mt-2 flex gap-4 text-xs text-gray-600">
                <span class="flex items-center gap-2"><svg width="24" height="8" aria-hidden="true"><line x1="0" y1="4" x2="24" y2="4" stroke="#166534" stroke-width="2.5"/></svg>Recettes</span>
                <span class="flex items-center gap-2"><svg width="24" height="8" aria-hidden="true"><line x1="0" y1="4" x2="24" y2="4" stroke="#b45309" stroke-width="2.5" stroke-dasharray="6 4"/></svg>Dépenses</span>
            </div>
            <svg viewBox="0 0 {{ $cw }} {{ $ch }}" class="mt-3 h-auto w-full" role="img" aria-labelledby="g1-titre g1-desc">
                <title id="g1-titre">Dépenses et recettes par mois</title>
                <desc id="g1-desc">Courbes des dépenses et des recettes des six derniers mois, en ariary. Valeur maximale de l'axe : {{ $fmt($niceMax) }} Ar.</desc>
                @foreach ([0, 0.5, 1] as $g)
                    <line x1="{{ $pl }}" x2="{{ $cw - $pr }}" y1="{{ round($py($niceMax * $g), 1) }}" y2="{{ round($py($niceMax * $g), 1) }}" stroke="#e5e7eb"/>
                    <text x="{{ $pl - 6 }}" y="{{ round($py($niceMax * $g), 1) + 3 }}" text-anchor="end" font-size="10" fill="#6b7280">{{ $short($niceMax * $g) }}</text>
                @endforeach
                @foreach ($months as $i => $m)
                    <text x="{{ round($px($i), 1) }}" y="{{ $ch - 8 }}" text-anchor="middle" font-size="10" fill="#6b7280">{{ $m['label'] }}</text>
                @endforeach
                <polyline points="{{ $line('incomes') }}" fill="none" stroke="#166534" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                <polyline points="{{ $line('expenses') }}" fill="none" stroke="#b45309" stroke-width="2.5" stroke-dasharray="6 4" stroke-linejoin="round" stroke-linecap="round"/>
                @foreach ($months as $i => $m)
                    <circle cx="{{ round($px($i), 1) }}" cy="{{ round($py($m['incomes']), 1) }}" r="3.5" fill="#166534"><title>{{ $m['label'] }} : recettes {{ $fmt($m['incomes']) }} Ar</title></circle>
                    <circle cx="{{ round($px($i), 1) }}" cy="{{ round($py($m['expenses']), 1) }}" r="3.5" fill="#b45309"><title>{{ $m['label'] }} : dépenses {{ $fmt($m['expenses']) }} Ar</title></circle>
                @endforeach
            </svg>
        </div>

        <div class="{{ $card }}">
            <h2 class="text-sm font-semibold text-gray-900">Dépenses par catégorie</h2>
            <div class="mt-4 space-y-4">
                @forelse ($cats as $i => $c)
                    <div>
                        <div class="flex justify-between text-sm">
                            <span>{{ $c['label'] }}</span>
                            <span class="tabular-nums text-gray-600">{{ $fmt($c['amount']) }} Ar</span>
                        </div>
                        <div class="mt-1 h-2.5 rounded-full bg-gray-100">
                            <div class="h-2.5 rounded-full" style="width: {{ max(3, round($c['amount'] / $maxCat * 100)) }}%; background: {{ $barColors[$i % count($barColors)] }};"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Aucune dépense enregistrée.</p>
                @endforelse
            </div>
        </div>

        <div class="{{ $card }}">
            <h2 class="text-sm font-semibold text-gray-900">Récoltes par mois (kg)</h2>
            <div class="mt-4 flex h-44 items-end gap-3" role="img" aria-label="Récoltes mensuelles en kilogrammes">
                @foreach ($months as $m)
                    <div class="flex h-full flex-1 flex-col items-center justify-end">
                        <span class="mb-1 text-xs tabular-nums text-gray-600">{{ $m['harvest'] > 0 ? $fmt($m['harvest']) : '' }}</span>
                        <div class="w-full rounded-t-md bg-green-600" style="height: {{ max(2, round($m['harvest'] / $maxHarvest * 100)) }}%;"></div>
                        <span class="mt-2 text-xs text-gray-500">{{ $m['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Campagnes et stocks --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="{{ $card }} xl:col-span-2">
            <h2 class="text-sm font-semibold text-gray-900">Suivi des campagnes</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <caption class="sr-only">Production et résultat financier par campagne</caption>
                    <thead class="text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="py-2 pr-4">Campagne</th>
                            <th scope="col" class="py-2 pr-4">Statut</th>
                            <th scope="col" class="py-2 pr-4 text-right">Récolte (kg)</th>
                            <th scope="col" class="py-2 pr-4 text-right">Dépenses (Ar)</th>
                            <th scope="col" class="py-2 pr-4 text-right">Recettes (Ar)</th>
                            <th scope="col" class="py-2 text-right">Marge (Ar)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($stats['campaigns'] as $c)
                            <tr>
                                <th scope="row" class="py-3 pr-4 text-left font-medium">
                                    {{ $c['name'] }}
                                    <span class="block text-xs font-normal text-gray-500">{{ $c['crop'] }} · {{ $c['plot'] }}</span>
                                </th>
                                <td class="py-3 pr-4"><span class="rounded-full px-2 py-0.5 text-xs {{ $statusStyles[$c['status_key']] ?? 'bg-gray-100 text-gray-700' }}">{{ $c['status'] }}</span></td>
                                <td class="py-3 pr-4 text-right tabular-nums">{{ $fmt($c['harvest']) }}</td>
                                <td class="py-3 pr-4 text-right tabular-nums">{{ $fmt($c['expenses']) }}</td>
                                <td class="py-3 pr-4 text-right tabular-nums">{{ $fmt($c['incomes']) }}</td>
                                <td class="py-3 text-right font-medium tabular-nums {{ $c['margin'] >= 0 ? 'text-green-700' : 'text-red-600' }}">{{ $fmt($c['margin']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-gray-400">Aucune campagne enregistrée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="{{ $card }}">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-900">État des stocks</h2>
                <a href="{{ route('stocks.index') }}" class="text-xs font-medium text-green-800 hover:underline">Voir tout</a>
            </div>
            <div class="mt-4 space-y-4">
                @forelse ($stats['stocks'] as $s)
                    <div>
                        <div class="flex justify-between gap-2 text-sm">
                            <span>{{ $s['name'] }}</span>
                            <span class="tabular-nums {{ $s['critical'] ? 'font-semibold text-red-600' : 'text-gray-600' }}">{{ $fmtQty($s['quantity']) }} {{ $s['unit'] }}</span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-gray-100">
                            <div class="h-2 rounded-full {{ $s['critical'] ? 'bg-red-500' : 'bg-green-600' }}" style="width: {{ max($s['pct'], 4) }}%;"></div>
                        </div>
                        @if ($s['critical'])<p class="mt-1 text-xs text-red-600">Sous le seuil minimum ({{ $fmtQty($s['min']) }} {{ $s['unit'] }})</p>@endif
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Aucun intrant enregistré.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Activités et alertes --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="{{ $card }} xl:col-span-2">
            <h2 class="text-sm font-semibold text-gray-900">Activités récentes</h2>
            <ul class="mt-3 divide-y divide-gray-100">
                @forelse ($stats['recent_activities'] as $a)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $a['type'] }}</p>
                            <p class="text-xs text-gray-500">{{ $a['description'] ?: $a['campaign'] }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-600">{{ $a['date'] }}</p>
                            <p class="text-xs text-gray-500">{{ $a['user'] }}</p>
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-sm text-gray-400">Aucune activité enregistrée.</li>
                @endforelse
            </ul>
        </div>

        <div class="{{ $card }}">
            <h2 class="text-sm font-semibold text-gray-900">Alertes</h2>
            <div class="mt-3 space-y-3">
                @forelse ($alerts as $n)
                    <div role="alert" class="rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-800">{{ $n->data['message'] ?? 'Alerte' }}</div>
                @empty
                    <p class="text-sm text-gray-400">Aucune alerte.</p>
                @endforelse
            </div>
        </div>
    </section>
</x-app-shell>

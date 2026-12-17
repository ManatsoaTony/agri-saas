<x-app-shell title="Tableau de bord" :breadcrumbs="[['Accueil', route('dashboard')], ['Tableau de bord', null]]">
    @php
        $icons = [
            'sprout' => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
            'pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
            'bars' => '<line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/>',
            'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            'gauge' => '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
            'leaf' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        ];
        $svg = fn ($name, $class = 'h-4 w-4') => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';

        $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
        $fmtQty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $short = fn ($v) => $v >= 1000000
            ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ' '), '0'), ',') . ' M'
            : ($v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1, ',', ' '), '0'), ',') . ' k' : (string) round($v));

        // Mini-courbes (SVG) et variations
        $sparkBars = function (array $vals, string $color) {
            $w = 160; $h = 44; $n = count($vals); $max = max(1, ...$vals);
            $gap = 3; $bw = ($w - $gap * ($n - 1)) / $n; $out = '';
            foreach ($vals as $i => $v) {
                $bh = max(2, $v / $max * $h);
                $out .= '<rect x="' . round($i * ($bw + $gap), 1) . '" y="' . round($h - $bh, 1) . '" width="' . round($bw, 1) . '" height="' . round($bh, 1) . '" rx="1.5" fill="' . $color . '"/>';
            }
            return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="h-11 w-full" preserveAspectRatio="none" aria-hidden="true">' . $out . '</svg>';
        };
        $sparkArea = function (array $vals, string $color) {
            $w = 160; $h = 44; $n = count($vals);
            $min = min($vals); $max = max($vals);
            if ($max == $min) { $max = $min + 1; }
            $pts = [];
            foreach ($vals as $i => $v) {
                $pts[] = round($i * $w / max(1, $n - 1), 1) . ',' . round($h - 4 - (($v - $min) / ($max - $min)) * ($h - 8), 1);
            }
            $line = implode(' ', $pts);
            return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="h-11 w-full" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,' . $h . ' ' . $line . ' ' . $w . ',' . $h . '" fill="' . $color . '" fill-opacity="0.15"/><polyline points="' . $line . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></svg>';
        };
        $delta = function ($cur, $prev) {
            if ($prev == 0) { return null; }
            return (int) round(($cur - $prev) / abs($prev) * 100);
        };
        $deltaHtml = function (?int $d, bool $goodUp) {
            if ($d === null) { return '<span class="text-gray-400">n.d.</span>'; }
            $good = $goodUp ? $d >= 0 : $d <= 0;
            $color = $d === 0 ? 'text-gray-600' : ($good ? 'text-green-700' : 'text-red-600');
            $sign = $d > 0 ? '+' : ($d < 0 ? '−' : '');
            $word = $d > 0 ? 'hausse' : ($d < 0 ? 'baisse' : 'stable');
            return '<span class="font-semibold ' . $color . '">' . $sign . abs($d) . ' %<span class="sr-only"> (' . $word . ')</span></span>';
        };

        $months = $stats['months'];
        $n = count($months);
        $margins = array_map(fn ($m) => $m['incomes'] - $m['expenses'], $months);

        $big = [
            ['label' => 'Récolte', 'unit' => 'kg', 'values' => array_column($months, 'harvest'), 'spark' => 'bars', 'goodUp' => true, 'color' => '#0f766e'],
            ['label' => 'Recettes', 'unit' => 'Ar', 'values' => array_column($months, 'incomes'), 'spark' => 'area', 'goodUp' => true, 'color' => '#2563eb'],
            ['label' => 'Dépenses', 'unit' => 'Ar', 'values' => array_column($months, 'expenses'), 'spark' => 'area', 'goodUp' => false, 'color' => '#b45309'],
            ['label' => 'Marge simplifiée', 'unit' => 'Ar', 'values' => $margins, 'spark' => 'area', 'goodUp' => true, 'color' => '#0d9488'],
        ];

        $small = [
            ['label' => 'Campagnes actives', 'value' => $stats['active_campaigns'], 'unit' => '', 'icon' => 'sprout'],
            ['label' => 'Unités de production', 'value' => $stats['plots'], 'unit' => '', 'icon' => 'pin'],
            ['label' => 'Stocks critiques', 'value' => $stats['critical_count'], 'unit' => '', 'icon' => 'alert', 'tone' => $stats['critical_count'] > 0 ? 'bad' : 'ok'],
            ['label' => 'Rendement', 'value' => number_format($stats['yield_per_ha'], 1, ',', ' '), 'unit' => 'kg/ha', 'icon' => 'bars'],
            ['label' => 'Coût de production', 'value' => $fmt($stats['cost_per_kg']), 'unit' => 'Ar/kg', 'icon' => 'gauge'],
        ];

        // Courbe recettes / dépenses
        $cw = 360; $ch = 190; $pl = 48; $pr = 12; $pt = 12; $pb = 28;
        $maxVal = max(1, ...array_column($months, 'expenses'), ...array_column($months, 'incomes'));
        $unitVal = 10 ** (strlen((string) (int) $maxVal) - 1);
        $niceMax = (int) (ceil($maxVal / $unitVal) * $unitVal);
        $px = fn ($i) => $pl + $i * (($cw - $pl - $pr) / max(1, $n - 1));
        $py = fn ($v) => $pt + (1 - $v / $niceMax) * ($ch - $pt - $pb);
        $line = fn ($key) => collect($months)->map(fn ($m, $i) => round($px($i), 1) . ',' . round($py($m[$key]), 1))->implode(' ');

        // Histogramme empilé des dépenses par catégorie
        $labels = $stats['category_labels'];
        $palette = ['#2563eb', '#0f766e', '#d97706', '#7c3aed', '#dc2626', '#64748b'];
        $stackTotals = array_map(fn ($m) => array_sum($m['by_category']), $months);
        $maxT = max(1, ...$stackTotals);
        $unitT = 10 ** (strlen((string) (int) $maxT) - 1);
        $niceT = (int) (ceil($maxT / $unitT) * $unitT);
        $sw = 720; $sh = 250; $spl = 52; $spr = 10; $spt = 10; $spb = 28;
        $bandW = ($sw - $spl - $spr) / max(1, $n);
        $barW = $bandW * 0.62;
        $sy = fn ($v) => $spt + (1 - $v / $niceT) * ($sh - $spt - $spb);

        $statusStyles = ['en_cours' => 'bg-green-100 text-green-800', 'terminee' => 'bg-gray-100 text-gray-700', 'annulee' => 'bg-red-100 text-red-700'];
        $card = 'rounded-xl border border-gray-200 bg-white p-4';
        $bandCss = 'border-b border-gray-200 bg-gray-50 px-5 py-3 text-xs font-semibold uppercase tracking-[0.12em] text-gray-600';
    @endphp

    {{-- Bandeau d'en-tête --}}
    <header class="dashboard-hero relative isolate overflow-hidden rounded-2xl px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <div class="relative z-10 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-white/80">{!! $svg('leaf') !!} {{ $farm->name }}</p>
                <h1 class="mt-2 text-2xl font-bold sm:text-3xl">Tableau de bord</h1>
                <p class="mt-2 text-sm text-white/85">{{ $farm->location }} · {{ number_format((float) $farm->area, 1, ',', ' ') }} ha · Maraîchage</p>
                <a href="{{ route('campaigns.index') }}" class="mt-4 inline-flex min-h-[42px] items-center justify-center rounded-xl border border-white/40 bg-white/10 px-4 text-sm font-semibold text-white transition-colors hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900">
                    Voir les campagnes
                </a>
            </div>
            <div class="rounded-lg bg-slate-950/50 px-3 py-2 text-xs text-white/90 backdrop-blur-sm">
                Données à jour à {{ $stats['generated_at'] }}
            </div>
        </div>
    </header>

    {{-- Section 1 : aperçu --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" aria-labelledby="s1">
        <h2 id="s1" class="{{ $bandCss }}">Aperçu de l'exploitation</h2>
        <div class="space-y-4 p-4 md:p-5">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($big as $b)
                    @php
                        $v = $b['values'];
                        $cur = array_sum(array_slice($v, -6));
                        $prev = array_sum(array_slice($v, -12, 6));
                        $dPeriod = $delta($cur, $prev);
                        $dMonth = $delta($v[$n - 2], $v[$n - 3]);
                    @endphp
                    <div class="{{ $card }}">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $b['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums {{ $cur < 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $fmt($cur) }} <span class="text-sm font-normal text-gray-500">{{ $b['unit'] }}</span></p>
                        <p class="text-xs text-gray-500">sur les 6 derniers mois</p>
                        <div class="mt-3">{!! $b['spark'] === 'bars' ? $sparkBars($v, $b['color']) : $sparkArea($v, $b['color']) !!}</div>
                        <dl class="mt-3 flex justify-between text-xs">
                            <div>
                                <dt class="text-gray-500">6 mois précédents</dt>
                                <dd>{!! $deltaHtml($dPeriod, $b['goodUp']) !!}</dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-gray-500">Mois précédent</dt>
                                <dd>{!! $deltaHtml($dMonth, $b['goodUp']) !!}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                @foreach ($small as $k)
                    @php $tone = $k['tone'] ?? null; @endphp
                    <div class="{{ $card }}">
                        <div class="flex items-center gap-2 text-gray-500">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-gray-600">{!! $svg($k['icon']) !!}</span>
                            <p class="text-xs font-medium">{{ $k['label'] }}</p>
                        </div>
                        <p class="mt-3 text-2xl font-semibold tabular-nums {{ $tone === 'bad' ? 'text-red-600' : ($tone === 'ok' ? 'text-green-700' : 'text-gray-900') }}">
                            {{ $k['value'] }}
                            @if ($k['unit'] !== '')<span class="text-sm font-normal text-gray-500">{{ $k['unit'] }}</span>@endif
                        </p>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-gray-500">Mois précédent : dernier mois complet comparé au mois d'avant. Marge simplifiée = recettes − dépenses.</p>
        </div>
    </section>

    {{-- Section 2 : analyse sur 12 mois --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" aria-labelledby="s2">
        <h2 id="s2" class="{{ $bandCss }}">Analyse sur 12 mois</h2>
        <div class="grid grid-cols-1 gap-4 p-4 md:p-5 xl:grid-cols-3">
            <div class="{{ $card }} xl:col-span-2">
                <h3 class="text-sm font-semibold text-gray-900">Dépenses par catégorie et par mois (Ar)</h3>
                <svg viewBox="0 0 {{ $sw }} {{ $sh }}" class="mt-3 h-auto w-full" role="img" aria-labelledby="g2-titre g2-desc">
                    <title id="g2-titre">Dépenses par catégorie et par mois</title>
                    <desc id="g2-desc">Histogramme empilé des dépenses des 12 derniers mois, par catégorie, en ariary. Maximum de l'axe : {{ $fmt($niceT) }} Ar.</desc>
                    @foreach ([0, 0.25, 0.5, 0.75, 1] as $g)
                        <line x1="{{ $spl }}" x2="{{ $sw - $spr }}" y1="{{ round($sy($niceT * $g), 1) }}" y2="{{ round($sy($niceT * $g), 1) }}" stroke="#e5e7eb"/>
                        <text x="{{ $spl - 6 }}" y="{{ round($sy($niceT * $g), 1) + 3 }}" text-anchor="end" font-size="10" fill="#6b7280">{{ $short($niceT * $g) }}</text>
                    @endforeach
                    @foreach ($months as $i => $m)
                        @php $acc = 0; $bx = $spl + $i * $bandW + ($bandW - $barW) / 2; @endphp
                        @foreach ($m['by_category'] as $c => $val)
                            @if ($val > 0)
                                <rect x="{{ round($bx, 1) }}" y="{{ round($sy($acc + $val), 1) }}" width="{{ round($barW, 1) }}" height="{{ round($sy($acc) - $sy($acc + $val), 1) }}" fill="{{ $palette[$c % count($palette)] }}"><title>{{ $m['label'] }} : {{ $labels[$c] }}, {{ $fmt($val) }} Ar</title></rect>
                            @endif
                            @php $acc += $val; @endphp
                        @endforeach
                        <text x="{{ round($spl + $i * $bandW + $bandW / 2, 1) }}" y="{{ $sh - 8 }}" text-anchor="middle" font-size="10" fill="#6b7280">{{ $m['label'] }}</text>
                    @endforeach
                </svg>
                <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-600">
                    @forelse ($labels as $c => $label)
                        <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background: {{ $palette[$c % count($palette)] }};"></span>{{ $label }}</li>
                    @empty
                        <li class="text-gray-400">Aucune dépense enregistrée.</li>
                    @endforelse
                </ul>
            </div>

            <div class="{{ $card }}">
                <h3 class="text-sm font-semibold text-gray-900">Recettes et dépenses (Ar)</h3>
                <div class="mt-2 flex gap-4 text-xs text-gray-600">
                    <span class="flex items-center gap-2"><svg width="24" height="8" aria-hidden="true"><line x1="0" y1="4" x2="24" y2="4" stroke="#2563eb" stroke-width="2.5"/></svg>Recettes</span>
                    <span class="flex items-center gap-2"><svg width="24" height="8" aria-hidden="true"><line x1="0" y1="4" x2="24" y2="4" stroke="#b45309" stroke-width="2.5" stroke-dasharray="6 4"/></svg>Dépenses</span>
                </div>
                <svg viewBox="0 0 {{ $cw }} {{ $ch }}" class="mt-3 h-auto w-full" role="img" aria-labelledby="g1-titre g1-desc">
                    <title id="g1-titre">Recettes et dépenses par mois</title>
                    <desc id="g1-desc">Courbes des recettes et des dépenses des 12 derniers mois, en ariary. Maximum de l'axe : {{ $fmt($niceMax) }} Ar.</desc>
                    @foreach ([0, 0.5, 1] as $g)
                        <line x1="{{ $pl }}" x2="{{ $cw - $pr }}" y1="{{ round($py($niceMax * $g), 1) }}" y2="{{ round($py($niceMax * $g), 1) }}" stroke="#e5e7eb"/>
                        <text x="{{ $pl - 6 }}" y="{{ round($py($niceMax * $g), 1) + 3 }}" text-anchor="end" font-size="10" fill="#6b7280">{{ $short($niceMax * $g) }}</text>
                    @endforeach
                    @foreach ($months as $i => $m)
                        @if ($i % 2 === 0)
                            <text x="{{ round($px($i), 1) }}" y="{{ $ch - 8 }}" text-anchor="middle" font-size="10" fill="#6b7280">{{ $m['label'] }}</text>
                        @endif
                    @endforeach
                    <polyline points="{{ $line('incomes') }}" fill="none" stroke="#2563eb" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                    <polyline points="{{ $line('expenses') }}" fill="none" stroke="#b45309" stroke-width="2.5" stroke-dasharray="6 4" stroke-linejoin="round" stroke-linecap="round"/>
                    @foreach ($months as $i => $m)
                        <circle cx="{{ round($px($i), 1) }}" cy="{{ round($py($m['incomes']), 1) }}" r="3" fill="#2563eb"><title>{{ $m['label'] }} : recettes {{ $fmt($m['incomes']) }} Ar</title></circle>
                        <circle cx="{{ round($px($i), 1) }}" cy="{{ round($py($m['expenses']), 1) }}" r="3" fill="#b45309"><title>{{ $m['label'] }} : dépenses {{ $fmt($m['expenses']) }} Ar</title></circle>
                    @endforeach
                </svg>
            </div>
        </div>
    </section>

    {{-- Section 3 : campagnes --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" aria-labelledby="s3">
        <h2 id="s3" class="{{ $bandCss }}">Suivi des campagnes</h2>
        <div class="overflow-x-auto p-4 md:p-5">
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
    </section>

    {{-- Section 4 : stocks, activités, alertes --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" aria-labelledby="s4">
        <h2 id="s4" class="{{ $bandCss }}">Stocks, activités et alertes</h2>
        <div class="grid grid-cols-1 gap-4 p-4 md:p-5 xl:grid-cols-3">
            <div class="{{ $card }}">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">État des stocks</h3>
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

            <div class="{{ $card }}">
                <h3 class="text-sm font-semibold text-gray-900">Activités récentes</h3>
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
                <h3 class="text-sm font-semibold text-gray-900">Alertes</h3>
                <div class="mt-3 space-y-3">
                    @forelse ($alerts as $n)
                        <div role="alert" class="rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-800">{{ $n->data['message'] ?? 'Alerte' }}</div>
                    @empty
                        <p class="text-sm text-gray-400">Aucune alerte.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</x-app-shell>

<x-app-shell :title="$campaign->name" :breadcrumbs="[['Production', null], ['Campagnes', route('campaigns.index')], [$campaign->name, null]]">
    @php
        $field = 'mt-1 block w-full min-h-[44px] rounded-xl border-gray-300 focus:border-green-700 focus:ring-green-700';
        $btn = 'min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2';
        $statusLabels = ['en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];
        $statusStyles = ['en_cours' => 'bg-green-100 text-green-800', 'terminee' => 'bg-gray-100 text-gray-700', 'annulee' => 'bg-red-100 text-red-700'];
        $card = 'rounded-lg border border-gray-200 bg-white p-5';
        $band = 'border-b border-gray-200 bg-gray-50 px-5 py-3 text-xs font-semibold uppercase tracking-[0.12em] text-gray-600';
        $fmtQty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $tErr = $errors->getBag('treatment');
        $hErr = $errors->getBag('harvest');
        $running = $campaign->status === 'en_cours';
    @endphp

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold">{{ $campaign->name }}</h1>
            <p class="mt-1 text-gray-500">{{ $campaign->crop?->name }} · parcelle {{ $campaign->plot?->code }} ({{ $campaign->plot?->name }}) · du {{ $campaign->start_date->format('d/m/Y') }} au {{ $campaign->expected_end_date->format('d/m/Y') }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-sm font-medium {{ $statusStyles[$campaign->status] ?? 'bg-gray-100 text-gray-700' }}">{{ $statusLabels[$campaign->status] ?? $campaign->status }}</span>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    @if ($running)
        @if ($calendar['blocked'])
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 p-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-amber-800">Récolte interdite</p>
                <p class="mt-1 text-2xl font-bold text-amber-900">Jusqu'au {{ $calendar['available_from']->format('d/m/Y') }}</p>
                <p class="mt-1 text-sm text-amber-900">Encore {{ $calendar['days_left'] }} jour(s) avant la fin du délai avant récolte.</p>
            </div>
        @else
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-green-800">Récolte autorisée</p>
                <p class="mt-1 text-sm text-green-900">Aucun délai avant récolte en cours pour cette campagne.</p>
            </div>
        @endif

        @if ($calendar['conflict'])
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                Attention : la date de récolte autorisée ({{ $calendar['available_from']->format('d/m/Y') }}) est postérieure à la fin prévue de la campagne ({{ $campaign->expected_end_date->format('d/m/Y') }}). Prévoyez de prolonger la campagne.
            </div>
        @endif
    @endif

    {{-- Module personnel : calendrier de récolte sécurisée --}}
    <section class="overflow-hidden rounded-lg border border-gray-200 bg-white" aria-labelledby="cal-titre">
        <h2 id="cal-titre" class="{{ $band }}">Calendrier de récolte sécurisée</h2>
        <div class="space-y-6 p-4 md:p-5">
            @if (count($calendar['treatments']) === 0)
                <p class="text-sm text-gray-500">Aucun traitement enregistré : il n'y a pas de délai avant récolte à respecter.</p>
            @else
                <div>
                    <div class="flex justify-between text-xs text-gray-500">
                        <span>{{ $calendar['range_start']->format('d/m/Y') }}</span>
                        <span>{{ $calendar['range_end']->format('d/m/Y') }}</span>
                    </div>
                    <div class="mt-2 space-y-3" role="img" aria-label="Chronologie des traitements et des périodes d'interdiction de récolte">
                        @foreach ($calendar['treatments'] as $t)
                            <div class="grid grid-cols-[7rem_1fr] items-center gap-3 text-xs sm:grid-cols-[10rem_1fr]">
                                <span class="truncate">{{ $t['product'] }}</span>
                                <div class="relative h-6 rounded border border-gray-200 bg-gray-50">
                                    <div class="absolute inset-y-0 flex items-center justify-center overflow-hidden rounded bg-amber-300 text-[10px] font-medium text-amber-950" style="left: {{ $t['left_pct'] }}%; width: {{ $t['width_pct'] }}%;" title="Récolte interdite du {{ $t['applied_at']->format('d/m/Y') }} au {{ $t['safe_date']->format('d/m/Y') }}">{{ $t['dar'] }} j</div>
                                    <div class="absolute inset-y-0 w-0.5 bg-gray-400" style="left: {{ $calendar['end_pct'] }}%;" title="Fin prévue"></div>
                                    <div class="absolute -inset-y-1 w-0.5 bg-green-800" style="left: {{ $calendar['today_pct'] }}%;" title="Aujourd'hui"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-gray-600">
                        <li class="flex items-center gap-2"><span class="h-3 w-5 rounded bg-amber-300"></span>Période d'interdiction de récolte</li>
                        <li class="flex items-center gap-2"><span class="h-3 w-0.5 bg-green-800"></span>Aujourd'hui</li>
                        <li class="flex items-center gap-2"><span class="h-3 w-0.5 bg-gray-400"></span>Fin prévue</li>
                    </ul>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <caption class="sr-only">Délais avant récolte par traitement</caption>
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Produit</th>
                                <th scope="col" class="py-2 pr-4">Appliqué le</th>
                                <th scope="col" class="py-2 pr-4 text-right">Délai</th>
                                <th scope="col" class="py-2 pr-4">Récolte autorisée le</th>
                                <th scope="col" class="py-2">État</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($calendar['treatments'] as $t)
                                <tr>
                                    <th scope="row" class="py-2 pr-4 text-left font-medium">{{ $t['product'] }}</th>
                                    <td class="py-2 pr-4">{{ $t['applied_at']->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $t['dar'] }} j</td>
                                    <td class="py-2 pr-4">{{ $t['safe_date']->format('d/m/Y') }}</td>
                                    <td class="py-2">
                                        @if ($t['blocking'])
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-900">Encore {{ $t['days_left'] }} j</span>
                                        @else
                                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Terminé</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($running && count($calendar['deadlines']) > 0)
                <div class="overflow-x-auto">
                    <h3 class="text-sm font-semibold text-gray-900">Planificateur : dernier traitement possible pour récolter le {{ $campaign->expected_end_date->format('d/m/Y') }}</h3>
                    <table class="mt-2 min-w-full text-sm">
                        <caption class="sr-only">Date limite de traitement par produit pour une récolte à la fin prévue</caption>
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Produit</th>
                                <th scope="col" class="py-2 pr-4 text-right">Délai</th>
                                <th scope="col" class="py-2 pr-4">Dernier traitement le</th>
                                <th scope="col" class="py-2">État</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($calendar['deadlines'] as $d)
                                <tr>
                                    <th scope="row" class="py-2 pr-4 text-left font-medium">{{ $d['product'] }}</th>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $d['dar'] }} j</td>
                                    <td class="py-2 pr-4">{{ $d['last_date']->format('d/m/Y') }}</td>
                                    <td class="py-2">
                                        @if ($d['possible'])
                                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Possible</span>
                                        @else
                                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">Trop tard pour cette date</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- Saisie --}}
    @if ($running)
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="{{ $card }}" aria-labelledby="trait-titre">
                <h2 id="trait-titre" class="font-semibold">Enregistrer un traitement</h2>
                @if ($products->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">Aucun produit phytosanitaire en stock. Ajoutez-en depuis la page Stocks ou l'API.</p>
                @else
                    <form method="POST" action="{{ route('campaigns.treatments.store', $campaign) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="intrant_id" class="text-sm font-medium text-gray-700">Produit</label>
                            <select id="intrant_id" name="intrant_id" required class="{{ $field }}">
                                <option value="">Choisir...</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}" @selected((string) old('intrant_id') === (string) $p->id)>{{ $p->name }} ({{ $fmtQty($p->quantity) }} {{ $p->unit }} en stock, délai {{ $p->pre_harvest_days }} j)</option>
                                @endforeach
                            </select>
                            @if ($tErr->first('intrant_id')) <p class="mt-1 text-sm text-red-600" role="alert">{{ $tErr->first('intrant_id') }}</p> @endif
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="dose" class="text-sm font-medium text-gray-700">Dose</label>
                                <input id="dose" name="dose" type="number" step="0.01" min="0.01" required value="{{ old('dose') }}" class="{{ $field }}">
                            </div>
                            <div>
                                <label for="applied_at" class="text-sm font-medium text-gray-700">Date</label>
                                <input id="applied_at" name="applied_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('applied_at', now()->toDateString()) }}" class="{{ $field }}">
                            </div>
                        </div>
                        @if ($tErr->first('dose')) <p class="text-sm text-red-600" role="alert">{{ $tErr->first('dose') }}</p> @endif
                        @if ($tErr->first('applied_at')) <p class="text-sm text-red-600" role="alert">{{ $tErr->first('applied_at') }}</p> @endif
                        <button type="submit" class="{{ $btn }}">Enregistrer le traitement</button>
                    </form>
                @endif
            </section>

            <section class="{{ $card }}" aria-labelledby="rec-titre">
                <h2 id="rec-titre" class="font-semibold">Enregistrer une récolte</h2>
                <form method="POST" action="{{ route('campaigns.harvests.store', $campaign) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="quantity" class="text-sm font-medium text-gray-700">Quantité ({{ $campaign->crop?->unit ?? 'kg' }})</label>
                            <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" required value="{{ old('quantity') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="harvested_at" class="text-sm font-medium text-gray-700">Date</label>
                            <input id="harvested_at" name="harvested_at" type="date" required value="{{ old('harvested_at', now()->toDateString()) }}" class="{{ $field }}">
                        </div>
                    </div>
                    <div>
                        <label for="quality" class="text-sm font-medium text-gray-700">Qualité</label>
                        <select id="quality" name="quality" class="{{ $field }}">
                            @foreach (['A', 'B', 'C'] as $q)
                                <option value="{{ $q }}" @selected(old('quality', 'A') === $q)>{{ $q }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach (['quantity', 'harvested_at', 'quality'] as $f)
                        @if ($hErr->first($f)) <p class="text-sm text-red-600" role="alert">{{ $hErr->first($f) }}</p> @endif
                    @endforeach
                    <button type="submit" class="{{ $btn }}">Enregistrer la récolte</button>
                </form>
            </section>
        </div>
    @endif

    {{-- Historique --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="{{ $card }}">
            <h2 class="font-semibold">Traitements</h2>
            <ul class="mt-3 divide-y divide-gray-100">
                @forelse ($treatments as $t)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $t->intrant?->name }}</p>
                            <p class="text-xs text-gray-500">{{ $fmtQty($t->dose) }} {{ $t->intrant?->unit }} · par {{ $t->user?->name }}</p>
                        </div>
                        <p class="text-xs text-gray-600">{{ $t->applied_at->format('d/m/Y') }}</p>
                    </li>
                @empty
                    <li class="py-3 text-sm text-gray-400">Aucun traitement enregistré.</li>
                @endforelse
            </ul>
        </section>

        <section class="{{ $card }}">
            <h2 class="font-semibold">Récoltes</h2>
            <ul class="mt-3 divide-y divide-gray-100">
                @forelse ($harvests as $h)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <p class="text-sm font-medium tabular-nums">{{ $fmtQty($h->quantity) }} {{ $h->unit }} · qualité {{ $h->quality }}</p>
                            <p class="text-xs text-gray-500">par {{ $h->user?->name }}</p>
                        </div>
                        <p class="text-xs text-gray-600">{{ $h->harvested_at->format('d/m/Y') }}</p>
                    </li>
                @empty
                    <li class="py-3 text-sm text-gray-400">Aucune récolte enregistrée.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-app-shell>

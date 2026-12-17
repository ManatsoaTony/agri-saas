<x-app-shell title="Campagnes" :breadcrumbs="[['Production', null], ['Campagnes', null]]">
    @php
        $field = 'mt-1 block w-full min-h-[44px] rounded-xl border-gray-300 focus:border-green-700 focus:ring-green-700';
        $statusLabels = ['en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];
        $statusStyles = ['en_cours' => 'bg-green-100 text-green-800', 'terminee' => 'bg-gray-100 text-gray-700', 'annulee' => 'bg-red-100 text-red-700'];
        $btn = 'min-h-[44px] rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2';
    @endphp

    <header class="campaigns-hero relative isolate overflow-hidden rounded-2xl px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <div class="relative z-10">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/75">Production agricole</p>
            <h1 class="mt-2 text-3xl font-bold">Campagnes</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-white/90">{{ $campaigns->total() }} campagne(s) : suivez les traitements, les récoltes et le délai avant récolte.</p>
        </div>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="space-y-4 xl:col-span-2" aria-labelledby="liste-titre">
            <h2 id="liste-titre" class="sr-only">Liste des campagnes</h2>

            <form method="GET" action="{{ route('campaigns.index') }}" class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="search" class="text-sm font-medium text-gray-700">Rechercher</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Nom de la campagne" class="{{ $field }}">
                </div>
                <div>
                    <label for="status" class="text-sm font-medium text-gray-700">Statut</label>
                    <select id="status" name="status" class="{{ $field }}">
                        <option value="">Tous</option>
                        @foreach ($statusLabels as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="{{ $btn }} flex-1">Appliquer</button>
                    <a href="{{ route('campaigns.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-gray-200 px-3 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Réinitialiser</a>
                </div>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <caption class="sr-only">Liste des campagnes avec statut de récolte</caption>
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Campagne</th>
                            <th scope="col" class="px-4 py-3">Période</th>
                            <th scope="col" class="px-4 py-3">Statut</th>
                            <th scope="col" class="px-4 py-3">Récolte</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($rows as $row)
                            @php $c = $row['campaign']; $cal = $row['calendar']; @endphp
                            <tr>
                                <th scope="row" class="px-4 py-3 text-left font-medium">
                                    <a href="{{ route('campaigns.show', $c) }}" class="text-green-800 hover:underline">{{ $c->name }}</a>
                                    <span class="block text-xs font-normal text-gray-500">{{ $c->crop?->name }} · {{ $c->plot?->code }} {{ $c->plot?->name }}</span>
                                </th>
                                <td class="px-4 py-3 text-gray-600">{{ $c->start_date->format('d/m/Y') }}<br>au {{ $c->expected_end_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $statusStyles[$c->status] ?? 'bg-gray-100 text-gray-700' }}">{{ $statusLabels[$c->status] ?? $c->status }}</span></td>
                                <td class="px-4 py-3">
                                    @if ($c->status !== 'en_cours')
                                        <span class="text-gray-400">-</span>
                                    @elseif ($cal['blocked'])
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">Interdite jusqu'au {{ $cal['available_from']->format('d/m/Y') }}</span>
                                    @else
                                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Autorisée</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Aucune campagne ne correspond à votre recherche.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $campaigns->links() }}
        </section>

        <section class="self-start rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="new-titre">
            <div class="campaign-form-photo mb-4 h-28 rounded-xl" aria-hidden="true"></div>
            <h2 id="new-titre" class="font-semibold">Nouvelle campagne</h2>

            @can('create', App\Models\Campaign::class)
                <form method="POST" action="{{ route('campaigns.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="name" class="text-sm font-medium text-gray-700">Nom</label>
                        <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name') }}" class="{{ $field }}">
                        @error('name') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="plot_id" class="text-sm font-medium text-gray-700">Parcelle</label>
                        <select id="plot_id" name="plot_id" required class="{{ $field }}">
                            <option value="">Choisir...</option>
                            @foreach ($plots as $p)
                                <option value="{{ $p->id }}" @selected((string) old('plot_id') === (string) $p->id) @disabled(in_array($p->id, $busyPlotIds))>{{ $p->code }} · {{ $p->name }}@if (in_array($p->id, $busyPlotIds)) (occupée)@endif</option>
                            @endforeach
                        </select>
                        @error('plot_id') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="crop_id" class="text-sm font-medium text-gray-700">Culture</label>
                        <select id="crop_id" name="crop_id" required class="{{ $field }}">
                            <option value="">Choisir...</option>
                            @foreach ($crops as $cr)
                                <option value="{{ $cr->id }}" @selected((string) old('crop_id') === (string) $cr->id)>{{ $cr->name }}</option>
                            @endforeach
                        </select>
                        @error('crop_id') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="start_date" class="text-sm font-medium text-gray-700">Début</label>
                            <input id="start_date" name="start_date" type="date" required value="{{ old('start_date', now()->toDateString()) }}" class="{{ $field }}">
                            @error('start_date') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="expected_end_date" class="text-sm font-medium text-gray-700">Fin prévue</label>
                            <input id="expected_end_date" name="expected_end_date" type="date" required value="{{ old('expected_end_date') }}" class="{{ $field }}">
                            @error('expected_end_date') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <button type="submit" class="{{ $btn }} w-full">Créer la campagne</button>
                </form>
            @else
                <p class="mt-4 text-sm text-gray-500">Seul un responsable d'exploitation peut créer une campagne. Vous pouvez enregistrer des traitements et des récoltes depuis la page d'une campagne.</p>
            @endcan
        </section>
    </div>
</x-app-shell>

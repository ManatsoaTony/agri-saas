<x-app-shell title="Activités techniques" :breadcrumbs="[['Production', null], ['Activités', null]]">
    @php
        $field = 'mt-1 block w-full min-h-[44px] rounded-xl border-gray-300 focus:border-green-700 focus:ring-green-700';
        $types = [
            'semis' => 'Semis',
            'fertilisation' => 'Fertilisation',
            'irrigation' => 'Irrigation',
            'recolte' => 'Récolte',
            'traitement' => 'Traitement',
            'preparation' => 'Préparation du terrain',
            'entretien' => 'Entretien',
            'nettoyage' => 'Nettoyage',
            'pesée' => 'Pesée',
        ];
        $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
    @endphp

    <header class="rounded-2xl bg-gray-900 px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/70">Production</p>
        <h1 class="mt-2 text-3xl font-bold">Activités techniques</h1>
        <p class="mt-2 max-w-2xl text-sm text-white/85">{{ $activities->total() }} opération(s) enregistrée(s).</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="space-y-4 xl:col-span-2" aria-labelledby="liste-activites">
            <h2 id="liste-activites" class="sr-only">Liste des activités</h2>

            <form method="GET" action="{{ route('activities.index') }}" class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="search" class="text-sm font-medium text-gray-700">Rechercher</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Description" class="{{ $field }}">
                </div>
                <div>
                    <label for="type" class="text-sm font-medium text-gray-700">Type</label>
                    <select id="type" name="type" class="{{ $field }}">
                        <option value="">Tous</option>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="campaign_id" class="text-sm font-medium text-gray-700">Campagne</label>
                    <select id="campaign_id" name="campaign_id" class="{{ $field }}">
                        <option value="">Toutes</option>
                        @foreach ($campaigns as $campaign)
                            <option value="{{ $campaign->id }}" @selected((string) $filters['campaign_id'] === (string) $campaign->id)>{{ $campaign->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="user_id" class="text-sm font-medium text-gray-700">Utilisateur</label>
                    <select id="user_id" name="user_id" class="{{ $field }}">
                        <option value="">Tous</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) $filters['user_id'] === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_from" class="text-sm font-medium text-gray-700">Du</label>
                    <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="date_to" class="text-sm font-medium text-gray-700">Au</label>
                    <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="sort" class="text-sm font-medium text-gray-700">Trier par</label>
                    <select id="sort" name="sort" class="{{ $field }}">
                        <option value="date" @selected($filters['sort'] === 'date')>Date</option>
                        <option value="type" @selected($filters['sort'] === 'type')>Type</option>
                        <option value="cost" @selected($filters['sort'] === 'cost')>Coût</option>
                    </select>
                </div>
                <div>
                    <label for="dir" class="text-sm font-medium text-gray-700">Ordre</label>
                    <select id="dir" name="dir" class="{{ $field }}">
                        <option value="desc" @selected($filters['dir'] === 'desc')>Décroissant</option>
                        <option value="asc" @selected($filters['dir'] === 'asc')>Croissant</option>
                    </select>
                </div>
                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                    <button type="submit" class="min-h-[44px] flex-1 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Appliquer</button>
                    <a href="{{ route('activities.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-gray-200 px-4 text-sm font-medium text-gray-600">Réinitialiser</a>
                </div>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Date</th>
                            <th scope="col" class="px-4 py-3">Activité</th>
                            <th scope="col" class="px-4 py-3">Campagne</th>
                            <th scope="col" class="px-4 py-3">Responsable</th>
                            <th scope="col" class="px-4 py-3 text-right">Coût</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-4 py-3 text-gray-600">{{ $activity->date->format('d/m/Y') }}</td>
                                <th scope="row" class="px-4 py-3 text-left font-medium">
                                    {{ $types[$activity->type] ?? ucfirst($activity->type) }}
                                    @if ($activity->description)<span class="block text-xs font-normal text-gray-500">{{ $activity->description }}</span>@endif
                                </th>
                                <td class="px-4 py-3 text-gray-600">{{ $activity->campaign?->name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $activity->user?->name }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $fmt($activity->cost) }} Ar</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Aucune activité ne correspond à ces critères.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $activities->links() }}
        </section>

        <section class="self-start rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="creer-activite">
            <h2 id="creer-activite" class="font-semibold">Enregistrer une activité</h2>
            @can('create', App\Models\Activity::class)
                @if ($campaigns->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">Créez d'abord une campagne.</p>
                @else
                    <form method="POST" action="{{ route('activities.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="campaign_id_create" class="text-sm font-medium text-gray-700">Campagne</label>
                            <select id="campaign_id_create" name="campaign_id" required class="{{ $field }}">
                                <option value="">Choisir...</option>
                                @foreach ($campaigns as $campaign)
                                    <option value="{{ $campaign->id }}" @selected((string) old('campaign_id') === (string) $campaign->id)>{{ $campaign->name }}</option>
                                @endforeach
                            </select>
                            @error('campaign_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="type_create" class="text-sm font-medium text-gray-700">Type</label>
                            <select id="type_create" name="type" required class="{{ $field }}">
                                @foreach ($types as $key => $label)
                                    <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="date" class="text-sm font-medium text-gray-700">Date</label>
                            <input id="date" name="date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('date', now()->toDateString()) }}" class="{{ $field }}">
                            @error('date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="description" class="text-sm font-medium text-gray-700">Description</label>
                            <input id="description" name="description" type="text" maxlength="255" value="{{ old('description') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="cost" class="text-sm font-medium text-gray-700">Coût (Ar)</label>
                            <input id="cost" name="cost" type="number" step="0.01" min="0" required value="{{ old('cost', 0) }}" class="{{ $field }}">
                            @error('cost')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Enregistrer</button>
                    </form>
                @endif
            @else
                <p class="mt-4 text-sm text-gray-500">Vous n'avez pas l'autorisation d'enregistrer une activité.</p>
            @endcan
        </section>
    </div>
</x-app-shell>

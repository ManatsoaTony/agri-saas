<x-app-shell title="Stocks" :breadcrumbs="[['Ressources', null], ['Stocks', null]]">
    @php
        $categories = ['semence' => 'Semence', 'engrais' => 'Engrais', 'phytosanitaire' => 'Phytosanitaire', 'consommable' => 'Consommable'];
        $field = 'mt-1 block w-full min-h-[44px] rounded-xl border-gray-300 focus:border-green-700 focus:ring-green-700';
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
    @endphp

    <header class="stocks-hero overflow-hidden rounded-2xl px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/75">Ressources de l'exploitation</p>
        <h1 class="mt-2 text-3xl font-bold">Stocks d'intrants</h1>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-white/90">{{ $intrants->total() }} intrant(s) : suivez les niveaux et enregistrez les consommations.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <section class="space-y-4 xl:col-span-2" aria-labelledby="liste-titre">
            <h2 id="liste-titre" class="sr-only">Liste des intrants</h2>

            <form method="GET" action="{{ route('stocks.index') }}" class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2 lg:col-span-2">
                    <label for="search" class="text-sm font-medium text-gray-700">Rechercher</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Nom de l'intrant" class="{{ $field }}">
                </div>
                <div>
                    <label for="category" class="text-sm font-medium text-gray-700">Catégorie</label>
                    <select id="category" name="category" class="{{ $field }}">
                        <option value="">Toutes</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort" class="text-sm font-medium text-gray-700">Trier par</label>
                    <select id="sort" name="sort" class="{{ $field }}">
                        <option value="name" @selected($filters['sort'] === 'name')>Nom</option>
                        <option value="quantity" @selected($filters['sort'] === 'quantity')>Quantité</option>
                        <option value="category" @selected($filters['sort'] === 'category')>Catégorie</option>
                    </select>
                </div>
                <div>
                    <label for="dir" class="text-sm font-medium text-gray-700">Ordre</label>
                    <select id="dir" name="dir" class="{{ $field }}">
                        <option value="asc" @selected($filters['dir'] === 'asc')>Croissant</option>
                        <option value="desc" @selected($filters['dir'] === 'desc')>Décroissant</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="flex min-h-[44px] items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="critical" value="1" @checked($filters['critical']) class="h-5 w-5 rounded border-gray-300 text-green-800 focus:ring-green-700">
                        Stocks critiques seulement
                    </label>
                </div>
                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                    <button type="submit" class="min-h-[44px] flex-1 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Appliquer</button>
                    <a href="{{ route('stocks.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-gray-200 px-4 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Réinitialiser</a>
                </div>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Intrant</th>
                            <th scope="col" class="px-4 py-3">Catégorie</th>
                            <th scope="col" class="px-4 py-3 text-right">Quantité</th>
                            <th scope="col" class="px-4 py-3 text-right">Seuil</th>
                            <th scope="col" class="px-4 py-3 text-right">Délai avant récolte</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($intrants as $i)
                            <tr>
                                <th scope="row" class="px-4 py-3 text-left font-medium">{{ $i->name }}</th>
                                <td class="px-4 py-3 text-gray-600">{{ $categories[$i->category] ?? ucfirst($i->category) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <span class="{{ $i->isCritical() ? 'font-semibold text-red-600' : '' }}">{{ $fmt($i->quantity) }} {{ $i->unit }}</span>
                                    @if ($i->isCritical())
                                        <span class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">Critique</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-gray-600">{{ $fmt($i->min_threshold) }} {{ $i->unit }}</td>
                                <td class="px-4 py-3 text-right text-gray-600">{{ $i->pre_harvest_days > 0 ? $i->pre_harvest_days . ' j' : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Aucun intrant ne correspond à votre recherche.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $intrants->links() }}
        </section>

        <div class="space-y-6 self-start">
        <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="creer-titre">
            <h2 id="creer-titre" class="font-semibold">Créer un intrant</h2>
            @can('create', App\Models\Intrant::class)
                <form method="POST" action="{{ route('stocks.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div><label for="create_name" class="text-sm font-medium text-gray-700">Nom</label><input id="create_name" name="name" type="text" maxlength="120" required value="{{ old('name') }}" class="{{ $field }}"></div>
                    <div><label for="create_category" class="text-sm font-medium text-gray-700">Catégorie</label><select id="create_category" name="category" required class="{{ $field }}">@foreach ($categories as $key => $label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label for="create_unit" class="text-sm font-medium text-gray-700">Unité</label><input id="create_unit" name="unit" type="text" maxlength="10" required value="{{ old('unit', 'kg') }}" class="{{ $field }}"></div>
                        <div><label for="create_quantity" class="text-sm font-medium text-gray-700">Stock initial</label><input id="create_quantity" name="quantity" type="number" step="0.01" min="0" value="{{ old('quantity', 0) }}" class="{{ $field }}"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label for="create_threshold" class="text-sm font-medium text-gray-700">Seuil critique</label><input id="create_threshold" name="min_threshold" type="number" step="0.01" min="0" required value="{{ old('min_threshold', 0) }}" class="{{ $field }}"></div>
                        <div><label for="create_dar" class="text-sm font-medium text-gray-700">Délai récolte (j)</label><input id="create_dar" name="pre_harvest_days" type="number" min="0" max="365" value="{{ old('pre_harvest_days', 0) }}" class="{{ $field }}"></div>
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Ajouter l'intrant</button>
                </form>
            @else
                <p class="mt-4 text-sm text-gray-500">Seul un responsable ou un administrateur peut créer un intrant.</p>
            @endcan
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="ajust-titre">
            <h2 id="ajust-titre" class="font-semibold">Entrée ou ajustement de stock</h2>
            @can('create', App\Models\Intrant::class)
                @if ($allIntrants->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">Créez d'abord un intrant.</p>
                @else
                    <form method="POST" action="{{ route('stocks.adjust') }}" class="mt-4 space-y-4">
                        @csrf
                        <div><label for="adjust_intrant" class="text-sm font-medium text-gray-700">Intrant</label><select id="adjust_intrant" name="intrant_id" required class="{{ $field }}">@foreach ($allIntrants as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select></div>
                        <div><label for="adjust_type" class="text-sm font-medium text-gray-700">Type</label><select id="adjust_type" name="type" required class="{{ $field }}"><option value="entree">Entrée</option><option value="sortie">Sortie</option><option value="ajustement">Ajustement signé</option></select></div>
                        <div><label for="adjust_quantity" class="text-sm font-medium text-gray-700">Quantité</label><input id="adjust_quantity" name="quantity" type="number" step="0.01" required value="{{ old('quantity') }}" class="{{ $field }}"></div>
                        <div><label for="adjust_note" class="text-sm font-medium text-gray-700">Note</label><input id="adjust_note" name="note" type="text" maxlength="255" class="{{ $field }}"></div>
                        <button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Appliquer le mouvement</button>
                    </form>
                @endif
            @else
                <p class="mt-4 text-sm text-gray-500">Seul un responsable ou un administrateur peut ajuster les stocks.</p>
            @endcan
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="conso-titre">
            <h2 id="conso-titre" class="font-semibold">Enregistrer une consommation</h2>

            @if ($campaigns->isEmpty() || $allIntrants->isEmpty())
                <p class="mt-4 text-sm text-gray-500">Il faut au moins un intrant et une campagne en cours pour enregistrer une consommation.</p>
            @else
                <form method="POST" action="{{ route('stocks.consume') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="intrant_id" class="text-sm font-medium text-gray-700">Intrant</label>
                        <select id="intrant_id" name="intrant_id" required class="{{ $field }}">
                            <option value="">Choisir...</option>
                            @foreach ($allIntrants as $i)
                                <option value="{{ $i->id }}" @selected((string) old('intrant_id') === (string) $i->id)>{{ $i->name }} ({{ $fmt($i->quantity) }} {{ $i->unit }})</option>
                            @endforeach
                        </select>
                        @error('intrant_id') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="campaign_id" class="text-sm font-medium text-gray-700">Campagne</label>
                        <select id="campaign_id" name="campaign_id" required class="{{ $field }}">
                            <option value="">Choisir...</option>
                            @foreach ($campaigns as $c)
                                <option value="{{ $c->id }}" @selected((string) old('campaign_id') === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('campaign_id') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="quantity" class="text-sm font-medium text-gray-700">Quantité</label>
                        <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" required value="{{ old('quantity') }}" class="{{ $field }}">
                        @error('quantity') <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="note" class="text-sm font-medium text-gray-700">Note (facultative)</label>
                        <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}" class="{{ $field }}">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Enregistrer la consommation</button>
                </form>
            @endif
        </section>
        </div>
    </div>
</x-app-shell>

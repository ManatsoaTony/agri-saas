<x-app-shell title="Finances" :breadcrumbs="[['Ressources', null], ['Finances', null]]">
    @php
        $field = 'mt-1 block w-full min-h-[44px] rounded-xl border-gray-300 focus:border-green-700 focus:ring-green-700';
        $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
        $expenseCategories = ['intrants' => 'Intrants', 'main_oeuvre' => 'Main-d’œuvre', 'transport' => 'Transport', 'traitements' => 'Traitements', 'energie' => 'Énergie', 'alimentation' => 'Alimentation', 'autre' => 'Autre'];
    @endphp

    <header class="rounded-2xl bg-gray-900 px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/70">Gestion financière simplifiée</p>
        <h1 class="mt-2 text-3xl font-bold">Dépenses et recettes</h1>
        <p class="mt-2 text-sm text-white/85">Suivez les flux financiers et la marge par période ou campagne.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Synthèse financière">
        <div class="rounded-xl border border-gray-200 bg-white p-5"><p class="text-xs font-semibold uppercase text-gray-500">Dépenses</p><p class="mt-2 text-2xl font-semibold text-red-700">{{ $fmt($expenseTotal) }} Ar</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5"><p class="text-xs font-semibold uppercase text-gray-500">Recettes</p><p class="mt-2 text-2xl font-semibold text-green-700">{{ $fmt($incomeTotal) }} Ar</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5"><p class="text-xs font-semibold uppercase text-gray-500">Marge simplifiée</p><p class="mt-2 text-2xl font-semibold {{ $incomeTotal - $expenseTotal >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ $fmt($incomeTotal - $expenseTotal) }} Ar</p></div>
    </section>

    <form method="GET" action="{{ route('finance.index') }}" class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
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
            <label for="date_from" class="text-sm font-medium text-gray-700">Du</label>
            <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="{{ $field }}">
        </div>
        <div>
            <label for="date_to" class="text-sm font-medium text-gray-700">Au</label>
            <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="{{ $field }}">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="min-h-[44px] flex-1 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Filtrer</button>
            <a href="{{ route('finance.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-gray-200 px-4 text-sm font-medium text-gray-600">Réinitialiser</a>
        </div>
    </form>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="depenses-titre">
            <h2 id="depenses-titre" class="font-semibold">Dépenses</h2>
            @can('create', App\Models\Expense::class)
                <form method="POST" action="{{ route('finance.expenses.store') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @csrf
                    <div><label for="expense_category" class="text-sm font-medium text-gray-700">Catégorie</label><select id="expense_category" name="category" required class="{{ $field }}">@foreach ($expenseCategories as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label for="expense_amount" class="text-sm font-medium text-gray-700">Montant (Ar)</label><input id="expense_amount" name="amount" type="number" step="0.01" min="0.01" required class="{{ $field }}"></div>
                    <div><label for="expense_date" class="text-sm font-medium text-gray-700">Date</label><input id="expense_date" name="date" type="date" max="{{ now()->toDateString() }}" required value="{{ now()->toDateString() }}" class="{{ $field }}"></div>
                    <div><label for="expense_campaign" class="text-sm font-medium text-gray-700">Campagne</label><select id="expense_campaign" name="campaign_id" class="{{ $field }}"><option value="">Aucune</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select></div>
                    <div class="sm:col-span-2"><label for="expense_description" class="text-sm font-medium text-gray-700">Description</label><input id="expense_description" name="description" type="text" maxlength="255" class="{{ $field }}"></div>
                    <div class="sm:col-span-2"><button type="submit" class="min-h-[44px] w-full rounded-xl bg-red-800 px-4 text-sm font-semibold text-white">Ajouter la dépense</button></div>
                </form>
            @else
                <p class="mt-4 text-sm text-gray-500">Seuls les responsables peuvent enregistrer une dépense.</p>
            @endcan

            <div class="mt-5 overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Date</th><th class="py-2">Catégorie</th><th class="py-2 text-right">Montant</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse ($expenses as $expense)<tr><td class="py-3">{{ $expense->date->format('d/m/Y') }}</td><td class="py-3"><span class="font-medium">{{ $expenseCategories[$expense->category] ?? ucfirst($expense->category) }}</span><span class="block text-xs text-gray-500">{{ $expense->campaign?->name ?? $expense->description }}</span></td><td class="py-3 text-right font-semibold text-red-700">{{ $fmt($expense->amount) }} Ar</td></tr>@empty<tr><td colspan="3" class="py-6 text-center text-gray-400">Aucune dépense.</td></tr>@endforelse</tbody></table></div>
            {{ $expenses->links() }}
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="recettes-titre">
            <h2 id="recettes-titre" class="font-semibold">Recettes</h2>
            @can('create', App\Models\Income::class)
                <form method="POST" action="{{ route('finance.incomes.store') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @csrf
                    <div><label for="income_source" class="text-sm font-medium text-gray-700">Source</label><input id="income_source" name="source" type="text" maxlength="120" required class="{{ $field }}"></div>
                    <div><label for="income_amount" class="text-sm font-medium text-gray-700">Montant (Ar)</label><input id="income_amount" name="amount" type="number" step="0.01" min="0.01" required class="{{ $field }}"></div>
                    <div><label for="income_date" class="text-sm font-medium text-gray-700">Date</label><input id="income_date" name="date" type="date" max="{{ now()->toDateString() }}" required value="{{ now()->toDateString() }}" class="{{ $field }}"></div>
                    <div><label for="income_campaign" class="text-sm font-medium text-gray-700">Campagne</label><select id="income_campaign" name="campaign_id" class="{{ $field }}"><option value="">Aucune</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select></div>
                    <div class="sm:col-span-2"><label for="income_description" class="text-sm font-medium text-gray-700">Description</label><input id="income_description" name="description" type="text" maxlength="255" class="{{ $field }}"></div>
                    <div class="sm:col-span-2"><button type="submit" class="min-h-[44px] w-full rounded-xl bg-green-800 px-4 text-sm font-semibold text-white">Ajouter la recette</button></div>
                </form>
            @else
                <p class="mt-4 text-sm text-gray-500">Seuls les responsables peuvent enregistrer une recette.</p>
            @endcan

            <div class="mt-5 overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Date</th><th class="py-2">Source</th><th class="py-2 text-right">Montant</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse ($incomes as $income)<tr><td class="py-3">{{ $income->date->format('d/m/Y') }}</td><td class="py-3"><span class="font-medium">{{ $income->source }}</span><span class="block text-xs text-gray-500">{{ $income->campaign?->name ?? $income->description }}</span></td><td class="py-3 text-right font-semibold text-green-700">{{ $fmt($income->amount) }} Ar</td></tr>@empty<tr><td colspan="3" class="py-6 text-center text-gray-400">Aucune recette.</td></tr>@endforelse</tbody></table></div>
            {{ $incomes->links() }}
        </section>
    </div>
</x-app-shell>

<x-app-shell title="Administration" :breadcrumbs="[['Compte', null], ['Administration', null]]">
    @php
        $field = 'mt-1 block w-full min-h-[44px] rounded-xl border-gray-300 focus:border-green-700 focus:ring-green-700';
        $roles = ['admin' => 'Administrateur', 'manager' => 'Responsable', 'agent' => 'Agent'];
    @endphp

    <header class="rounded-2xl bg-gray-900 px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/70">Administration de l’exploitation</p>
        <h1 class="mt-2 text-3xl font-bold">{{ $farm->name }}</h1>
        <p class="mt-2 text-sm text-white/85">Comptes, rôles et unités de production.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="ferme-titre">
            <h2 id="ferme-titre" class="font-semibold">Informations de l’exploitation</h2>
            <form method="POST" action="{{ route('admin.farm.update') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @csrf
                @method('PATCH')
                <div class="sm:col-span-2"><label for="farm_name" class="text-sm font-medium text-gray-700">Nom</label><input id="farm_name" name="name" required value="{{ old('name', $farm->name) }}" class="{{ $field }}"></div>
                <div><label for="farm_location" class="text-sm font-medium text-gray-700">Localisation</label><input id="farm_location" name="location" required value="{{ old('location', $farm->location) }}" class="{{ $field }}"></div>
                <div><label for="farm_type" class="text-sm font-medium text-gray-700">Type</label><input id="farm_type" name="type" required value="{{ old('type', $farm->type) }}" class="{{ $field }}"></div>
                <div><label for="farm_area" class="text-sm font-medium text-gray-700">Superficie / capacité</label><input id="farm_area" name="area" type="number" step="0.01" min="0.01" required value="{{ old('area', $farm->area) }}" class="{{ $field }}"></div>
                <div><label for="farm_manager" class="text-sm font-medium text-gray-700">Responsable</label><input id="farm_manager" name="manager_name" value="{{ old('manager_name', $farm->manager_name) }}" class="{{ $field }}"></div>
                <div><label for="farm_status" class="text-sm font-medium text-gray-700">Statut</label><select id="farm_status" name="status" required class="{{ $field }}"><option value="active" @selected($farm->status === 'active')>Active</option><option value="inactive" @selected($farm->status === 'inactive')>Inactive</option></select></div>
                <div class="flex items-end"><button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Mettre à jour</button></div>
            </form>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="parcelle-titre">
            <h2 id="parcelle-titre" class="font-semibold">Nouvelle unité de production</h2>
            <form method="POST" action="{{ route('admin.plots.store') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @csrf
                <div><label for="plot_code" class="text-sm font-medium text-gray-700">Code</label><input id="plot_code" name="code" maxlength="30" required value="{{ old('code') }}" class="{{ $field }}"></div>
                <div><label for="plot_name" class="text-sm font-medium text-gray-700">Nom</label><input id="plot_name" name="name" maxlength="120" required value="{{ old('name') }}" class="{{ $field }}"></div>
                <div><label for="plot_area" class="text-sm font-medium text-gray-700">Superficie / capacité</label><input id="plot_area" name="area" type="number" step="0.01" min="0.01" required value="{{ old('area') }}" class="{{ $field }}"></div>
                <div><label for="plot_location" class="text-sm font-medium text-gray-700">Localisation</label><input id="plot_location" name="location" maxlength="255" value="{{ old('location') }}" class="{{ $field }}"></div>
                <div><label for="plot_type" class="text-sm font-medium text-gray-700">Type</label><input id="plot_type" name="type" maxlength="80" required value="{{ old('type', 'plein champ') }}" class="{{ $field }}"></div>
                <div><label for="plot_status" class="text-sm font-medium text-gray-700">Statut</label><select id="plot_status" name="status" required class="{{ $field }}"><option value="disponible">Disponible</option><option value="occupee">Occupée</option><option value="maintenance">Maintenance</option></select></div>
                <div class="sm:col-span-2"><button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Ajouter l’unité</button></div>
            </form>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="utilisateurs-titre">
            <h2 id="utilisateurs-titre" class="font-semibold">Utilisateurs</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @csrf
                <div><label for="user_name" class="text-sm font-medium text-gray-700">Nom</label><input id="user_name" name="name" required value="{{ old('name') }}" class="{{ $field }}"></div>
                <div><label for="user_email" class="text-sm font-medium text-gray-700">Email</label><input id="user_email" name="email" type="email" required value="{{ old('email') }}" class="{{ $field }}"></div>
                <div><label for="user_role" class="text-sm font-medium text-gray-700">Rôle</label><select id="user_role" name="role" required class="{{ $field }}">@foreach ($roles as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
                <div><label for="user_password" class="text-sm font-medium text-gray-700">Mot de passe</label><input id="user_password" name="password" type="password" required class="{{ $field }}"></div>
                <div><label for="user_password_confirmation" class="text-sm font-medium text-gray-700">Confirmation</label><input id="user_password_confirmation" name="password_confirmation" type="password" required class="{{ $field }}"></div>
                <div class="flex items-end"><button type="submit" class="min-h-[44px] w-full rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Créer</button></div>
            </form>

            <div class="mt-5 overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Nom</th><th class="py-2">Email</th><th class="py-2">Rôle</th></tr></thead><tbody class="divide-y divide-gray-100">@foreach ($users as $user)<tr><td class="py-3 font-medium">{{ $user->name }}</td><td class="py-3 text-gray-600">{{ $user->email }}</td><td class="py-3">@if ($user->id === auth()->id())<span class="inline-flex rounded-lg bg-green-50 px-3 py-2 text-sm font-medium text-green-800">{{ $roles[$user->role] ?? $user->role }} · vous</span>@else<form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex gap-2">@csrf @method('PATCH')<select name="role" class="min-h-[40px] rounded-lg border-gray-300 text-sm">@foreach ($roles as $key => $label)<option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>@endforeach</select><button type="submit" class="rounded-lg border border-gray-300 px-3 text-sm">OK</button></form>@endif</td></tr>@endforeach</tbody></table></div>
            {{ $users->links('pagination::tailwind') }}
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="parcelles-titre">
            <h2 id="parcelles-titre" class="font-semibold">Unités de production</h2>
            <div class="mt-4 overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Code</th><th class="py-2">Nom</th><th class="py-2 text-right">Surface</th><th class="py-2">Statut</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse ($plots as $plot)<tr><td class="py-3 font-medium">{{ $plot->code }}</td><td class="py-3">{{ $plot->name }}</td><td class="py-3 text-right">{{ number_format((float) $plot->area, 2, ',', ' ') }}</td><td class="py-3">{{ ucfirst($plot->status) }}</td></tr>@empty<tr><td colspan="4" class="py-6 text-center text-gray-400">Aucune unité.</td></tr>@endforelse</tbody></table></div>
            {{ $plots->links('pagination::tailwind') }}
        </section>
    </div>
</x-app-shell>

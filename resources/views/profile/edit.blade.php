<x-app-shell title="Mon profil" :breadcrumbs="[['Compte', null], ['Mon profil', null]]">
    <header class="flex flex-wrap items-center justify-between gap-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gray-500">Paramètres du compte</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-gray-900">Mon profil</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-600">Gérez vos informations personnelles, votre mot de passe et la sécurité de votre compte.</p>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 text-sm font-semibold text-gray-700 ring-1 ring-gray-200" aria-hidden="true">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
            </span>
            <div>
                <p class="text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</p>
                <p class="text-xs text-gray-500">{{ auth()->user()->email }}</p>
            </div>
        </div>
    </header>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-7">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-7">
            @include('profile.partials.update-password-form')
        </section>

        <section class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm sm:p-7 xl:col-span-2">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-shell>

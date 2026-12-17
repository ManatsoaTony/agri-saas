<x-auth-shell title="Connexion">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Connexion</h1>
        <p class="mt-2 text-gray-500">Accédez à la gestion de votre exploitation.</p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Adresse e-mail</label>
            <div class="relative mt-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                       class="block min-h-[48px] w-full rounded-xl pl-11 shadow-sm focus:border-green-700 focus:ring-green-700 {{ $errors->has('email') ? 'border-red-500' : 'border-gray-300' }}">
            </div>
            @error('email')
                <p id="email-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">Mot de passe</label>
            <div class="relative mt-1" x-data="{ show: false }">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <input id="password" name="password" type="password" x-bind:type="show ? 'text' : 'password'" required autocomplete="current-password"
                       class="block min-h-[48px] w-full rounded-xl border-gray-300 pl-11 pr-28 shadow-sm focus:border-green-700 focus:ring-green-700">
                <button type="button" x-on:click="show = !show" x-bind:aria-pressed="show.toString()"
                        class="absolute inset-y-1 right-1 rounded-lg px-4 text-sm font-medium text-green-800 hover:bg-green-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-700">
                    <span x-text="show ? 'Masquer' : 'Afficher'">Afficher</span>
                </button>
            </div>
        </div>

        <label class="flex min-h-[44px] items-center gap-3 text-sm text-gray-700">
            <input type="checkbox" name="remember" class="h-5 w-5 rounded border-gray-300 text-green-800 focus:ring-green-700">
            Rester connecté
        </label>

        <button type="submit"
                class="min-h-[48px] w-full rounded-xl bg-green-800 px-4 text-base font-semibold text-white transition hover:bg-green-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-700 focus-visible:ring-offset-2">
            Se connecter
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500">Pas encore de compte ? Contactez l'administrateur de votre exploitation.</p>

    @if (app()->environment('local'))
        <details class="mt-8 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600">
            <summary class="cursor-pointer font-medium text-gray-700">Comptes de démonstration</summary>
            <ul class="mt-3 space-y-1">
                <li><span class="font-medium">manager@a.test</span> : responsable, ferme A</li>
                <li><span class="font-medium">agent@a.test</span> : agent, ferme A</li>
                <li><span class="font-medium">admin@a.test</span> : administrateur, ferme A</li>
                <li><span class="font-medium">manager@b.test</span> : responsable, ferme B</li>
            </ul>
            <p class="mt-3">Mot de passe : <span class="font-medium">password</span></p>
        </details>
    @endif
</x-auth-shell>

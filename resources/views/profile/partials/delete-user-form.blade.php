<section class="space-y-6">
    <header>
        <h2 class="text-lg font-semibold text-gray-900">Supprimer le compte</h2>

        <p class="mt-1 max-w-3xl text-sm leading-relaxed text-gray-600">La suppression du compte est définitive. Les données liées à votre compte seront supprimées et cette action ne pourra pas être annulée.</p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Supprimer mon compte</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold text-gray-900">Confirmer la suppression du compte</h2>

            <p class="mt-1 text-sm leading-relaxed text-gray-600">Saisissez votre mot de passe pour confirmer cette action définitive.</p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block min-h-[44px] w-full rounded-xl sm:w-3/4"
                    placeholder="Mot de passe"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Annuler
                </x-secondary-button>

                <x-danger-button>
                    Confirmer la suppression
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>

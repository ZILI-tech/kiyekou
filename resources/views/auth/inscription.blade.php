<x-layouts.public :titre="__('Compte client')" actif="compte" :recherche="false">
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold">{{ __('Créer un compte client') }}</h1>
        <p class="mt-1 text-cendre">{{ __('Vos coordonnées seront pré-remplies à chaque commande et vous retrouverez toutes vos commandes.') }}</p>

        <form method="post" action="{{ route('inscription.envoyer') }}" class="mt-6 grid gap-4">
            @csrf
            <x-champ nom="nom" :libelle="__('Nom')" requis maxlength="60" autocomplete="family-name" />
            <x-champ nom="prenoms" :libelle="__('Prénoms')" maxlength="80" autocomplete="given-name" />
            <x-champ nom="telephone" :libelle="__('Téléphone')" type="tel" requis inputmode="tel" autocomplete="tel" placeholder="90 12 34 56" />
            <x-champ nom="code" :libelle="__('Code secret (6 chiffres)')" type="password" requis inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" />
            <x-champ nom="code_confirmation" :libelle="__('Le même code, encore une fois')" type="password" requis inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" />
            <button class="btn btn-primaire w-full">{{ __('Créer mon compte') }}</button>
        </form>

        <p class="mt-4 text-cendre">{{ __('Déjà un compte ?') }} <a class="lien" href="{{ route('connexion') }}">{{ __('Se connecter') }}</a></p>
    </div>
</x-layouts.public>

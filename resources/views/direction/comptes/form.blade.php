<x-layouts.direction titre="Nouveau compte" actif="comptes">
    <a href="{{ route('direction.comptes.index') }}" class="lien text-sm">Retour aux comptes</a>
    <form method="post" action="{{ route('direction.comptes.store') }}" class="surface mt-4 grid max-w-xl gap-4 p-5">
        @csrf
        <fieldset>
            <legend class="etiquette">Rôle</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                <label class="case"><input type="radio" name="role" value="agent" @checked(old('role', 'agent') === 'agent')> Agent recenseur</label>
                <label class="case"><input type="radio" name="role" value="direction" @checked(old('role') === 'direction')> Direction du marché</label>
                <label class="case"><input type="radio" name="role" value="livreur" @checked(old('role') === 'livreur')> Livreur</label>
            </div>
            <p class="aide mt-1">Un agent inscrit et corrige les fiches des marchands. Un livreur prend les livraisons à domicile et les apporte aux clients. La direction a accès à tout.</p>
        </fieldset>
        <x-champ nom="nom" libelle="Nom" requis maxlength="60" />
        <x-champ nom="prenoms" libelle="Prénoms" maxlength="80" />
        <x-champ nom="telephone" libelle="Téléphone" type="tel" requis inputmode="tel" placeholder="90 12 34 56" aide="Il servira d'identifiant de connexion. Un code secret sera créé et affiché une seule fois." />
        <div><button class="btn btn-primaire">Créer le compte</button></div>
    </form>
</x-layouts.direction>

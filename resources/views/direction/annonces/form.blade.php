@php($existe = $annonce->exists)
<x-layouts.direction :titre="$existe ? 'Modifier l\'annonce' : 'Nouvelle annonce'" actif="annonces">
    <form method="post" action="{{ $existe ? route('direction.annonces.update', $annonce) : route('direction.annonces.store') }}" class="surface grid max-w-2xl gap-5 p-5">
        @csrf
        @if ($existe) @method('PUT') @endif

        <fieldset>
            <legend class="etiquette">Type d'annonce</legend>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach (\App\Models\Annonce::TYPES as $cle => $libelle)
                    <label class="case">
                        <input type="radio" name="type" value="{{ $cle }}" @checked(old('type', $annonce->type) === $cle)>
                        {{ $libelle }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <x-champ nom="titre" libelle="Titre" :valeur="$annonce->titre" requis maxlength="120" placeholder="Marché fermé le 25 décembre" />
        <x-champ nom="texte" libelle="Texte" type="textarea" :valeur="$annonce->texte" requis maxlength="2000" rows="4"
            placeholder="Le marché sera fermé toute la journée pour Noël. Réouverture le 26 décembre à 6 h." />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-champ nom="debut_le" libelle="Affichée à partir du" type="date" :valeur="$annonce->debut_le?->toDateString()" requis />
            <x-champ nom="fin_le" libelle="Jusqu'au" type="date" :valeur="$annonce->fin_le?->toDateString()" aide="Vide : l'annonce reste jusqu'à ce que vous la retiriez." />
        </div>

        <div>
            <label for="zone_id" class="etiquette">Marchands visés</label>
            <select id="zone_id" name="zone_id" class="champ">
                <option value="">Tous les marchands du marché</option>
                @foreach ($zones as $zone)
                    <option value="{{ $zone->id }}" @selected((int) old('zone_id', $annonce->zone_id) === $zone->id)>Zone {{ $zone->nom }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid gap-2">
            <label class="case">
                <input type="checkbox" name="publique" value="1" @checked(old('publique', $annonce->publique))>
                <span>Afficher aussi aux clients sur l'accueil <span class="block text-sm text-cendre">Pour une fermeture ou un changement d'horaires.</span></span>
            </label>
            @if (! $existe)
                <label class="case">
                    <input type="checkbox" name="par_sms" value="1" @checked(old('par_sms'))>
                    <span>Envoyer aussi par SMS <span class="block text-sm text-cendre">Un SMS par marchand visé, le jour où l'annonce commence. Dans le journal des SMS tant qu'aucun fournisseur n'est branché.</span></span>
                </label>
            @elseif ($annonce->par_sms)
                <p class="text-sm text-cendre">Cette annonce part aussi par SMS. La modifier ne renvoie pas de SMS.</p>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            <button class="btn btn-mais">{{ $existe ? 'Enregistrer' : 'Publier l\'annonce' }}</button>
            <a href="{{ route('direction.annonces.index') }}" class="btn btn-contour">Annuler</a>
        </div>
    </form>
</x-layouts.direction>

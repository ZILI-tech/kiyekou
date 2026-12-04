@php
    $existe = $plat->exists;
    $lignesFormulaire = collect(old('ingredients', $lignes->all()))->values()->map(fn ($l) => [
        'libelle' => (string) ($l['libelle'] ?? ''),
        'mot_cle' => (string) ($l['mot_cle'] ?? ''),
        'essentiel' => (bool) ($l['essentiel'] ?? false),
        'part' => (int) ($l['part'] ?? 0),
        'quantite_min' => (float) ($l['quantite_min'] ?? 1),
    ]);
@endphp
<x-layouts.direction :titre="$existe ? $plat->nom : 'Nouvelle fiche plat'" actif="plats">
    <a href="{{ route('direction.plats.index') }}" class="lien text-sm">Retour aux fiches plats</a>

    <div class="mt-3 grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <form method="post" action="{{ $existe ? route('direction.plats.update', $plat) : route('direction.plats.store') }}" class="grid content-start gap-5"
            x-data="fichePlat(@js($lignesFormulaire), @js($errors->any() ? [] : $offres))">
            @csrf
            @if ($existe) @method('PUT') @endif

            <section class="surface grid gap-4 p-5">
                <h2 class="text-lg font-bold">Le plat</h2>
                <div class="grid gap-4 sm:grid-cols-[1fr_8rem]">
                    <x-champ nom="nom" libelle="Nom du plat" :valeur="$plat->nom" requis maxlength="80" placeholder="Riz sauce tomate" />
                    <x-champ nom="pictogramme" libelle="Pictogramme" :valeur="$plat->pictogramme" maxlength="16" placeholder="🍚" />
                </div>
                <x-champ nom="description" libelle="Description" :valeur="$plat->description" maxlength="200" />
                <x-champ nom="mots_cles" libelle="Mots qui mènent à ce plat" :valeur="$plat->mots_cles" maxlength="200" placeholder="riz, riz sauce, riz tomate"
                    aide="Séparés par des virgules. Un client qui tape l'un de ces mots dans l'assistant arrive sur ce plat." />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-champ nom="personnes" libelle="Nombre de personnes" type="number" :valeur="$plat->personnes ?? 4" requis min="1" max="50"
                        aide="Les minimums des ingrédients valent pour ce nombre de personnes ; l'assistant les ajuste au nombre choisi par le client." />
                    <x-champ nom="ordre" libelle="Ordre d'affichage" type="number" :valeur="$plat->ordre" min="0" max="999" />
                </div>
            </section>

            <section class="surface p-5" aria-labelledby="titre-ingredients">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="titre-ingredients" class="text-lg font-bold">Ingrédients</h2>
                    <p class="text-sm" :class="totalParts === 100 ? 'text-feuille' : 'text-cendre'">
                        Total des parts : <span class="font-semibold" x-text="totalParts + ' %'"></span>
                        <span x-show="totalParts !== 100">(100 % conseillé ; les parts sont ramenées à 100 %)</span>
                    </p>
                </div>
                <p class="mt-1 text-sm text-cendre">Le mot-clé est cherché au début des mots des marchandises, synonymes compris : « cube » trouve « Cube d'assaisonnement ». La quantité minimale est comptée dans l'unité de la marchandise retenue (1 bol, 2 cubes).</p>
                @error('ingredients')<p class="erreur">{{ $message }}</p>@enderror

                <ol class="mt-4 grid gap-3">
                    <template x-for="(ligne, index) in lignes" :key="ligne.cle">
                        <li class="rounded-xl border border-trait p-3">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="etiquette text-sm" :for="'ing-libelle-' + index">Ingrédient</label>
                                    <input class="champ" :id="'ing-libelle-' + index" :name="'ingredients[' + index + '][libelle]'" x-model="ligne.libelle" maxlength="60" required placeholder="Huile">
                                </div>
                                <div>
                                    <label class="etiquette text-sm" :for="'ing-mot-' + index">Mot-clé</label>
                                    <input class="champ" :id="'ing-mot-' + index" :name="'ingredients[' + index + '][mot_cle]'" x-model="ligne.mot_cle" maxlength="60" required placeholder="huile">
                                </div>
                            </div>
                            <div class="mt-3 grid grid-cols-2 items-end gap-3 sm:grid-cols-[7rem_7rem_1fr]">
                                <div>
                                    <label class="etiquette text-sm" :for="'ing-part-' + index">Part (%)</label>
                                    <input class="champ" type="number" min="0" max="100" step="1" :id="'ing-part-' + index" :name="'ingredients[' + index + '][part]'" x-model.number="ligne.part" required>
                                </div>
                                <div>
                                    <label class="etiquette text-sm" :for="'ing-min-' + index">Minimum</label>
                                    <input class="champ" type="number" min="0.1" max="100" step="any" :id="'ing-min-' + index" :name="'ingredients[' + index + '][quantite_min]'" x-model.number="ligne.quantite_min" required>
                                </div>
                                <div class="col-span-2 flex flex-wrap items-center gap-x-3 gap-y-1 sm:col-span-1">
                                    <label class="case min-h-10 py-1.5 text-sm">
                                        <input type="checkbox" value="1" :name="'ingredients[' + index + '][essentiel]'" x-model="ligne.essentiel">
                                        Essentiel
                                    </label>
                                    <span class="text-sm text-cendre" x-text="ligne.essentiel ? 'Toujours dans le panier' : 'Ajouté s\'il reste de l\'argent'"></span>
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                                <span class="text-sm" x-show="ligne.offre && ligne.mot_cle === ligne.motInitial" x-cloak
                                    :class="ligne.offre && ligne.offre.nombre === 0 ? 'font-semibold text-piment' : 'text-cendre'"
                                    x-text="ligne.offre ? (ligne.offre.nombre === 0 ? 'Aucune offre à prix à jour au marché' : ligne.offre.nombre + ' offre' + (ligne.offre.nombre > 1 ? 's' : '') + ' au marché, dès ' + fcfa(ligne.offre.prix_min)) : ''"></span>
                                <span class="ml-auto flex gap-1">
                                    <button type="button" class="btn btn-contour btn-sm px-2.5" @click="monter(index)" :disabled="index === 0" :aria-label="'Monter ' + (ligne.libelle || 'cet ingrédient')">↑</button>
                                    <button type="button" class="btn btn-contour btn-sm px-2.5" @click="descendre(index)" :disabled="index === lignes.length - 1" :aria-label="'Descendre ' + (ligne.libelle || 'cet ingrédient')">↓</button>
                                    <button type="button" class="btn btn-piment btn-sm" @click="retirer(index)" :disabled="lignes.length === 1">Retirer</button>
                                </span>
                            </div>
                        </li>
                    </template>
                </ol>
                <button type="button" class="btn btn-contour mt-3" @click="ajouter()"><x-icone nom="plus" :taille="18" /> Ajouter un ingrédient</button>
                @if ($errors->has('ingredients.*'))
                    <p class="erreur">{{ collect($errors->get('ingredients.*'))->flatten()->first() }}</p>
                @endif
            </section>

            <div><button class="btn btn-primaire">{{ $existe ? 'Enregistrer la fiche' : 'Ajouter la fiche' }}</button></div>
        </form>

        @if ($existe)
            <aside class="grid content-start gap-4">
                <section class="surface p-5" aria-labelledby="titre-essai">
                    <h2 id="titre-essai" class="text-lg font-bold">Essai aux prix du jour</h2>
                    <form method="get" class="mt-2 flex items-end gap-2">
                        <div class="flex-1">
                            <label for="budget-essai" class="etiquette text-sm">Budget (F)</label>
                            <input id="budget-essai" name="budget" type="number" min="100" step="25" value="{{ $budgetEssai }}" class="champ">
                        </div>
                        <button class="btn btn-contour">Essayer</button>
                    </form>

                    @if (! $essai->suffisant)
                        <p class="mt-3 rounded-xl bg-piment-pale p-3 text-sm">Ce budget ne couvre pas l'essentiel : il faut au moins <strong>{{ fcfa($essai->budgetMinimum) }}</strong>.</p>
                    @else
                        <p class="mt-3 text-sm">Total <strong class="prix text-base">{{ fcfa($essai->total()) }}</strong>, il reste {{ fcfa($essai->reste()) }}, chez {{ $essai->nombreMarchands() }} marchand{{ $essai->nombreMarchands() > 1 ? 's' : '' }}.</p>
                    @endif
                    <ul class="mt-3 divide-y divide-trait text-sm">
                        @foreach ($essai->lignes as $ligne)
                            <li @class(['py-2', 'text-cendre' => ! $ligne->retenue])>
                                <span class="flex justify-between gap-2">
                                    <span class="font-medium">{{ $ligne->libelle }}</span>
                                    <span class="prix">{{ $ligne->retenue ? fcfa($ligne->montant()) : 'non retenu' }}</span>
                                </span>
                                <span class="block text-cendre">{{ qte_unite($ligne->quantite, $ligne->choix->unite->nom) }}, {{ $ligne->choix->designation }}, {{ $ligne->choix->marchand->nom_commercial }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($essai->manquants !== [])
                        <p class="mt-3 rounded-xl bg-voile p-3 text-sm"><span class="font-semibold">Introuvables :</span> {{ collect($essai->manquants)->pluck('libelle')->map(fn ($l) => mb_strtolower($l))->implode(', ') }}.</p>
                    @endif
                    <a href="{{ route('assistant', ['budget' => $budgetEssai, 'plat' => $plat->slug]) }}" class="lien mt-3 inline-block text-sm" target="_blank">Voir comme un client</a>
                </section>

                <section class="surface p-5">
                    <h2 class="font-semibold">Retirer cette fiche</h2>
                    <p class="mt-1 text-sm text-cendre">Désactivée, elle n'est plus proposée mais reste modifiable. Supprimée, elle disparaît ; les paniers déjà commandés ne changent pas.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form method="post" action="{{ route('direction.plats.basculer', $plat) }}">
                            @csrf
                            <button class="btn btn-contour btn-sm">{{ $plat->actif ? 'Désactiver' : 'Réactiver' }}</button>
                        </form>
                        <form method="post" action="{{ route('direction.plats.destroy', $plat) }}" data-confirmer="Supprimer la fiche « {{ $plat->nom }} » ?">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-piment btn-sm">Supprimer</button>
                        </form>
                    </div>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.direction>

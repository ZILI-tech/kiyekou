@php
    $anciens = old('articles', []);
    $config = [
        'prix' => $articles->mapWithKeys(fn ($a) => [$a->id => $a->prix]),
        'quantites' => $articles->mapWithKeys(fn ($a) => [
            $a->id => (float) ($anciens[$a->id] ?? ($preselection === $a->id ? 1 : 0)),
        ]),
        'libres' => collect(old('libres', $libre !== '' ? [['designation' => $libre, 'quantite' => 1, 'unite' => '']] : []))
            ->map(fn ($l) => ['designation' => (string) ($l['designation'] ?? ''), 'quantite' => $l['quantite'] ?? 1, 'unite' => (string) ($l['unite'] ?? '')])
            ->values(),
    ];
    // Le texte français est envoyé et gardé avec la commande ; chacun le lit ensuite dans sa langue.
    $heures = [a_traduire('Dès que possible'), a_traduire('Dans la matinée'), a_traduire('Vers midi'), a_traduire("Dans l'après-midi"), a_traduire('En fin de journée'), a_traduire('Demain matin')];
@endphp
<x-layouts.public :titre="__('Commander chez :nom', ['nom' => $marchand->nom_commercial])" :retour="route('vitrine', $marchand)" :recherche="false">
    <h1 class="text-[1.75rem] font-bold">{{ __('Commander chez :nom', ['nom' => $marchand->nom_commercial]) }}</h1>
    <p class="text-cendre">{{ $marchand->emplacement() }}@if ($marchand->repere), {{ $marchand->repere }}@endif</p>
    @if (! empty($marchand->jours_presence) && ! $marchand->estPresentAujourdhui())
        <p class="mt-2 rounded-xl bg-mais-pale px-4 py-3">{{ __(':nom n\'est pas au marché aujourd\'hui (présence : :jours). Votre commande sera préparée à son retour.', ['nom' => $marchand->nom_commercial, 'jours' => mb_strtolower($marchand->joursLisibles())]) }}</p>
    @endif
    @if ($panier > 0)
        <p class="mt-2 rounded-xl bg-voile px-4 py-3">
            {{ trans_choice('Votre panier contient déjà :n article.|Votre panier contient déjà :n articles.', $panier, ['n' => $panier]) }}
            {{ __('Mettez aussi ceux-ci dans le panier pour tout commander en une fois.') }} <a class="lien" href="{{ route('panier') }}">{{ __('Voir le panier') }}</a>
        </p>
    @endif

    <form method="post" action="{{ route('commande.enregistrer', $marchand) }}" x-data="commande(@js($config))" class="mt-5 pb-28">
        @csrf

        @if ($articles->isNotEmpty())
            <section aria-labelledby="titre-vitrine">
                <h2 id="titre-vitrine" class="text-lg font-bold">{{ __('Marchandises affichées') }}</h2>
                <p class="text-sm text-cendre">{{ __('Choisissez les quantités. Le paiement se fait au retrait, chez le marchand.') }}</p>
                <ul class="surface mt-3 divide-y divide-trait">
                    @foreach ($articles as $article)
                        <li class="flex items-center gap-3 px-4 py-3" :class="quantites[{{ $article->id }}] > 0 && 'bg-mais-pale'">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium leading-snug">{{ $article->designation }}</p>
                                <p class="text-sm text-cendre"><span class="prix text-base text-encre">{{ fcfa($article->prix) }}</span> {{ __('le :unite', ['unite' => $article->unite->nom]) }}</p>
                                @if ($article->prixAConfirmer())
                                    <span class="badge badge-mais">{{ __('Prix à confirmer') }}</span>
                                @endif
                            </div>
                            <div class="flex flex-none items-center gap-1">
                                <button type="button" class="btn btn-contour h-11 w-11 p-0" @click="moins({{ $article->id }})" aria-label="{{ __('Retirer un :unite de :designation', ['unite' => $article->unite->nom, 'designation' => $article->designation]) }}"><x-icone nom="moins" /></button>
                                <label class="sr-only" for="qte-{{ $article->id }}">{{ __('Quantité de :designation (:unite)', ['designation' => $article->designation, 'unite' => $article->unite->nom]) }}</label>
                                <input id="qte-{{ $article->id }}" name="articles[{{ $article->id }}]" type="number" min="0" step="any" inputmode="decimal"
                                    x-model.number="quantites[{{ $article->id }}]" class="champ h-11 w-16 px-1 text-center font-semibold">
                                <button type="button" class="btn btn-contour h-11 w-11 p-0" @click="plus({{ $article->id }})" aria-label="{{ __('Ajouter un :unite de :designation', ['unite' => $article->unite->nom, 'designation' => $article->designation]) }}"><x-icone nom="plus" /></button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="mt-6" aria-labelledby="titre-libre">
            <h2 id="titre-libre" class="text-lg font-bold">{{ __('Un article qui n\'est pas affiché ?') }}</h2>
            <p class="text-sm text-cendre">{{ __('Écrivez-le avec sa quantité. Le marchand fixera son prix en préparant votre commande.') }}</p>

            <template x-for="(ligne, index) in libres" :key="index">
                <div class="surface mt-3 grid grid-cols-[1fr_5.5rem] gap-2 p-3 sm:grid-cols-[1fr_5.5rem_8rem_auto]">
                    <div class="col-span-2 sm:col-span-1">
                        <label class="etiquette" :for="'libre-designation-' + index">{{ __('Article') }}</label>
                        <input data-libre-designation :id="'libre-designation-' + index" :name="'libres[' + index + '][designation]'" x-model="ligne.designation"
                            class="champ" placeholder="{{ __('ex. piment sec, charbon') }}" maxlength="120">
                    </div>
                    <div>
                        <label class="etiquette" :for="'libre-quantite-' + index">{{ __('Quantité') }}</label>
                        <input :id="'libre-quantite-' + index" :name="'libres[' + index + '][quantite]'" x-model="ligne.quantite" type="number" min="0.1" step="any" inputmode="decimal" class="champ text-center">
                    </div>
                    <div>
                        <label class="etiquette" :for="'libre-unite-' + index">{{ __('Unité') }}</label>
                        <input :id="'libre-unite-' + index" :name="'libres[' + index + '][unite]'" x-model="ligne.unite" class="champ" placeholder="{{ __('tas, bol, kg…') }}" maxlength="40">
                    </div>
                    <div class="col-span-2 flex items-end sm:col-span-1">
                        <button type="button" class="btn btn-piment btn-sm w-full" @click="retirerLibre(index)">{{ __('Retirer') }}</button>
                    </div>
                </div>
            </template>
            <button type="button" class="btn btn-contour mt-3 w-full" @click="ajouterLibre()"><x-icone nom="plus" /> {{ __('Ajouter un article à la liste') }}</button>
            @error('articles')<p class="erreur">{{ $message }}</p>@enderror
        </section>

        <section class="mt-8 rounded-2xl border-2 border-dashed border-trait p-4" aria-labelledby="titre-panier">
            <h2 id="titre-panier" class="text-lg font-bold">{{ __('Vous achetez aussi chez d\'autres marchands ?') }}</h2>
            <p class="text-sm text-cendre">{{ __('Mettez ces articles dans votre panier et continuez vos achats : vous commanderez chez tous les marchands en une fois, avec un seul QR code.') }}</p>
            <button type="submit" formaction="{{ route('panier.ajouter', $marchand) }}" formnovalidate class="btn btn-contour mt-3 w-full" :disabled="nombre === 0">
                <x-icone nom="panier" /> {{ __('Mettre dans mon panier') }}
            </button>
        </section>

        <section class="mt-8 grid gap-4" aria-labelledby="titre-coordonnees">
            <div>
                <h2 id="titre-coordonnees" class="text-lg font-bold">{{ __('Vos coordonnées') }}</h2>
                <p class="text-sm text-cendre">{{ __('Le marchand les reçoit avec la commande pour pouvoir vous rappeler.') }}</p>
            </div>
            <x-champ nom="client_nom" :libelle="__('Votre nom')" :valeur="$client['nom']" requis autocomplete="name" maxlength="80" />
            <x-champ nom="client_telephone" :libelle="__('Votre téléphone')" type="tel" :valeur="$client['telephone']" requis inputmode="tel" autocomplete="tel" placeholder="90 12 34 56" />
            <x-champ nom="client_whatsapp" :libelle="__('Numéro WhatsApp')" type="tel" inputmode="tel" :aide="__('Si différent du téléphone.')" />
            <x-champ nom="client_quartier" :libelle="__('Votre quartier')" maxlength="80" />
            <div>
                <label for="heure_passage" class="etiquette">{{ __('Quand passez-vous ?') }} <span class="font-normal text-cendre">{{ __('(facultatif)') }}</span></label>
                <select id="heure_passage" name="heure_passage" class="champ">
                    <option value="">{{ __('Je ne sais pas encore') }}</option>
                    @foreach ($heures as $heure)
                        <option value="{{ $heure }}" @selected(old('heure_passage') === $heure)>{{ __($heure) }}</option>
                    @endforeach
                </select>
            </div>
            <x-champ nom="note" :libelle="__('Un mot pour le marchand')" type="textarea" maxlength="500" rows="3" />
        </section>

        <section class="mt-8">
            @include('partials.choix-livraison')
        </section>

        <div class="fixed inset-x-0 bottom-0 z-40 border-t border-trait bg-white px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 md:bottom-0">
            <div class="mx-auto flex max-w-3xl items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-cendre">
                        <span x-show="nombre <= 1">{{ traduire_html(':n article, total estimé', ['n' => html('<span x-text="nombre"></span>')]) }}</span>
                        <span x-show="nombre > 1" x-cloak>{{ traduire_html(':n articles, total estimé', ['n' => html('<span x-text="nombre"></span>')]) }}</span>
                    </p>
                    <p class="prix text-xl" x-text="fcfa(total)"></p>
                    <p class="text-xs text-cendre" x-show="avecLibres" x-cloak>{{ __('+ prix des articles de la liste libre') }}</p>
                </div>
                <button class="btn btn-mais flex-none" :disabled="nombre === 0">{{ __('Valider la commande') }}</button>
            </div>
        </div>
    </form>
</x-layouts.public>

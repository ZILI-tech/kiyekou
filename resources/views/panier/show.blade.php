@php
    // Le texte français est envoyé et gardé avec la commande ; chacun le lit ensuite dans sa langue.
    $heures = [a_traduire('Dès que possible'), a_traduire('Dans la matinée'), a_traduire('Vers midi'), a_traduire("Dans l'après-midi"), a_traduire('En fin de journée'), a_traduire('Demain matin')];
    $config = [
        'articles' => $groupes->flatMap(fn ($g) => collect($g['articles'])->map(fn ($a) => [
            'id' => $a['marchandise']->id,
            'marchand' => $g['marchand']->id,
            'prix' => $a['marchandise']->prix,
            'quantite' => $a['quantite'],
        ]))->values(),
        'libres' => $groupes->flatMap(fn ($g) => collect($g['libres'])->keys()->map(fn ($i) => $g['marchand']->id.':'.$i))->values(),
    ];
    $nombreMarchands = $groupes->count();
@endphp
<x-layouts.public :titre="__('Mon panier')" :recherche="false">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-[1.9rem] font-bold">{{ __('Mon panier') }}</h1>
        @if ($groupes->isNotEmpty())
            <form method="post" action="{{ route('panier.modifier') }}" data-confirmer="{{ __('Vider le panier ?') }}">
                @csrf
                <input type="hidden" name="vider" value="1">
                <button class="text-sm font-semibold text-piment underline underline-offset-2">{{ __('Vider le panier') }}</button>
            </form>
        @endif
    </div>

    @if ($groupes->isEmpty())
        <div class="mt-4 rounded-2xl bg-voile p-5">
            <p class="font-semibold">{{ __('Votre panier est vide.') }}</p>
            <p class="mt-1">{{ __('Cherchez un produit et choisissez « Mettre dans mon panier » sur la page de commande d\'un marchand, ou laissez l\'assistant composer un panier avec votre budget.') }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('recherche') }}" class="btn btn-contour"><x-icone nom="chercher" /> {{ __('Chercher un produit') }}</a>
                <a href="{{ route('assistant') }}" class="btn btn-mais"><x-icone nom="budget" /> {{ __('Assistant budget') }}</a>
            </div>
        </div>
    @else
        <p class="mt-1 text-cendre">
            {{ $nombreMarchands > 1 ? __('Chacun des :n marchands reçoit sa commande ; vous gardez un seul QR code pour tout retirer. Vous payez au retrait.', ['n' => $nombreMarchands]) : __('Le marchand reçoit votre commande ; vous gardez un seul QR code pour tout retirer. Vous payez au retrait.') }}
        </p>
        @if ($origine === 'assistant' && $plat)
            <p class="mt-3 flex items-center gap-2 rounded-xl bg-mais-pale px-4 py-3">
                <x-icone nom="budget" :taille="20" />
                <span>@if ($budget){{ __('Composé avec l\'assistant budget : :plat, budget :budget.', ['plat' => mb_strtolower($plat->nom), 'budget' => fcfa($budget)]) }}@else{{ __('Composé avec l\'assistant budget : :plat.', ['plat' => mb_strtolower($plat->nom)]) }}@endif</span>
            </p>
        @endif

        <form method="post" action="{{ route('panier.commander') }}" class="mt-5 pb-32" x-data="panier(@js($config))">
            @csrf
            <div class="grid gap-4">
                @foreach ($groupes as $groupe)
                    @php($m = $groupe['marchand'])
                    <section class="surface overflow-hidden" aria-labelledby="marchand-{{ $m->id }}" x-show="actif({{ $m->id }})">
                        <header class="border-b border-trait bg-fond px-4 py-3">
                            <h2 id="marchand-{{ $m->id }}" class="text-lg font-bold"><a href="{{ route('vitrine', $m) }}" class="hover:underline">{{ $m->nom_commercial }}</a></h2>
                            <p class="text-sm text-cendre">{{ $m->installation->libelle() }}@if ($m->emplacement()), {{ $m->emplacement() }}@endif</p>
                            <x-presence :marchand="$m" class="text-sm" />
                        </header>
                        <ul class="divide-y divide-trait">
                            @foreach ($groupe['articles'] as $a)
                                @php($article = $a['marchandise'])
                                <li class="px-4 py-3" x-show="quantite({{ $article->id }}) > 0">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="min-w-0">
                                            <span class="block font-medium">{{ $article->designation }}</span>
                                            <span class="text-sm text-cendre">{{ fcfa($article->prix) }} {{ __('le :unite', ['unite' => $article->unite->nom]) }}</span>
                                            @if ($article->prixAConfirmer())<span class="badge badge-mais ml-1">{{ __('Prix à confirmer') }}</span>@endif
                                        </p>
                                        <span class="prix flex-none" x-text="fcfa(montant({{ $article->id }}))">{{ fcfa($a['montant']) }}</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <button type="button" class="btn btn-contour h-10 w-10 flex-none p-0" @click="moins({{ $article->id }})" aria-label="{{ __('Un :unite de moins : :designation', ['unite' => $article->unite->nom, 'designation' => $article->designation]) }}"><x-icone nom="moins" :taille="20" /></button>
                                        <label class="sr-only" for="panier-qte-{{ $article->id }}">{{ __('Quantité de :designation (:unite)', ['designation' => $article->designation, 'unite' => $article->unite->nom]) }}</label>
                                        <input id="panier-qte-{{ $article->id }}" name="articles[{{ $article->id }}]" type="number" min="0" step="any" inputmode="decimal"
                                            x-model.number="quantites[{{ $article->id }}]" value="{{ saisie($a['quantite']) }}" class="champ h-10 min-h-10 w-16 px-1 text-center font-semibold">
                                        <button type="button" class="btn btn-contour h-10 w-10 flex-none p-0" @click="plus({{ $article->id }})" aria-label="{{ __('Un :unite de plus : :designation', ['unite' => $article->unite->nom, 'designation' => $article->designation]) }}"><x-icone nom="plus" :taille="20" /></button>
                                        <button type="button" class="ml-auto text-sm font-semibold text-piment underline underline-offset-2" @click="quantites[{{ $article->id }}] = 0">{{ __('Retirer') }}</button>
                                    </div>
                                </li>
                            @endforeach
                            @foreach ($groupe['libres'] as $i => $libre)
                                @php($cle = $m->id.':'.$i)
                                <li class="flex items-start justify-between gap-3 px-4 py-3" x-show="! retirees.includes('{{ $cle }}')">
                                    <p class="min-w-0">
                                        <span class="block font-medium">{{ $libre['designation'] }} <span class="badge badge-mais">{{ __('Liste libre') }}</span></span>
                                        <span class="text-sm text-cendre">{{ __(':quantite, prix fixé par le marchand', ['quantite' => qte_unite($libre['quantite'], $libre['unite'])]) }}</span>
                                    </p>
                                    <button type="button" class="flex-none text-sm font-semibold text-piment underline underline-offset-2" @click="retirees.push('{{ $cle }}')">{{ __('Retirer') }}</button>
                                </li>
                            @endforeach
                        </ul>
                        <p class="flex items-center justify-between border-t border-trait px-4 py-2 text-sm">
                            <span class="text-cendre">{{ __('Sous-total') }}</span>
                            <span class="prix text-base" x-text="fcfa(sousTotal({{ $m->id }}))">{{ fcfa($groupe['total']) }}</span>
                        </p>
                    </section>
                @endforeach
            </div>
            <template x-for="cle in retirees" :key="cle">
                <input type="hidden" name="libres_retirees[]" :value="cle">
            </template>

            <a href="{{ route('recherche') }}" class="btn btn-contour mt-4 w-full"><x-icone nom="chercher" /> {{ __('Continuer mes achats') }}</a>

            <section class="mt-8 grid gap-4" aria-labelledby="titre-coordonnees">
                <div>
                    <h2 id="titre-coordonnees" class="text-lg font-bold">{{ __('Vos coordonnées') }}</h2>
                    <p class="text-sm text-cendre">{{ __('Chaque marchand les reçoit avec sa commande pour pouvoir vous rappeler.') }}</p>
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
                <x-champ nom="note" :libelle="__('Un mot pour les marchands')" type="textarea" maxlength="500" rows="3" />
            </section>

            <section class="mt-8">
                @include('partials.choix-livraison')
            </section>

            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-trait bg-white px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3">
                <div class="mx-auto flex max-w-3xl items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm text-cendre">{{ __('Total estimé') }}</p>
                        <p class="prix whitespace-nowrap text-xl" x-text="fcfa(total)">{{ fcfa($total) }}</p>
                        <p class="text-xs text-cendre" x-text="marchands > 1 ? @js(__('chez :n marchands')).replace(':n', marchands) : @js(__('chez 1 marchand'))">{{ $nombreMarchands > 1 ? __('chez :n marchands', ['n' => $nombreMarchands]) : __('chez 1 marchand') }}</p>
                        @if ($avecLibres)<p class="text-xs text-cendre">{{ __('+ prix des articles de la liste libre') }}</p>@endif
                    </div>
                    <button class="btn btn-mais flex-none" :disabled="vide">{{ __('Commander ce panier') }}</button>
                </div>
            </div>
        </form>
    @endif
</x-layouts.public>

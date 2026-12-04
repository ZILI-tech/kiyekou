@use('App\Enums\StatutCommande')
@php
    $statut = $commande->statut;
    $etapes = [StatutCommande::Nouvelle, StatutCommande::EnPreparation, StatutCommande::Prete, StatutCommande::Livree];
    $rang = array_search($statut, $etapes, true);
    $marchand = $commande->marchand;
    $lienSuivi = route('commande.suivi', $commande->code);
    $partage = __('Ma commande :code chez :nom : :lien', ['code' => $commande->code, 'nom' => $marchand->nom_commercial, 'lien' => $lienSuivi]);
    $pastille = match ($statut) {
        StatutCommande::Prete, StatutCommande::Livree => 'bg-feuille',
        StatutCommande::Annulee => 'bg-piment',
        StatutCommande::Expiree => 'bg-cendre',
        default => 'bg-teinture',
    };
@endphp
<x-layouts.public :titre="__('Commande :code', ['code' => $commande->code])" :recherche="false">
    @if (session('nouvelle_commande'))
        <div class="mb-4 rounded-xl border border-feuille/30 bg-feuille-pale px-4 py-3 text-feuille" role="status">
            <p class="font-semibold">{{ __('Commande envoyée à :nom.', ['nom' => $marchand->nom_commercial]) }}</p>
            <p>{{ __('Gardez ce ticket : vous présenterez le QR code au retrait.') }}</p>
        </div>
    @endif

    <div data-suivi-statut="{{ route('commande.statut', $commande->code) }}" data-statut="{{ $statut->value }}">
        {{-- Le ticket : l'objet que le client garde sur son téléphone et montre au marchand. --}}
        <article class="ticket overflow-hidden" aria-labelledby="code-commande">
            <div class="p-5 pb-4">
                <p class="text-sm font-semibold">{{ __('Ticket de commande') }}</p>
                <p id="code-commande" class="font-titre text-[2.6rem] font-extrabold leading-none tracking-wide">{{ $commande->code }}</p>
                {{-- « Chez Fati » : pas de « Chez » en double quand le nom commence déjà ainsi. --}}
                <p class="mt-2">@if (str_starts_with(mb_strtolower($marchand->nom_commercial), 'chez '))<strong>{{ $marchand->nom_commercial }}</strong>@else{{ traduire_html('Chez :nom', ['nom' => html('<strong>'.e($marchand->nom_commercial).'</strong>')]) }}@endif</p>
                <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 font-semibold">
                    <span class="h-2.5 w-2.5 rounded-full {{ $pastille }}"></span>{{ $commande->libelleClient() }}
                </p>
            </div>
            <div class="ticket-coupe"></div>
            <div class="p-5 pt-6">
                @if ($commande->estOuverte())
                    <div id="qr-commande" class="ticket-qr mx-auto w-full max-w-[260px] rounded-2xl bg-white p-3" role="img" aria-label="{{ __('QR code de la commande :code', ['code' => $commande->code]) }}">{!! $qr !!}</div>
                    <p class="mt-3 text-center">{{ __('Présentez ce QR code au marchand.') }}<br>{{ traduire_html('Sans téléphone, donnez-lui le code :code.', ['code' => html('<strong>'.e($commande->code).'</strong>')]) }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" class="btn btn-sm bg-white text-encre" data-telecharger-qr="#qr-commande" data-code="{{ $commande->code }}"><x-icone nom="telecharger" :taille="18" /> {{ __('Enregistrer l\'image') }}</button>
                        <a class="btn btn-sm bg-white text-encre" href="https://wa.me/?text={{ rawurlencode($partage) }}" target="_blank" rel="noopener"><x-icone nom="partager" :taille="18" /> {{ __('Envoyer sur WhatsApp') }}</a>
                    </div>
                @else
                    <p class="text-center text-lg font-semibold">{{ $commande->explicationClient() }}</p>
                    @if ($commande->motif_annulation)
                        <p class="mt-1 text-center">{{ __('Motif du marchand : :motif', ['motif' => $commande->motif_annulation]) }}</p>
                    @endif
                @endif
            </div>
        </article>

        @if ($rang !== false)
            <ol class="mt-5 grid grid-cols-4 gap-1 text-center text-sm" aria-label="{{ __('Avancement de la commande') }}">
                @foreach ($etapes as $i => $etape)
                    <li @if ($i === $rang) aria-current="step" @endif>
                        <span @class(['mx-auto mb-1 block h-2 rounded-full', 'bg-teinture' => $i <= $rang, 'bg-trait' => $i > $rang])></span>
                        <span @class(['font-semibold text-encre' => $i === $rang, 'text-cendre' => $i !== $rang])>{{ $etape->libelle() }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($commande->estOuverte())
                <p class="mt-3 font-medium">{{ $commande->explicationClient() }}</p>
            @endif
        @endif

        @if ($commande->expireBientot())
            <p class="mt-1 font-semibold text-piment">{{ __('Bientôt expirée : à retirer avant le :date.', ['date' => $commande->limite_retrait->translatedFormat('l j F à H\hi')]) }}</p>
        @elseif ($commande->estOuverte() && $commande->limite_retrait)
            <p class="mt-1 text-cendre">{{ __('À retirer avant le :date.', ['date' => $commande->limite_retrait->translatedFormat('l j F à H\hi')]) }}</p>
        @endif
        @if ($commande->panier)
            <p class="mt-3 rounded-xl bg-voile px-4 py-3">{{ traduire_html('Cette commande fait partie du panier :panier : un seul QR code pour tous vos marchands.', ['panier' => html('<a class="lien" href="'.route('commande.suivi', $commande->panier->code).'">'.e($commande->panier->code).'</a>')]) }}</p>
        @endif
    </div>

    @include('partials.paiement', ['code' => $commande->code])
    @include('partials.livraison-ticket', ['livraison' => $commande->livraison])

    <section class="surface mt-6 p-4" aria-labelledby="titre-retrait">
        <h2 id="titre-retrait" class="font-semibold">{{ $commande->estOuverte() ? __('Où retirer') : __('Le marchand') }}</h2>
        <p>{{ $marchand->nom_commercial }}, {{ $marchand->installation->libelle() }}</p>
        <p class="text-cendre">{{ $marchand->emplacement() }}@if ($marchand->repere). {{ $marchand->repere }}@endif</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ $marchand->itineraireUrl() }}" class="btn btn-contour btn-sm" target="_blank" rel="noopener"><x-icone nom="itineraire" :taille="18" /> {{ __('Itinéraire') }}</a>
            @if ($marchand->contact_public)
                <a href="tel:+{{ tel_international($marchand->user->telephone) }}" class="btn btn-contour btn-sm"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler le marchand') }}</a>
            @endif
        </div>
    </section>

    <section class="mt-6" aria-labelledby="titre-detail">
        <h2 id="titre-detail" class="text-lg font-bold">{{ __('Détail') }}</h2>
        <ul class="surface mt-2 divide-y divide-trait">
            @foreach ($commande->lignes as $ligne)
                <li class="flex items-start justify-between gap-3 px-4 py-3 {{ $ligne->indisponible ? 'text-cendre line-through' : '' }}">
                    <span>
                        <span class="font-medium">{{ $ligne->designation }}</span>
                        <span class="block text-sm text-cendre">{{ qte_unite($ligne->quantite, $ligne->unite) }}
                            @if ($ligne->indisponible) · {{ __('indisponible') }} @endif</span>
                    </span>
                    <span class="text-right">
                        @if ($ligne->montant !== null)
                            <span class="prix">{{ fcfa($ligne->montant) }}</span>
                        @else
                            <span class="text-sm text-cendre">{{ __('Prix fixé par le marchand') }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
            <li class="flex items-center justify-between gap-3 bg-voile px-4 py-3">
                <span class="font-semibold">{{ $commande->total_final !== null ? __('Total') : __('Total estimé') }}</span>
                <span class="prix text-xl">{{ fcfa($commande->totalAffiche()) }}</span>
            </li>
        </ul>
        @if ($commande->total_final === null && $commande->lignes->contains(fn ($l) => $l->prix_unitaire === null))
            <p class="mt-2 text-sm text-cendre">{{ __('Le total final comprendra le prix des articles de votre liste libre.') }}</p>
        @endif
    </section>

    @if ($statut === StatutCommande::Nouvelle)
        <form method="post" action="{{ route('commande.annuler', $commande->code) }}" class="mt-6" data-confirmer="{{ __('Annuler la commande :code ? Le marchand sera prévenu.', ['code' => $commande->code]) }}">
            @csrf
            <button class="btn btn-piment w-full">{{ __('Annuler la commande') }}</button>
        </form>
    @endif

    @guest
        <p class="mt-6 text-sm text-cendre">
            {{ traduire_html('Pour retrouver vos commandes plus tard, :lien avec ce numéro de téléphone.', ['lien' => html('<a class="lien" href="'.route('inscription').'">'.e(__('créez un compte client')).'</a>')]) }}
        </p>
    @endguest
</x-layouts.public>

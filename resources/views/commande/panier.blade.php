@use('App\Enums\StatutCommande')
@php
    $commandes = $panier->commandes->sortBy('id')->values();
    $ouvert = $panier->estOuvert();
    $lien = route('commande.suivi', $panier->code);
    $noms = $commandes->map(fn ($c) => $c->marchand->nom_commercial);
    $partage = __('Mon panier :code au marché : :lien', ['code' => $panier->code, 'lien' => $lien]);
    $signature = $commandes->pluck('statut')->map(fn ($s) => $s->value)->implode(',');
@endphp
<x-layouts.public :titre="__('Panier :code', ['code' => $panier->code])" :recherche="false">
    @if (session('nouvelle_commande'))
        <div class="mb-4 rounded-xl border border-feuille/30 bg-feuille-pale px-4 py-3 text-feuille" role="status">
            <p class="font-semibold">{{ $commandes->count() > 1 ? __('Panier envoyé : chacun des :n marchands a reçu sa commande.', ['n' => $commandes->count()]) : __('Panier envoyé : le marchand a reçu votre commande.') }}</p>
            <p>{{ __('Gardez ce ticket : un seul QR code pour tout retirer.') }}</p>
        </div>
    @endif

    <div data-suivi-statut="{{ route('commande.statut', $panier->code) }}" data-statut="{{ $signature }}">
        <article class="ticket overflow-hidden" aria-labelledby="code-panier">
            <div class="p-5 pb-4">
                <p class="text-sm font-semibold">{{ __('Ticket de panier') }}</p>
                <p id="code-panier" class="font-titre text-[2.6rem] font-extrabold leading-none tracking-wide">{{ $panier->code }}</p>
                <p class="mt-2">{{ trans_choice(':n commande : :noms|:n commandes : :noms', $commandes->count(), ['n' => $commandes->count(), 'noms' => $noms->join(', ', ' '.__('et').' ')]) }}</p>
            </div>
            <div class="ticket-coupe"></div>
            <div class="p-5 pt-6">
                @if ($ouvert)
                    <div id="qr-panier" class="ticket-qr mx-auto w-full max-w-[260px] rounded-2xl bg-white p-3" role="img" aria-label="{{ __('QR code du panier :code', ['code' => $panier->code]) }}">{!! $qr !!}</div>
                    <p class="mt-3 text-center">{{ __('Présentez ce QR code à chaque marchand.') }}<br>{{ traduire_html('Sans téléphone, donnez-leur le code :code.', ['code' => html('<strong>'.e($panier->code).'</strong>')]) }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" class="btn btn-sm bg-white text-encre" data-telecharger-qr="#qr-panier" data-code="{{ $panier->code }}"><x-icone nom="telecharger" :taille="18" /> {{ __('Enregistrer l\'image') }}</button>
                        <a class="btn btn-sm bg-white text-encre" href="https://wa.me/?text={{ rawurlencode($partage) }}" target="_blank" rel="noopener"><x-icone nom="partager" :taille="18" /> {{ __('Envoyer sur WhatsApp') }}</a>
                    </div>
                @else
                    <p class="text-center text-lg font-semibold">{{ __('Toutes les commandes de ce panier sont terminées.') }}</p>
                @endif
            </div>
        </article>
    </div>

    @include('partials.paiement', ['code' => $panier->code])
    @include('partials.livraison-ticket', ['livraison' => $panier->commandes->first()?->livraison])

    @if ($panier->origine === 'assistant' && $panier->plat)
        <p class="mt-4 flex items-start gap-2 text-cendre"><x-icone nom="budget" :taille="20" class="mt-0.5 flex-none" /><span>@if ($panier->budget){{ __('Composé avec l\'assistant budget : :plat, budget :budget.', ['plat' => mb_strtolower($panier->plat->nom), 'budget' => fcfa($panier->budget)]) }}@else{{ __('Composé avec l\'assistant budget : :plat.', ['plat' => mb_strtolower($panier->plat->nom)]) }}@endif</span></p>
    @endif

    <div class="mt-6 grid gap-4">
        @foreach ($commandes as $commande)
            @php($m = $commande->marchand)
            <section class="surface overflow-hidden" aria-labelledby="commande-{{ $commande->id }}">
                <header class="flex items-start justify-between gap-3 border-b border-trait bg-fond px-4 py-3">
                    <div class="min-w-0">
                        <h2 id="commande-{{ $commande->id }}" class="text-lg font-bold">{{ $m->nom_commercial }}</h2>
                        <p class="text-sm text-cendre">{{ $m->installation->libelle() }}@if ($m->emplacement()), {{ $m->emplacement() }}@endif</p>
                        @if ($m->repere)<p class="text-sm text-cendre">{{ $m->repere }}</p>@endif
                    </div>
                    <span class="badge {{ $commande->statut->ton() }} flex-none">{{ $commande->libelleClient() }}</span>
                </header>
                <div class="px-4 pt-3">
                    <p class="font-medium">{{ $commande->explicationClient() }}</p>
                    @if ($commande->motif_annulation)<p class="text-sm">{{ __('Motif du marchand : :motif', ['motif' => $commande->motif_annulation]) }}</p>@endif
                    @if ($commande->expireBientot())
                        <p class="mt-1 font-semibold text-piment">{{ __('À retirer avant le :date.', ['date' => $commande->limite_retrait->translatedFormat('l j F à H\hi')]) }}</p>
                    @elseif ($commande->estOuverte() && $commande->limite_retrait)
                        <p class="mt-1 text-sm text-cendre">{{ __('À retirer avant le :date.', ['date' => $commande->limite_retrait->translatedFormat('l j F à H\hi')]) }}</p>
                    @endif
                    <p class="mt-1 text-sm text-cendre">{{ __('Commande :code', ['code' => $commande->code]) }}</p>
                </div>
                <ul class="mt-2 divide-y divide-trait border-t border-trait">
                    @foreach ($commande->lignes as $ligne)
                        <li class="flex items-start justify-between gap-3 px-4 py-2.5 {{ $ligne->indisponible ? 'text-cendre line-through' : '' }}">
                            <span>
                                <span class="font-medium">{{ $ligne->designation }}</span>
                                <span class="block text-sm text-cendre">{{ qte_unite($ligne->quantite, $ligne->unite) }}@if ($ligne->indisponible), {{ __('indisponible') }} @endif</span>
                            </span>
                            @if ($ligne->montant !== null)
                                <span class="prix">{{ fcfa($ligne->montant) }}</span>
                            @else
                                <span class="text-sm text-cendre">{{ __('Prix fixé par le marchand') }}</span>
                            @endif
                        </li>
                    @endforeach
                    <li class="flex items-center justify-between gap-3 bg-voile px-4 py-2.5">
                        <span class="font-semibold">{{ $commande->total_final !== null ? __('Total') : __('Total estimé') }}</span>
                        <span class="prix text-lg">{{ fcfa($commande->totalAffiche()) }}</span>
                    </li>
                </ul>
                <div class="flex flex-wrap gap-2 px-4 py-3">
                    <a href="{{ $m->itineraireUrl() }}" class="btn btn-contour btn-sm" target="_blank" rel="noopener"><x-icone nom="itineraire" :taille="18" /> {{ __('Itinéraire') }}</a>
                    @if ($m->contact_public)
                        <a href="tel:+{{ tel_international($m->user->telephone) }}" class="btn btn-contour btn-sm"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler') }}</a>
                    @endif
                    @if ($commande->statut === StatutCommande::Nouvelle)
                        <form method="post" action="{{ route('commande.annuler', $commande->code) }}" class="ml-auto" data-confirmer="{{ __('Annuler la commande chez :nom ? Le marchand sera prévenu.', ['nom' => $m->nom_commercial]) }}">
                            @csrf
                            <button class="btn btn-piment btn-sm">{{ __('Annuler') }}</button>
                        </form>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

    <p class="mt-5 flex items-center justify-between gap-3 rounded-2xl bg-voile px-4 py-3">
        <span class="font-semibold">{{ __('Total du panier') }}</span>
        <span class="prix text-xl">{{ fcfa($panier->totalAffiche()) }}</span>
    </p>

    @guest
        <p class="mt-6 text-sm text-cendre">
            {{ traduire_html('Pour retrouver vos commandes plus tard, :lien avec ce numéro de téléphone.', ['lien' => html('<a class="lien" href="'.route('inscription').'">'.e(__('créez un compte client')).'</a>')]) }}
        </p>
    @endguest
</x-layouts.public>

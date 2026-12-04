@use('App\Enums\StatutCommande')
@php
    $statut = $commande->statut;
    $ouverte = $commande->estOuverte();
    $prixManquants = $commande->aDesPrixManquants();
    $masquees = $commande->coordonneesMasquees();
    $whatsapp = $commande->client_whatsapp ?: $commande->client_telephone;
    $messageClient = __('Bonjour :client, c\'est :marchand au marché, pour votre commande :code.', ['client' => $commande->client_nom, 'marchand' => $marchand->nom_commercial, 'code' => $commande->code]);
    $modifiable = in_array($statut, [StatutCommande::Nouvelle, StatutCommande::EnPreparation], true);
    $payee = $commande->estPayee();
    $livraison = $commande->livraison?->estEnCours() ? $commande->livraison : null;
    $remettreA = $livraison ? __('Remettre au livreur') : __('Remettre au client');
@endphp
<x-layouts.marchand :titre="__('Commande :code', ['code' => $commande->code])" actif="commandes" :retour="route('marchand.commandes.index')">

    {{-- Écran de retrait, après le scan du QR code (CMD-11) --}}
    @if ($scan)
        @switch($statut)
            @case(StatutCommande::Prete)
                <section class="mb-5 rounded-2xl bg-feuille p-5 text-white" aria-label="{{ __('Retrait') }}">
                    <p class="text-sm font-semibold text-white/80">{{ __('QR code reconnu') }}</p>
                    <p class="font-titre text-2xl font-bold">{{ $livraison ? __('Commande prête : remettez-la au livreur') : __('Commande prête : remettez-la au client') }}</p>
                    @if ($payee)
                        <p class="mt-1 text-lg font-semibold">{{ __(':client : déjà payée en ligne, ne demandez rien.', ['client' => $commande->client_nom]) }}</p>
                    @else
                        <p class="mt-1">{{ __(':client, :montant à encaisser.', ['client' => $commande->client_nom, 'montant' => fcfa($commande->totalAffiche())]) }}</p>
                    @endif
                    <form method="post" action="{{ route('marchand.commandes.remettre', $commande->code) }}" class="mt-4">
                        @csrf
                        <button class="btn w-full bg-white text-lg text-feuille">{{ $remettreA }}</button>
                    </form>
                </section>
                @break
            @case(StatutCommande::Nouvelle)
                <section class="mb-5 rounded-2xl bg-mais p-5" aria-label="{{ __('Retrait') }}">
                    <p class="text-sm font-semibold">{{ __('QR code reconnu') }}</p>
                    <p class="font-titre text-2xl font-bold">{{ __('Cette commande n\'est pas encore préparée') }}</p>
                    <p class="mt-1">{{ __('Le client est là : préparez-la maintenant puis remettez-la.') }}</p>
                    <form method="post" action="{{ route('marchand.commandes.accepter', $commande->code) }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="scan" value="1">
                        <button class="btn btn-primaire w-full text-lg">{{ __('Préparer maintenant') }}</button>
                    </form>
                </section>
                @break
            @case(StatutCommande::EnPreparation)
                <section class="mb-5 rounded-2xl bg-mais p-5" aria-label="{{ __('Retrait') }}">
                    <p class="text-sm font-semibold">{{ __('QR code reconnu') }}</p>
                    <p class="font-titre text-2xl font-bold">{{ __('Préparation en cours') }}</p>
                    <p class="mt-1">{{ $prixManquants ? __('Fixez le prix des articles de la liste libre ci-dessous, puis remettez la commande.') : __('Quand tout est prêt, remettez la commande au client.') }}</p>
                </section>
                @break
            @default
                <section class="mb-5 rounded-2xl bg-white p-5" aria-label="{{ __('Retrait') }}">
                    <p class="font-titre text-2xl font-bold">{{ __('Commande :statut', ['statut' => mb_strtolower($statut->libelle())]) }}</p>
                    <p class="mt-1 text-cendre">{{ __('Il n\'y a rien à remettre pour cette commande.') }}</p>
                </section>
        @endswitch
    @endif

    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="font-titre text-3xl font-extrabold tracking-wide">{{ $commande->code }}</h1>
            <p class="text-cendre">{{ __('Reçue :quand', ['quand' => $commande->created_at->diffForHumans()]) }}</p>
            @if ($commande->expireBientot())
                <p class="text-sm font-semibold text-piment">{{ __('Expire bientôt : à retirer avant le :date', ['date' => $commande->limite_retrait->translatedFormat('j F à H\hi')]) }}</p>
            @elseif ($ouverte && $commande->limite_retrait)
                <p class="text-sm text-cendre">{{ __('À retirer avant le :date', ['date' => $commande->limite_retrait->translatedFormat('j F à H\hi')]) }}</p>
            @endif
        </div>
        <span class="badge {{ $statut->ton() }} text-sm">{{ $statut->libelle() }}</span>
    </div>

    {{-- Paiement en ligne (lot 3) : ce que le marchand encaisse, ou pas, au retrait. --}}
    @if ($payee)
        <section class="mt-3 rounded-2xl border-2 border-feuille/30 bg-feuille-pale p-4" aria-labelledby="titre-paiement">
            <h2 id="titre-paiement" class="flex items-center gap-2 font-bold text-feuille"><x-icone nom="paiement" /> {{ __('Payée en ligne : :montant', ['montant' => fcfa($commande->montant_paye)]) }}</h2>
            <p class="mt-1">{{ __('Par :reseau. Ne demandez rien au client : la direction du marché vous reverse la somme après la remise.', ['reseau' => $commande->paiement?->libelleReseau() ?? 'mobile money']) }}</p>
            @if ($commande->paiement?->estSimule())
                <p class="mt-1 text-sm font-semibold">{{ __('Paiement d\'essai : aucun argent n\'a circulé. Encaissez comme d\'habitude.') }}</p>
            @endif
            @foreach ($commande->remboursements as $remboursement)
                <p class="mt-1 text-sm">{{ __('Le client sera remboursé de :montant (:motif).', ['montant' => fcfa($remboursement->montant), 'motif' => mb_strtolower($remboursement->libelleMotif())]) }}</p>
            @endforeach
        </section>
    @endif

    {{-- Livraison à domicile (lot 3) : la commande se remet au livreur du marché. --}}
    @if ($livraison)
        <section class="mt-3 rounded-2xl border-2 border-teinture/30 bg-voile p-4" aria-labelledby="titre-livraison">
            <h2 id="titre-livraison" class="flex items-center gap-2 font-bold"><x-icone nom="livraison" /> {{ __('Livraison à domicile') }}</h2>
            @if ($livraison->livreur)
                <p class="mt-1">{{ __('À remettre à :livreur, livreur du marché.', ['livreur' => $livraison->livreur->nom_complet]) }}</p>
                <a href="tel:+{{ tel_international($livraison->livreur->telephone) }}" class="btn btn-contour btn-sm mt-2 bg-white"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler le livreur') }}</a>
            @else
                <p class="mt-1">{{ __('Aucun livreur ne l\'a encore prise. Préparez la commande : vous serez prévenu quand un livreur viendra la chercher.') }}</p>
            @endif
            @unless ($payee)
                <p class="mt-2 text-sm">{{ __('Le livreur vous paie la commande quand il la récupère : :montant.', ['montant' => fcfa($commande->totalCalcule())]) }}</p>
            @endunless
        </section>
    @endif

    @if ($commande->panier)
        <p class="mt-3 flex gap-2 rounded-xl bg-voile px-4 py-3 text-[0.95rem]">
            <x-icone nom="panier" :taille="20" class="mt-0.5" />
            <span>{{ traduire_html('Commande d\'un panier : le client achète aussi chez d\'autres marchands et présente le QR code du panier :code. Le scanner vous ouvre directement cette commande.', ['code' => html('<strong>'.e($commande->panier->code).'</strong>')]) }}</span>
        </p>
    @endif

    <section class="surface mt-4 p-4" aria-labelledby="titre-client">
        <h2 id="titre-client" class="text-sm font-semibold text-cendre">{{ __('Client') }}</h2>
        @if ($masquees)
            <p class="mt-1">{{ $commande->client_nom }}</p>
            <p class="text-sm text-cendre">{{ __('Coordonnées masquées 30 jours après la remise.') }}</p>
        @else
            <p class="mt-1 text-lg font-semibold">{{ $commande->client_nom }}</p>
            <p class="text-cendre">{{ tel($commande->client_telephone) }}@if ($commande->client_quartier), {{ $commande->client_quartier }}@endif</p>
            @if ($commande->heure_passage)<p class="mt-1"><span class="font-semibold">{{ __('Passage :') }}</span> {{ __($commande->heure_passage) }}</p>@endif
            @if ($commande->note)<p class="mt-1 rounded-xl bg-voile p-3">« {{ $commande->note }} »</p>@endif
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="tel:+{{ tel_international($commande->client_telephone) }}" class="btn btn-contour btn-sm"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler') }}</a>
                <a href="https://wa.me/{{ tel_international($whatsapp) }}?text={{ rawurlencode($messageClient) }}" target="_blank" rel="noopener" class="btn btn-contour btn-sm"><x-icone nom="message" :taille="18" /> WhatsApp</a>
            </div>
        @endif
    </section>

    @if ($statut === StatutCommande::Nouvelle && ! $scan)
        <form method="post" action="{{ route('marchand.commandes.accepter', $commande->code) }}" class="mt-4">
            @csrf
            <button class="btn btn-primaire w-full">{{ __('Accepter et préparer') }}</button>
        </form>
    @endif

    <section class="mt-5" aria-labelledby="titre-articles">
        <h2 id="titre-articles" class="text-lg font-bold">{{ __('Articles') }}</h2>
        @if ($modifiable && $payee)
            <p class="text-sm text-cendre">{{ __('Les prix sont bloqués : la commande est payée. Si un article manque, cochez « Indisponible » : le client sera remboursé de sa part.') }}</p>
        @elseif ($modifiable)
            <p class="text-sm text-cendre">{{ __('Fixez le prix des articles de la liste libre. Cochez « Indisponible » pour ce que vous n\'avez pas.') }}</p>
        @endif

        <form method="post" action="{{ route('marchand.commandes.enregistrer', $commande->code) }}">
            @csrf
            @if ($scan)<input type="hidden" name="scan" value="1">@endif
            <ul class="surface mt-2 divide-y divide-trait">
                @foreach ($commande->lignes as $ligne)
                    <li class="px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p @class(['font-medium', 'text-cendre line-through' => $ligne->indisponible])>{{ $ligne->designation }}</p>
                                <p class="text-sm text-cendre">
                                    {{ qte_unite($ligne->quantite, $ligne->unite) }}
                                    @if ($ligne->estLibre())<span class="badge badge-mais ml-1">{{ __('Liste libre') }}</span>@endif
                                </p>
                            </div>
                            @if (! $ligne->estLibre() || ! $modifiable)
                                <p class="text-right">
                                    <span class="prix block">{{ $ligne->montant !== null ? fcfa($ligne->montant) : __('Prix à fixer') }}</span>
                                    @if ($ligne->prix_unitaire !== null)<span class="text-sm text-cendre">{{ __(':prix l\'unité', ['prix' => fcfa($ligne->prix_unitaire)]) }}</span>@endif
                                </p>
                            @endif
                        </div>
                        @if ($modifiable)
                            <div class="mt-2 flex flex-wrap items-end gap-3">
                                @if ($ligne->estLibre() && ! $payee)
                                    <div class="w-40">
                                        <label for="prix-{{ $ligne->id }}" class="etiquette text-sm">{{ __('Prix unitaire (F)') }}</label>
                                        <input id="prix-{{ $ligne->id }}" name="lignes[{{ $ligne->id }}][prix_unitaire]" type="number" min="0" step="1" inputmode="numeric"
                                            value="{{ old('lignes.'.$ligne->id.'.prix_unitaire', $ligne->prix_unitaire) }}" class="champ">
                                    </div>
                                @elseif ($ligne->estLibre())
                                    <p class="text-sm"><span class="prix">{{ fcfa($ligne->montant) }}</span> <span class="text-cendre">{{ __('prix bloqué : commande payée') }}</span></p>
                                @endif
                                <label class="case min-h-11 py-2 text-sm">
                                    <input type="checkbox" name="lignes[{{ $ligne->id }}][indisponible]" value="1" @checked($ligne->indisponible)>
                                    {{ __('Indisponible') }}
                                </label>
                            </div>
                        @endif
                    </li>
                @endforeach
                <li class="flex items-center justify-between bg-voile px-4 py-3">
                    <span class="font-semibold">{{ $prixManquants ? __('Total sans la liste libre') : __('Total') }}</span>
                    <span class="prix text-xl">{{ fcfa($commande->totalCalcule()) }}</span>
                </li>
            </ul>

            @if ($modifiable)
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <button name="suite" value="" class="btn btn-contour">{{ __('Enregistrer les prix') }}</button>
                    @if ($scan)
                        <button name="suite" value="remettre" class="btn btn-feuille">{{ __('Enregistrer et remettre au client') }}</button>
                    @else
                        <button name="suite" value="prete" class="btn btn-feuille">{{ __('Marquer la commande prête') }}</button>
                    @endif
                </div>
            @endif
        </form>
    </section>

    @if ($statut === StatutCommande::Prete && ! $scan)
        <form method="post" action="{{ route('marchand.commandes.remettre', $commande->code) }}" class="mt-4">
            @csrf
            <button class="btn btn-feuille w-full">{{ $remettreA }}</button>
            <p class="mt-1 text-center text-sm text-cendre">{{ __('Scannez d\'abord le QR code du client pour vérifier que c\'est bien sa commande.') }}</p>
        </form>
    @endif

    @if ($ouverte)
        <details class="mt-6 rounded-2xl bg-white p-4">
            <summary class="cursor-pointer font-semibold text-piment">{{ __('Annuler la commande') }}</summary>
            <form method="post" action="{{ route('marchand.commandes.annuler', $commande->code) }}" class="mt-3 grid gap-3" data-confirmer="{{ __('Annuler la commande :code ?', ['code' => $commande->code]) }}">
                @csrf
                <x-champ nom="motif" :libelle="__('Motif, visible par le client')" requis maxlength="200" :placeholder="__('Rupture de stock, client injoignable…')" />
                <button class="btn btn-piment">{{ __('Annuler la commande') }}</button>
            </form>
        </details>
    @endif

    @unless ($masquees)
        @php($signalement = \App\Models\Signalement::where('commande_id', $commande->id)->first())
        @if ($signalement)
            <p class="mt-4 text-sm text-cendre">{{ __('Vous avez signalé ce client à la direction le :date : :motif (:statut).', ['date' => $signalement->created_at->translatedFormat('j F'), 'motif' => mb_strtolower($signalement->libelleMotif()), 'statut' => mb_strtolower($signalement->libelleStatut())]) }}</p>
        @else
            <details class="mt-4 rounded-2xl bg-white p-4" @if ($errors->has('motif_signalement')) open @endif>
                <summary class="cursor-pointer font-semibold">{{ __('Signaler ce client à la direction') }}</summary>
                <form method="post" action="{{ route('marchand.commandes.signaler', $commande->code) }}" class="mt-3 grid gap-3">
                    @csrf
                    <fieldset class="grid gap-2">
                        <legend class="etiquette">{{ __('Motif') }}</legend>
                        @foreach (\App\Models\Signalement::MOTIFS as $cle => $libelle)
                            <label class="case"><input type="radio" name="motif_signalement" value="{{ $cle }}" @checked(old('motif_signalement') === $cle)> {{ __($libelle) }}</label>
                        @endforeach
                        @error('motif_signalement')<p class="erreur">{{ $message }}</p>@enderror
                    </fieldset>
                    <x-champ nom="details" :libelle="__('Ce qui s\'est passé')" type="textarea" maxlength="500" rows="2" />
                    <button class="btn btn-contour"><x-icone nom="drapeau" :taille="18" /> {{ __('Envoyer le signalement') }}</button>
                    <p class="text-sm text-cendre">{{ __('La direction peut bloquer ce numéro : il ne pourra plus commander sur KIYèKOU.') }}</p>
                </form>
            </details>
        @endif
    @endunless

    @unless ($ouverte)
        <section class="mt-6 rounded-2xl bg-white p-4 text-[0.95rem]">
            <h2 class="font-semibold">{{ __('Historique') }}</h2>
            <ul class="mt-1 text-cendre">
                <li>{{ __('Reçue le :date', ['date' => $commande->created_at->translatedFormat('j F à H\hi')]) }}</li>
                @if ($commande->acceptee_le)<li>{{ __('Acceptée le :date', ['date' => $commande->acceptee_le->translatedFormat('j F à H\hi')]) }}</li>@endif
                @if ($commande->prete_le)<li>{{ __('Prête le :date', ['date' => $commande->prete_le->translatedFormat('j F à H\hi')]) }}</li>@endif
                @if ($commande->livree_le)<li>{{ __('Remise le :date : vente enregistrée', ['date' => $commande->livree_le->translatedFormat('j F à H\hi')]) }}</li>@endif
                @if ($commande->annulee_le)<li>{{ $commande->annulee_par === 'client' ? __('Annulée le :date par le client', ['date' => $commande->annulee_le->translatedFormat('j F à H\hi')]) : __('Annulée le :date par vous', ['date' => $commande->annulee_le->translatedFormat('j F à H\hi')]) }}@if ($commande->motif_annulation) : {{ $commande->motif_annulation }}@endif</li>@endif
                @if ($commande->expiree_le)<li>{{ __('Expirée le :date', ['date' => $commande->expiree_le->translatedFormat('j F à H\hi')]) }}</li>@endif
            </ul>
        </section>
    @endunless
</x-layouts.marchand>

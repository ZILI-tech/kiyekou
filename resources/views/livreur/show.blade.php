@use('App\Enums\StatutCommande')
<x-layouts.livreur :titre="__('Livraison')" :retour="route('livreur.index')">
    <section class="surface p-4" aria-labelledby="titre-client">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm text-cendre">{{ $livraison->quartier?->nom }}</p>
                <h1 id="titre-client" class="text-2xl font-bold leading-tight">{{ $livraison->client_nom }}</h1>
                <p>{{ $livraison->adresse }}</p>
            </div>
            <span class="badge {{ $livraison->ton() }} flex-none">{{ $livraison->libelleStatut() }}</span>
        </div>
        @if ($mienne)
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="tel:+{{ tel_international($livraison->client_telephone) }}" class="btn btn-contour btn-sm"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler le client') }}</a>
                <a href="https://wa.me/{{ tel_international($livraison->client_telephone) }}" target="_blank" rel="noopener" class="btn btn-contour btn-sm"><x-icone nom="message" :taille="18" /> WhatsApp</a>
            </div>
        @endif
        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-trait pt-3">
            <div><dt class="text-sm text-cendre">{{ __('À avancer aux marchands') }}</dt><dd class="prix text-xl">{{ fcfa($livraison->aAvancer()) }}</dd></div>
            <div><dt class="text-sm text-cendre">{{ __('À encaisser chez le client') }}</dt><dd class="prix text-xl">{{ fcfa($livraison->aEncaisser()) }}</dd><dd class="text-sm text-cendre">{{ __('dont :frais de livraison', ['frais' => fcfa($livraison->frais)]) }}</dd></div>
        </dl>
    </section>

    @if ($livraison->statut === 'a_prendre')
        <form method="post" action="{{ route('livreur.prendre', $livraison) }}" class="mt-4">
            @csrf
            <button class="btn btn-mais w-full text-lg">{{ __('Prendre cette livraison') }}</button>
        </form>
    @endif

    @if ($mienne && $qr && in_array($livraison->statut, ['attribuee', 'en_route'], true))
        <section class="ticket mt-5 overflow-hidden" aria-labelledby="titre-qr">
            <div class="p-5 pb-3">
                <h2 id="titre-qr" class="font-semibold">{{ __('Chez chaque marchand') }}</h2>
                <p>{{ __('Montrez ce QR code : le marchand le scanne et vous remet sa commande.') }}</p>
            </div>
            <div class="ticket-coupe"></div>
            <div class="p-5 pt-6">
                <div class="mx-auto w-full max-w-[220px] rounded-2xl bg-white p-3" role="img" aria-label="{{ __('QR code de la livraison :code', ['code' => $livraison->code()]) }}">{!! $qr !!}</div>
                <p class="mt-2 text-center font-titre text-2xl font-bold tracking-wide">{{ $livraison->code() }}</p>
            </div>
        </section>
    @endif

    <section class="mt-6" aria-labelledby="titre-recuperer">
        <h2 id="titre-recuperer" class="text-lg font-bold">{{ __('À récupérer') }}</h2>
        <ul class="mt-2 grid gap-3">
            @foreach ($livraison->commandes as $commande)
                @php($m = $commande->marchand)
                @php($terminee = in_array($commande->statut, [StatutCommande::Annulee, StatutCommande::Expiree], true))
                <li @class(['surface p-4', 'opacity-60' => $terminee])>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $m->nom_commercial }}</p>
                            <p class="text-sm text-cendre">{{ $m->emplacement() ?: __('Emplacement à préciser') }}</p>
                        </div>
                        <span class="badge {{ $commande->statut === StatutCommande::Livree ? 'badge-feuille' : $commande->statut->ton() }} flex-none">
                            {{ $commande->statut === StatutCommande::Livree ? __('Récupérée') : $commande->statut->libelle() }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm">{{ trans_choice('{1} 1 article|[2,*] :n articles', $commande->lignes->count(), ['n' => $commande->lignes->count()]) }} :
                        {{ $commande->lignes->where('indisponible', false)->map(fn ($l) => mb_strtolower($l->designation))->implode(', ') }}</p>
                    @unless ($terminee)
                        <p class="mt-1 text-sm font-semibold">
                            {{ $commande->estPayee() ? __('Payée en ligne : ne payez rien au marchand.') : __('À payer au marchand : :montant', ['montant' => fcfa($commande->totalCalcule())]) }}
                        </p>
                        @if ($mienne && $m->user)
                            <a href="tel:+{{ tel_international($m->user->telephone) }}" class="lien mt-1 inline-block text-sm">{{ __('Appeler le marchand') }}</a>
                        @endif
                    @endunless
                </li>
            @endforeach
        </ul>
    </section>

    @if ($mienne && $livraison->statut === 'en_route')
        <form method="post" action="{{ route('livreur.livrer', $livraison) }}" class="surface mt-6 grid gap-3 p-4">
            @csrf
            <h2 class="text-lg font-bold">{{ __('Remise au client') }}</h2>
            <p>{{ __('Encaissez :montant, remettez la commande, puis demandez au client son code de remise.', ['montant' => fcfa($livraison->aEncaisser())]) }}</p>
            <div>
                <label for="code_remise" class="etiquette">{{ __('Code de remise') }}</label>
                <input id="code_remise" name="code_remise" inputmode="numeric" maxlength="4" autocomplete="off" class="champ max-w-[10rem] text-center font-titre text-2xl tracking-[0.3em]" required>
                @error('code_remise')<p class="erreur">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-feuille">{{ __('Livraison faite') }}</button>
        </form>
    @endif

    @if ($mienne && $livraison->statut === 'attribuee')
        <form method="post" action="{{ route('livreur.liberer', $livraison) }}" class="mt-6" data-confirmer="{{ __('Rendre cette livraison ? Un autre livreur pourra la prendre.') }}">
            @csrf
            <button class="btn btn-contour w-full">{{ __('Rendre la livraison') }}</button>
        </form>
    @endif

    @if ($mienne && $livraison->estEnCours())
        <form method="post" action="{{ route('livreur.note', $livraison) }}" class="mt-6 grid gap-2">
            @csrf
            <label for="note_livreur" class="etiquette">{{ __('Un problème ? Prévenez la direction du marché') }}</label>
            <textarea id="note_livreur" name="note_livreur" rows="2" maxlength="200" class="champ" placeholder="{{ __('Client injoignable, adresse introuvable…') }}">{{ old('note_livreur', $livraison->note_livreur) }}</textarea>
            <button class="btn btn-contour btn-sm justify-self-start">{{ __('Enregistrer la note') }}</button>
        </form>
    @endif
</x-layouts.livreur>

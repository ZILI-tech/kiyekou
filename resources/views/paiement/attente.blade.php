@use('App\Models\Paiement')
@php
    $statut = $paiement->statut;
    $enAttente = $statut === Paiement::EN_ATTENTE;
@endphp
<x-layouts.public :titre="__('Paiement')" :recherche="false" :retour="route('commande.suivi', $code)">
    <div @if ($enAttente) data-suivi-statut="{{ route('paiement.etat', $paiement) }}" data-statut="{{ $statut }}" data-intervalle="3000" @endif>
        <article class="ticket overflow-hidden" aria-labelledby="titre-paiement">
            <div class="p-5">
                <p class="text-sm font-semibold">{{ __('Paiement :reseau', ['reseau' => $paiement->libelleReseau()]) }} · {{ $code }}</p>
                <p class="font-titre text-[2.6rem] font-extrabold leading-none">{{ fcfa($paiement->montant) }}</p>
                <p class="mt-2">{{ __('Depuis le :numero', ['numero' => tel($paiement->telephone)]) }}</p>
            </div>
            <div class="ticket-coupe"></div>
            <div class="p-5 pt-6" role="status" aria-live="polite">
                @if ($enAttente)
                    <h1 id="titre-paiement" class="text-xl font-bold">{{ __('Validez le paiement sur votre téléphone') }}</h1>
                    <p class="mt-2">{{ __('Un message :reseau va s\'afficher sur le :numero. Entrez votre code secret pour payer :montant.', ['reseau' => $paiement->libelleReseau(), 'numero' => tel($paiement->telephone), 'montant' => fcfa($paiement->montant)]) }}</p>
                    <p class="mt-2 flex items-center gap-2 text-sm"><span class="h-3 w-3 animate-pulse rounded-full bg-teinture"></span>{{ __('Cette page se met à jour toute seule.') }}</p>
                @elseif ($statut === Paiement::REUSSI)
                    <h1 id="titre-paiement" class="text-xl font-bold">{{ __('Paiement reçu, merci !') }}</h1>
                    <p class="mt-2">{{ __('Votre commande est payée : vous n\'aurez rien à payer au retrait. Présentez simplement votre QR code.') }}</p>
                    <a href="{{ route('commande.suivi', $code) }}" class="btn btn-primaire mt-4 w-full">{{ __('Voir mon ticket') }}</a>
                @else
                    <h1 id="titre-paiement" class="text-xl font-bold">{{ $statut === Paiement::EXPIRE ? __('Paiement non validé à temps') : __('Paiement refusé') }}</h1>
                    @if ($paiement->message)<p class="mt-2">{{ $paiement->message }}</p>@endif
                    <p class="mt-2">{{ __('Aucun argent n\'a été pris. Vous pouvez réessayer, ou payer au retrait.') }}</p>
                    <a href="{{ route('commande.suivi', $code) }}" class="btn btn-primaire mt-4 w-full">{{ __('Revenir au ticket') }}</a>
                @endif
            </div>
        </article>

        @if ($simulation && $enAttente)
            <section class="mt-5 rounded-2xl border-2 border-dashed border-teinture/40 p-4" aria-labelledby="titre-simulation">
                <h2 id="titre-simulation" class="font-semibold">{{ __('Mode essai : pas de vrai paiement') }}</h2>
                <p class="mt-1 text-sm">{{ __('Aucun agrégateur n\'est encore branché. Faites ce que ferait le client sur son téléphone :') }}</p>
                <form method="post" action="{{ route('paiement.simuler', $paiement) }}" class="mt-3 grid grid-cols-2 gap-2">
                    @csrf
                    <button name="resultat" value="reussi" class="btn btn-feuille">{{ __('Simuler la validation') }}</button>
                    <button name="resultat" value="refuse" class="btn btn-contour">{{ __('Simuler un refus') }}</button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.public>

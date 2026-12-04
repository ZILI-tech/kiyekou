{{-- Paiement Mixx by Yas ou Flooz sur le ticket d'une commande ou d'un panier (lot 3).
     Le ticket est public : aucun numéro de téléphone n'y apparaît (RG-09). --}}
@php($p = $etatPaiement)
@if ($p['paye'] > 0)
    <section class="mt-5 rounded-2xl border-2 border-feuille/30 bg-feuille-pale p-4" aria-labelledby="titre-paye">
        <h2 id="titre-paye" class="flex items-center gap-2 font-bold text-feuille"><x-icone nom="paiement" /> {{ __('Payée en ligne : :montant', ['montant' => fcfa($p['paye'])]) }}</h2>
        @if ($p['paiement'])
            <p class="mt-1">{{ __('Par :reseau le :date. Rien à payer au retrait.', ['reseau' => $p['paiement']->libelleReseau(), 'date' => $p['paiement']->confirme_le?->translatedFormat('j F à H\hi')]) }}</p>
            @if ($p['paiement']->estSimule())
                <p class="mt-1 text-sm text-cendre">{{ __('Paiement d\'essai : aucun argent n\'a circulé.') }}</p>
            @endif
        @endif
    </section>
@endif
@foreach ($p['remboursements'] as $remboursement)
    <p class="mt-3 rounded-xl bg-voile px-4 py-3">
        @if ($remboursement->estFait())
            {{ __('Remboursé : :montant le :date (:motif).', ['montant' => fcfa($remboursement->montant), 'date' => $remboursement->effectue_le->translatedFormat('j F'), 'motif' => mb_strtolower($remboursement->libelleMotif())]) }}
        @else
            {{ __('Remboursement de :montant en cours (:motif) : la direction du marché vous le renvoie sur le numéro qui a payé.', ['montant' => fcfa($remboursement->montant), 'motif' => mb_strtolower($remboursement->libelleMotif())]) }}
        @endif
    </p>
@endforeach

@if ($p['a_payer'] && $p['dans_panier'])
    <p class="mt-5 rounded-xl bg-mais-pale px-4 py-3">
        {{ __('Vous pouvez payer tout votre panier en une fois avec Mixx by Yas ou Flooz :') }}
        <a class="lien" href="{{ route('commande.suivi', $commande->panier->code) }}">{{ __('ouvrir le panier :code', ['code' => $commande->panier->code]) }}</a>.
    </p>
@elseif ($p['a_payer'])
    <section class="surface mt-5 p-4" aria-labelledby="titre-payer" x-data="{ reseau: @js(old('reseau', '')) }">
        <h2 id="titre-payer" class="flex items-center gap-2 text-lg font-bold"><x-icone nom="paiement" /> {{ __('Payer maintenant : :montant', ['montant' => fcfa($p['a_payer']['montant'])]) }}</h2>
        <p class="text-cendre">{{ __('Avec Mixx by Yas ou Flooz. Vous n\'aurez rien à payer au retrait.') }}</p>
        <form method="post" action="{{ route('commande.payer', $code) }}" class="mt-3 grid gap-3">
            @csrf
            <fieldset>
                <legend class="sr-only">{{ __('Réseau') }}</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (\App\Models\Paiement::RESEAUX as $cle => $libelle)
                        <label class="case justify-center font-semibold" :class="reseau === '{{ $cle }}' && 'border-teinture bg-voile'">
                            <input type="radio" name="reseau" value="{{ $cle }}" x-model="reseau">
                            {{ $libelle }}
                        </label>
                    @endforeach
                </div>
                @error('reseau')<p class="erreur">{{ $message }}</p>@enderror
            </fieldset>
            <div>
                <label for="telephone_paiement" class="etiquette">{{ __('Numéro qui paie') }}</label>
                <input id="telephone_paiement" name="telephone_paiement" type="tel" inputmode="tel" autocomplete="tel" class="champ" placeholder="90 12 34 56"
                    value="{{ old('telephone_paiement') }}" required @error('telephone_paiement') aria-invalid="true" @enderror>
                @error('telephone_paiement')<p class="erreur">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-mais">{{ __('Payer :montant', ['montant' => fcfa($p['a_payer']['montant'])]) }}</button>
            @if ($p['simulation'])
                <p class="text-sm text-cendre">{{ __('Mode essai : aucun argent n\'est prélevé.') }}</p>
            @endif
        </form>
    </section>
@elseif ($p['disponible'] && $p['prix_en_attente']->isNotEmpty())
    <p class="mt-5 rounded-xl bg-voile px-4 py-3">{{ __('Vous pourrez payer en ligne quand :marchands aura fixé le prix de votre liste libre.', ['marchands' => $p['prix_en_attente']->implode(', ')]) }}</p>
@endif

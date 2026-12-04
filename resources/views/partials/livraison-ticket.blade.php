{{-- Livraison à domicile sur le ticket du client (lot 3). Le code de remise ne s'affiche que sur le téléphone qui a commandé. --}}
@use('App\Models\Livraison')
@if ($livraison)
    @php
        $etapes = [Livraison::A_PRENDRE, Livraison::ATTRIBUEE, Livraison::EN_ROUTE, Livraison::LIVREE];
        $rangLivraison = array_search($livraison->statut, $etapes, true);
        $marchandisesAPayer = $livraison->aAvancer();
    @endphp
    <section class="surface mt-5 p-4" aria-labelledby="titre-livraison">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <h2 id="titre-livraison" class="flex items-center gap-2 text-lg font-bold"><x-icone nom="livraison" /> {{ __('Livraison à domicile') }}</h2>
            <span class="badge {{ $livraison->ton() }}">{{ $livraison->libelleStatut() }}</span>
        </div>
        <p class="mt-1">{{ $livraison->quartier?->nom }}, {{ $livraison->adresse }}</p>

        @if ($rangLivraison !== false)
            <ol class="mt-3 grid grid-cols-4 gap-1 text-center text-xs" aria-label="{{ __('Avancement de la livraison') }}">
                @foreach ([__('Recherche d\'un livreur'), __('Chez les marchands'), __('En route'), __('Livrée')] as $i => $etape)
                    <li @if ($i === $rangLivraison) aria-current="step" @endif>
                        <span @class(['mx-auto mb-1 block h-2 rounded-full', 'bg-teinture' => $i <= $rangLivraison, 'bg-trait' => $i > $rangLivraison])></span>
                        <span @class(['font-semibold text-encre' => $i === $rangLivraison, 'text-cendre' => $i !== $rangLivraison])>{{ $etape }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($livraison->livreur && $livraison->estEnCours())
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-voile px-4 py-3">
                <p>{{ __('Votre livreur : :nom', ['nom' => $livraison->livreur->nom_complet]) }}</p>
                <a href="tel:+{{ tel_international($livraison->livreur->telephone) }}" class="btn btn-contour btn-sm bg-white"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler') }}</a>
            </div>
        @endif

        @if ($livraison->estEnCours())
            <p class="mt-3">
                @if ($marchandisesAPayer > 0)
                    {{ __('À payer au livreur : :total (marchandises :marchandises, livraison :frais).', ['total' => fcfa($livraison->aEncaisser()), 'marchandises' => fcfa($marchandisesAPayer), 'frais' => fcfa($livraison->frais)]) }}
                @else
                    {{ __('À payer au livreur : :frais de livraison. Vos marchandises sont payées.', ['frais' => fcfa($livraison->frais)]) }}
                @endif
            </p>
            @if ($voirCode)
                <div class="mt-3 rounded-2xl border-2 border-dashed border-teinture/40 p-4 text-center">
                    <p class="text-sm font-semibold">{{ __('Code de remise') }}</p>
                    <p class="font-titre text-4xl font-extrabold tracking-[0.3em]">{{ $livraison->code_remise }}</p>
                    <p class="mt-1 text-sm">{{ __('Donnez ce code au livreur seulement quand vous avez reçu votre commande.') }}</p>
                </div>
            @else
                <p class="mt-3 text-sm text-cendre">{{ __('Le code de remise s\'affiche sur le téléphone qui a passé la commande, et arrive par SMS quand la livraison part.') }}</p>
            @endif
        @elseif ($livraison->statut === Livraison::LIVREE)
            <p class="mt-3 font-semibold text-feuille">{{ __('Livrée le :date. Merci et à bientôt au marché.', ['date' => $livraison->livree_le->translatedFormat('j F à H\hi')]) }}</p>
        @endif
    </section>
@endif

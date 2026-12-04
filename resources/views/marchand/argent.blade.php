<x-layouts.marchand :titre="__('Mon argent')" actif="argent">
    <section class="rounded-2xl bg-teinture p-5 text-white" aria-labelledby="titre-solde">
        <h2 id="titre-solde" class="text-sm font-semibold text-white/80">{{ __('La direction du marché vous doit') }}</h2>
        <p class="font-titre text-[2.6rem] font-extrabold leading-none">{{ fcfa(max(0, $solde)) }}</p>
        <p class="mt-2 text-white/85">{{ __('Ventes payées en ligne par Mixx by Yas ou Flooz et déjà remises au client. La direction vous les reverse sur votre numéro.') }}</p>
        @if ($commission > 0)
            <p class="mt-1 text-sm text-white/70">{{ __('Frais de paiement retenus par le marché : :taux %.', ['taux' => rtrim(rtrim(number_format($commission, 2, ',', ''), '0'), ',')]) }}</p>
        @endif
    </section>

    @if ($commandesEnAttente > 0)
        <a href="{{ route('marchand.commandes.index') }}" class="mt-3 flex items-center gap-3 rounded-2xl bg-mais-pale px-4 py-3 hover:bg-mais">
            <x-icone nom="paiement" />
            <span class="flex-1">
                <span class="block font-semibold">{{ __('Bientôt : :montant', ['montant' => fcfa($enAttente)]) }}</span>
                <span class="block text-sm">{{ trans_choice('{1} Une commande payée attend d\'être remise au client.|[2,*] :n commandes payées attendent d\'être remises aux clients.', $commandesEnAttente, ['n' => $commandesEnAttente]) }}</span>
            </span>
        </a>
    @endif

    <form method="post" action="{{ route('marchand.argent.numero') }}" class="surface mt-4 grid gap-3 p-4" x-data="{ reseau: @js(old('reseau_paiement', $reseauParDefaut)) }">
        @csrf @method('PUT')
        <h2 class="font-semibold">{{ __('Où recevoir votre argent') }}</h2>
        <div class="grid grid-cols-2 gap-2">
            @foreach (\App\Models\Paiement::RESEAUX as $cle => $libelle)
                <label class="case justify-center font-semibold" :class="reseau === '{{ $cle }}' && 'border-teinture bg-voile'">
                    <input type="radio" name="reseau_paiement" value="{{ $cle }}" x-model="reseau">
                    {{ $libelle }}
                </label>
            @endforeach
        </div>
        <div>
            <label for="numero_paiement" class="etiquette">{{ __('Numéro') }}</label>
            <input id="numero_paiement" name="numero_paiement" type="tel" inputmode="tel" class="champ" required
                value="{{ old('numero_paiement', tel($marchand->numero_paiement ?? auth()->user()->telephone)) }}">
            @error('numero_paiement')<p class="erreur">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-contour">{{ $marchand->numero_paiement ? __('Changer de numéro') : __('Enregistrer ce numéro') }}</button>
    </form>

    <section class="mt-6" aria-labelledby="titre-mouvements">
        <h2 id="titre-mouvements" class="text-lg font-bold">{{ __('Ventes en ligne et reversements') }}</h2>
        @if ($mouvements->isEmpty())
            <p class="surface mt-2 p-4 text-cendre">{{ __('Rien pour l\'instant. Quand un client paie sa commande en ligne, la vente s\'inscrit ici à la remise.') }}</p>
        @else
            <ul class="surface mt-2 divide-y divide-trait">
                @foreach ($mouvements as $mouvement)
                    <li class="flex items-start justify-between gap-3 px-4 py-3">
                        <span class="min-w-0">
                            <span class="block font-medium">{{ $mouvement->libelle }}</span>
                            <span class="block text-sm text-cendre">{{ $mouvement->created_at->translatedFormat('j F Y à H\hi') }}</span>
                        </span>
                        <span @class(['prix whitespace-nowrap', 'text-feuille' => $mouvement->montant > 0])>{{ $mouvement->montant > 0 ? '+' : '−' }} {{ fcfa(abs($mouvement->montant)) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3">{{ $mouvements->links() }}</div>
        @endif
    </section>
</x-layouts.marchand>

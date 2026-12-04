@php
    $options = $marchandises->map(fn ($m) => ['id' => $m->id, 'prix' => $m->prix, 'libelle' => $m->designation.' ('.$m->unite->nom.')'])->values();
@endphp
<x-layouts.marchand :titre="__('Mes ventes')" actif="ventes">
    <section id="nouvelle-vente" class="surface scroll-mt-4 p-4" aria-labelledby="titre-nouvelle"
        x-data="{ mode: '{{ old('designation') ? 'autre' : 'article' }}', options: @js($options), choisi: '{{ old('marchandise_id') }}', quantite: {{ (float) old('quantite', 1) }},
            get prixUnitaire() { const o = this.options.find((x) => String(x.id) === String(this.choisi)); return o ? o.prix : 0; },
            get calcule() { return Math.round(this.prixUnitaire * (Number(this.quantite) || 0)); } }">
        <h1 id="titre-nouvelle" class="text-xl font-bold">{{ __('Vente sur place') }}</h1>
        <p class="text-sm text-cendre">{{ __('Enregistrez ce que vous vendez sans commande : vos chiffres du jour restent justes.') }}</p>

        <div class="mt-3 grid grid-cols-2 gap-1 rounded-xl bg-voile p-1" role="tablist">
            <button type="button" role="tab" :aria-selected="mode === 'article'" @click="mode = 'article'" class="rounded-lg py-2 text-sm font-semibold" :class="mode === 'article' ? 'bg-white text-encre' : 'text-cendre'">{{ __('Une de mes marchandises') }}</button>
            <button type="button" role="tab" :aria-selected="mode === 'autre'" @click="mode = 'autre'" class="rounded-lg py-2 text-sm font-semibold" :class="mode === 'autre' ? 'bg-white text-encre' : 'text-cendre'">{{ __('Autre vente') }}</button>
        </div>

        <form method="post" action="{{ route('marchand.ventes.store') }}" class="mt-4 grid gap-3">
            @csrf
            <template x-if="mode === 'article'">
                <div class="grid gap-3">
                    <div>
                        <label for="vente-marchandise" class="etiquette">{{ __('Marchandise') }}</label>
                        <select id="vente-marchandise" name="marchandise_id" x-model="choisi" class="champ" required>
                            <option value="">{{ __('Choisir') }}</option>
                            <template x-for="o in options" :key="o.id">
                                <option :value="o.id" x-text="o.libelle"></option>
                            </template>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="vente-quantite" class="etiquette">{{ __('Quantité') }}</label>
                            <input id="vente-quantite" name="quantite" type="number" min="0.1" step="any" inputmode="decimal" x-model="quantite" class="champ" required>
                        </div>
                        <div>
                            <label for="vente-montant" class="etiquette">{{ __('Montant encaissé (F)') }}</label>
                            <input id="vente-montant" name="montant" type="number" min="1" step="1" inputmode="numeric" class="champ" :placeholder="calcule || ''">
                        </div>
                    </div>
                    <p class="text-sm text-cendre" x-show="calcule > 0">{{ traduire_html('Au prix affiché : :montant. Laissez le montant vide pour garder ce prix.', ['montant' => html('<span class="prix text-encre" x-text="new Intl.NumberFormat(\'fr-FR\').format(calcule) + \' F\'"></span>')]) }}</p>
                </div>
            </template>
            <template x-if="mode === 'autre'">
                <div class="grid gap-3 sm:grid-cols-[1fr_12rem]">
                    <div>
                        <label for="vente-designation" class="etiquette">{{ __('Ce qui a été vendu') }}</label>
                        <input id="vente-designation" name="designation" value="{{ old('designation') }}" maxlength="120" class="champ" required placeholder="{{ __('ex. 2 tas de gombo') }}">
                    </div>
                    <div>
                        <label for="vente-montant-libre" class="etiquette">{{ __('Montant (F)') }}</label>
                        <input id="vente-montant-libre" name="montant" type="number" min="1" step="1" inputmode="numeric" value="{{ old('montant') }}" class="champ" required>
                    </div>
                </div>
            </template>
            <button class="btn btn-mais">{{ __('Enregistrer la vente') }}</button>
        </form>
    </section>

    @php
        $raccourcis = [
            __("Aujourd'hui") => [now()->toDateString(), now()->toDateString()],
            __('7 jours') => [now()->subDays(6)->toDateString(), now()->toDateString()],
            __('Ce mois') => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            __('Mois dernier') => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        ];
        $periode = [$du->toDateString(), $au->toDateString()];
    @endphp
    <section class="mt-6" aria-labelledby="titre-historique">
        <h2 id="titre-historique" class="text-lg font-bold">{{ __('Historique des ventes') }}</h2>
        <div class="mt-2 flex flex-wrap gap-2" role="group" aria-label="{{ __('Périodes') }}">
            @foreach ($raccourcis as $libelle => [$debut, $fin])
                <a href="{{ route('marchand.ventes.index', ['du' => $debut, 'au' => $fin]) }}" @class(['puce', 'bg-teinture text-white' => $periode === [$debut, $fin]])>{{ $libelle }}</a>
            @endforeach
        </div>
        <form method="get" class="mt-3 grid grid-cols-2 items-end gap-2 sm:grid-cols-[1fr_1fr_auto]">
            <div>
                <label for="du" class="etiquette text-sm">{{ __('Du') }}</label>
                <input id="du" name="du" type="date" value="{{ $du->toDateString() }}" class="champ px-3">
            </div>
            <div>
                <label for="au" class="etiquette text-sm">{{ __('Au') }}</label>
                <input id="au" name="au" type="date" value="{{ $au->toDateString() }}" class="champ px-3">
            </div>
            <button class="btn btn-contour col-span-2 sm:col-span-1">{{ __('Voir cette période') }}</button>
        </form>

        <div class="surface mt-3 p-4">
            <p class="text-sm text-cendre">{{ __('Du :debut au :fin', ['debut' => $du->translatedFormat('j F'), 'fin' => $au->translatedFormat('j F Y')]) }}</p>
            <p class="prix text-[2rem] leading-tight">{{ fcfa($totaux['montant']) }}</p>
            <p class="text-sm text-cendre">{{ trans_choice(':n vente : :commandes par commande, :directes sur place|:n ventes : :commandes par commande, :directes sur place', $totaux['nombre'], ['n' => $totaux['nombre'], 'commandes' => fcfa($totaux['commandes']), 'directes' => fcfa($totaux['directes'])]) }}</p>
            <a href="{{ route('marchand.ventes.export', ['du' => $du->toDateString(), 'au' => $au->toDateString()]) }}" class="btn btn-contour btn-sm mt-3"><x-icone nom="export" :taille="18" /> {{ __('Télécharger pour Excel') }}</a>
        </div>

        @if ($ventes->isEmpty())
            <p class="mt-3 rounded-2xl bg-white p-4 text-cendre">{{ __('Aucune vente sur cette période.') }}</p>
        @else
            <ul class="surface mt-2 divide-y divide-trait">
                @foreach ($ventes as $vente)
                    <li class="flex items-start gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $vente->lignes->map(fn ($l) => qte($l->quantite).' × '.$l->designation)->implode(', ') }}</p>
                            <p class="text-sm text-cendre">
                                {{ $vente->vendu_le->translatedFormat('D j M, H\hi') }}
                                <span class="badge {{ $vente->origine === \App\Models\Vente::COMMANDE ? 'badge-teinture' : 'badge-cendre' }} ml-1">{{ $vente->origine === \App\Models\Vente::COMMANDE ? __('Commande :code', ['code' => $vente->commande?->code]) : __('Sur place') }}</span>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="prix">{{ fcfa($vente->montant) }}</p>
                            @if ($vente->origine === \App\Models\Vente::DIRECTE && $vente->vendu_le->isToday())
                                <form method="post" action="{{ route('marchand.ventes.destroy', $vente) }}" data-confirmer="{{ __('Supprimer cette vente de :montant ?', ['montant' => fcfa($vente->montant)]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-sm text-piment underline">{{ __('Supprimer') }}</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            {{ $ventes->links('partials.pagination') }}
        @endif
    </section>
</x-layouts.marchand>

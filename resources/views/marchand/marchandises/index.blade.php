<x-layouts.marchand :titre="__('Mes marchandises')" actif="marchandises">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ __('Mes marchandises') }}</h1>
        <a href="{{ route('marchand.marchandises.create') }}" class="btn btn-mais btn-sm"><x-icone nom="plus" :taille="18" /> {{ __('Ajouter') }}</a>
    </div>

    @if ($groupes->isEmpty())
        <div class="mt-5 rounded-2xl bg-white p-5">
            <p class="font-semibold">{{ __('Votre vitrine est vide.') }}</p>
            <p class="mt-1 text-cendre">{{ __('Ajoutez ce que vous vendez avec son prix : les clients le trouveront dans la recherche et pourront le commander.') }}</p>
            <a href="{{ route('marchand.marchandises.create') }}" class="btn btn-mais mt-4">{{ __('Ajouter ma première marchandise') }}</a>
        </div>
    @else
        <p class="mt-1 text-cendre">{{ __('Changez les prix et les quantités ici, puis enregistrez en bas de la page : vos prix sont alors confirmés pour :jours jours.', ['jours' => \App\Models\Marche::courant()->delai_prix_jours]) }}</p>

        <form method="post" action="{{ route('marchand.marchandises.rapide') }}" class="pb-20">
            @csrf
            @foreach ($groupes as $nomCategorie => $marchandises)
                <h2 class="mt-5 text-sm font-semibold text-cendre">{{ $nomCategorie }}</h2>
                <ul class="mt-1 grid gap-2">
                    @foreach ($marchandises as $m)
                        <li class="surface p-3 {{ $m->visible ? '' : 'opacity-70' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $m->designation }}</p>
                                    <p class="text-sm text-cendre">
                                        {{ __('le :unite', ['unite' => $m->unite->nom]) }}
                                        @unless ($m->visible) <span class="badge badge-cendre">{{ __('Masquée') }}</span> @endunless
                                        @if ($m->visible && $m->prixAConfirmer()) <span class="badge badge-mais">{{ __('Prix à confirmer') }}</span> @endif
                                        @if (! $m->disponible) <span class="badge badge-piment">{{ __('Épuisée') }}</span>
                                        @elseif ($m->stockBas()) <span class="badge badge-piment">{{ __('Stock bas') }}</span> @endif
                                    </p>
                                </div>
                                <a href="{{ route('marchand.marchandises.edit', $m) }}" class="grid h-10 w-10 flex-none place-items-center rounded-full hover:bg-voile" aria-label="{{ __('Modifier :designation', ['designation' => $m->designation]) }}">
                                    <x-icone nom="modifier" :taille="20" />
                                </a>
                            </div>
                            <div class="mt-2 grid grid-cols-[1fr_1fr_auto] items-end gap-2">
                                <div>
                                    <label for="prix-{{ $m->id }}" class="etiquette text-sm">{{ __('Prix (F)') }}</label>
                                    <input id="prix-{{ $m->id }}" name="m[{{ $m->id }}][prix]" type="number" min="1" step="1" inputmode="numeric" required
                                        value="{{ old('m.'.$m->id.'.prix', $m->prix) }}" class="champ font-semibold">
                                </div>
                                <div>
                                    <label for="qte-{{ $m->id }}" class="etiquette text-sm">{{ __('En stock') }}</label>
                                    <input id="qte-{{ $m->id }}" name="m[{{ $m->id }}][quantite]" type="number" min="0" step="any" inputmode="decimal"
                                        value="{{ old('m.'.$m->id.'.quantite', saisie($m->quantite)) }}" class="champ" placeholder="—">
                                </div>
                                <label class="case min-h-12 px-2.5 text-sm">
                                    <input type="checkbox" name="m[{{ $m->id }}][disponible]" value="1" @checked($m->disponible)>
                                    {{ __('Dispo') }}
                                </label>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endforeach

            <div class="fixed inset-x-0 bottom-[4.75rem] z-20 px-4">
                <div class="mx-auto max-w-3xl">
                    <button class="btn btn-primaire w-full shadow-lg">{{ __('Enregistrer et confirmer mes prix') }}</button>
                </div>
            </div>
        </form>
    @endif
</x-layouts.marchand>

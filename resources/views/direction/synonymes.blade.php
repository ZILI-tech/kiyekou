<x-layouts.direction titre="Synonymes" actif="synonymes">
    <p class="max-w-prose text-cendre">Deux façons de nommer le même produit, dans les deux sens : un client qui tape l'un trouve les marchandises affichées sous l'autre. Ajoutez les noms en langues locales et les orthographes courantes.</p>

    <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="grid content-start gap-5">
            <form method="post" action="{{ route('direction.synonymes.store') }}" class="surface grid gap-3 p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                @csrf
                <x-champ nom="terme" libelle="Ce que tape le client" maxlength="60" requis placeholder="cacahuète" />
                <x-champ nom="equivalent" libelle="Le nom au marché" maxlength="60" requis placeholder="arachide" />
                <button class="btn btn-mais">Ajouter</button>
            </form>

            @if ($synonymes->isEmpty())
                <p class="rounded-2xl bg-white p-5 text-cendre">Le dictionnaire est vide.</p>
            @else
                <div class="surface overflow-x-auto">
                    <table class="tableau">
                        <thead><tr><th scope="col">Ce que tape le client</th><th scope="col">Le nom au marché</th><th scope="col">État</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            @foreach ($synonymes as $s)
                                <tr @class(['opacity-60' => ! $s->actif]) x-data="{ edition: false }">
                                    <td colspan="2" x-show="edition" x-cloak>
                                        <form method="post" action="{{ route('direction.synonymes.update', $s) }}" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                                            @csrf
                                            @method('PUT')
                                            <label class="sr-only" for="terme-{{ $s->id }}">Ce que tape le client</label>
                                            <input id="terme-{{ $s->id }}" name="terme" value="{{ $s->terme }}" class="champ" maxlength="60" required>
                                            <label class="sr-only" for="equivalent-{{ $s->id }}">Le nom au marché</label>
                                            <input id="equivalent-{{ $s->id }}" name="equivalent" value="{{ $s->equivalent }}" class="champ" maxlength="60" required>
                                            <button class="btn btn-primaire btn-sm">Enregistrer</button>
                                        </form>
                                    </td>
                                    <td x-show="! edition" class="font-medium">{{ $s->terme }}</td>
                                    <td x-show="! edition">{{ $s->equivalent }}</td>
                                    <td><span class="badge {{ $s->actif ? 'badge-feuille' : 'badge-cendre' }}">{{ $s->actif ? 'Actif' : 'Désactivé' }}</span></td>
                                    <td class="text-right">
                                        <div class="flex flex-wrap justify-end gap-x-3 gap-y-1">
                                        <button type="button" class="lien text-sm" @click="edition = ! edition" x-text="edition ? 'Annuler' : 'Modifier'"></button>
                                        <form method="post" action="{{ route('direction.synonymes.basculer', $s) }}" class="inline">
                                            @csrf
                                            <button class="text-sm font-semibold underline underline-offset-2">{{ $s->actif ? 'Désactiver' : 'Réactiver' }}</button>
                                        </form>
                                        <form method="post" action="{{ route('direction.synonymes.destroy', $s) }}" class="inline" data-confirmer="Supprimer « {{ $s->terme }} » = « {{ $s->equivalent }} » ?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-sm font-semibold text-piment underline underline-offset-2">Supprimer</button>
                                        </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <aside class="surface self-start p-5">
            <h2 class="text-lg font-bold">Essayer un mot</h2>
            <p class="mt-1 text-sm text-cendre">Voyez ce que trouve un client qui tape ce mot.</p>
            <form method="get" class="mt-3 flex gap-2">
                <label for="essai" class="sr-only">Mot à essayer</label>
                <input id="essai" name="essai" value="{{ $essai }}" class="champ" placeholder="cacahuète">
                <button class="btn btn-contour">Essayer</button>
            </form>
            @if ($essai !== '')
                <p class="mt-3 text-sm"><span class="font-semibold">Cherché :</span> {{ collect($variantes)->map(fn ($mots) => implode(' ', $mots))->implode(', ') ?: 'rien' }}</p>
                @if ($offres->isEmpty())
                    <p class="mt-2 text-sm text-piment">Aucune marchandise en vente ne correspond.</p>
                @else
                    <ul class="mt-2 divide-y divide-trait text-sm">
                        @foreach ($offres as $o)
                            <li class="flex justify-between gap-2 py-1.5"><span>{{ $o->designation }} <span class="text-cendre">({{ $o->marchand->nom_commercial }})</span></span><span class="prix">{{ fcfa($o->prix) }}</span></li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </aside>
    </div>
</x-layouts.direction>

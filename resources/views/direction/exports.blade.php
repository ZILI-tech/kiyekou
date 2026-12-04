<x-layouts.direction titre="Exports" actif="exports">
    <p class="max-w-prose text-cendre">Les fichiers s'ouvrent directement dans Excel (format CSV avec point-virgule).</p>

    <div class="mt-5 grid gap-4 lg:grid-cols-3">
        <section class="surface p-5">
            <h2 class="text-lg font-bold">Recensement des marchands</h2>
            <p class="mt-1 text-cendre">Tous les marchands avec leur classement et leur emplacement. Pour un export filtré, utilisez la liste des marchands.</p>
            <a href="{{ route('direction.marchands.export') }}" class="btn btn-primaire mt-4"><x-icone nom="telecharger" :taille="18" /> Télécharger</a>
        </section>

        @foreach ([['commandes', 'Commandes', 'Code, marchand, statut et montants de chaque commande.'], ['ventes', 'Ventes déclarées', 'Commandes remises et ventes sur place, par marchand.']] as [$cle, $titre, $texte])
            <section class="surface p-5">
                <h2 class="text-lg font-bold">{{ $titre }}</h2>
                <p class="mt-1 text-cendre">{{ $texte }}</p>
                <form method="get" action="{{ route('direction.exports.'.$cle) }}" class="mt-3 grid gap-3">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="{{ $cle }}-du" class="etiquette">Du</label>
                            <input id="{{ $cle }}-du" name="du" type="date" value="{{ $du }}" class="champ" required>
                        </div>
                        <div>
                            <label for="{{ $cle }}-au" class="etiquette">Au</label>
                            <input id="{{ $cle }}-au" name="au" type="date" value="{{ $au }}" class="champ" required>
                        </div>
                    </div>
                    <button class="btn btn-primaire"><x-icone nom="telecharger" :taille="18" /> Télécharger</button>
                </form>
            </section>
        @endforeach
    </div>
</x-layouts.direction>

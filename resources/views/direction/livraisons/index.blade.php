<x-layouts.direction titre="Livraisons à domicile" actif="livraisons">
    @if (! $activee || $quartiers === 0)
        <div class="mb-5 rounded-2xl border-2 border-mais bg-mais-pale p-4">
            <p class="font-semibold">La livraison à domicile n'est pas proposée aux clients.</p>
            <p class="mt-1 max-w-prose text-[0.95rem]">
                @if ($quartiers === 0)Ajoutez les <a class="lien" href="{{ route('direction.listes.index', 'quartiers') }}">quartiers desservis et leurs frais</a>, @endif
                @unless ($activee)activez-la dans les <a class="lien" href="{{ route('direction.parametres') }}#livraison">paramètres du marché</a>, @endunless
                et créez les comptes des <a class="lien" href="{{ route('direction.comptes.create') }}">livreurs</a>.
            </p>
        </div>
    @endif

    <nav class="flex flex-wrap gap-2" aria-label="Livraisons">
        @foreach (['en-cours' => 'En cours', 'livrees' => 'Livrées', 'annulees' => 'Annulées'] as $cle => $libelle)
            <a href="{{ route('direction.livraisons.index', ['onglet' => $cle]) }}" @class(['puce', 'bg-teinture text-white' => $onglet === $cle]) @if ($onglet === $cle) aria-current="page" @endif>{{ $libelle }} ({{ $compteurs[$cle] }})</a>
        @endforeach
    </nav>

    @if ($livraisons->isEmpty())
        <p class="surface mt-4 p-5 text-cendre">Aucune livraison ici pour l'instant.</p>
    @else
        <ul class="mt-4 grid gap-3">
            @foreach ($livraisons as $livraison)
                <li class="surface p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="badge {{ $livraison->ton() }}">{{ $livraison->libelleStatut() }}</span>
                                <a class="lien text-sm" href="{{ route('commande.suivi', $livraison->code()) }}" target="_blank" rel="noopener">{{ $livraison->code() }}</a>
                            </p>
                            <p class="mt-1 font-semibold">{{ $livraison->client_nom }}, {{ tel($livraison->client_telephone) }}</p>
                            <p class="text-sm text-cendre">{{ $livraison->quartier?->nom }}, {{ $livraison->adresse }}</p>
                            <p class="mt-1 text-sm">{{ $livraison->commandes->pluck('marchand.nom_commercial')->unique()->implode(', ') }}</p>
                            @if ($livraison->note_livreur)
                                <p class="mt-2 rounded-xl bg-mais-pale px-3 py-2 text-sm"><span class="font-semibold">Note du livreur :</span> {{ $livraison->note_livreur }}</p>
                            @endif
                            @if ($livraison->motif_annulation)
                                <p class="mt-1 text-sm text-cendre">Motif : {{ $livraison->motif_annulation }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <p class="prix text-lg">{{ fcfa($livraison->frais) }}</p>
                            <p class="text-sm text-cendre">{{ $livraison->livreur ? $livraison->livreur->nom_complet : 'Sans livreur' }}</p>
                            <p class="text-sm text-cendre">{{ $livraison->created_at->translatedFormat('j M, H\hi') }}</p>
                        </div>
                    </div>
                    @if (in_array($livraison->statut, ['a_prendre', 'attribuee'], true))
                        <div class="mt-3 flex flex-wrap items-end gap-x-6 gap-y-3 border-t border-trait pt-3">
                            @if ($livreurs->isNotEmpty())
                                <form method="post" action="{{ route('direction.livraisons.attribuer', $livraison) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    <div>
                                        <label for="livreur-{{ $livraison->id }}" class="etiquette text-sm">{{ $livraison->livreur ? 'Changer de livreur' : 'Confier à' }}</label>
                                        <select id="livreur-{{ $livraison->id }}" name="livreur_id" class="champ">
                                            @foreach ($livreurs as $livreur)
                                                <option value="{{ $livreur->id }}" @selected($livraison->livreur_id === $livreur->id)>{{ $livreur->nom_complet }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button class="btn btn-contour btn-sm">Confier</button>
                                </form>
                            @endif
                            <details>
                                <summary class="cursor-pointer text-sm font-semibold text-piment">Annuler la livraison</summary>
                                <form method="post" action="{{ route('direction.livraisons.annuler', $livraison) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                    @csrf
                                    <div>
                                        <label for="motif-{{ $livraison->id }}" class="etiquette text-sm">Motif, envoyé au client</label>
                                        <input id="motif-{{ $livraison->id }}" name="motif" class="champ" maxlength="200" required placeholder="Aucun livreur disponible">
                                    </div>
                                    <button class="btn btn-piment btn-sm">Annuler</button>
                                </form>
                            </details>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $livraisons->links() }}</div>
    @endif
</x-layouts.direction>

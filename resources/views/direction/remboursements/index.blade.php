<x-layouts.direction titre="Remboursements aux clients" actif="remboursements">
    <p class="max-w-prose text-cendre">Quand une commande payée en ligne est annulée, expire, ou perd un article indisponible, le client doit récupérer son argent. Envoyez-le-lui depuis le compte du marché, sur le numéro qui a payé, puis notez-le ici : le client est prévenu par SMS.</p>

    <section class="mt-5" aria-labelledby="titre-a-faire">
        <h2 id="titre-a-faire" class="text-xl font-bold">À faire ({{ $aFaire->count() }})</h2>
        @if ($aFaire->isEmpty())
            <p class="surface mt-3 p-5 text-cendre">Aucun remboursement en attente.</p>
        @else
            <ul class="mt-3 grid gap-3">
                @foreach ($aFaire as $r)
                    <li class="surface flex flex-wrap items-end justify-between gap-4 p-4">
                        <div class="min-w-0">
                            <p class="prix text-xl">{{ fcfa($r->montant) }}</p>
                            <p class="font-semibold">{{ $r->paiement?->libelleReseau() }} {{ tel($r->telephone) }}</p>
                            <p class="text-sm text-cendre">{{ $r->libelleMotif() }}, commande <a class="lien" href="{{ route('commande.suivi', $r->commande?->code ?? '') }}" target="_blank" rel="noopener">{{ $r->commande?->code }}</a> de {{ $r->commande?->client_nom }}, depuis le {{ $r->created_at->translatedFormat('j F à H\hi') }}</p>
                        </div>
                        <form method="post" action="{{ route('direction.remboursements.effectuer', $r) }}" class="flex flex-wrap items-end gap-2" data-confirmer="Noter le remboursement de {{ fcfa($r->montant) }} au {{ tel($r->telephone) }} comme fait ? Le client recevra un SMS.">
                            @csrf
                            <div>
                                <label for="reference-{{ $r->id }}" class="etiquette text-sm">Référence <span class="font-normal text-cendre">(facultatif)</span></label>
                                <input id="reference-{{ $r->id }}" name="reference" class="champ" maxlength="80" placeholder="N° de transaction">
                            </div>
                            <button class="btn btn-feuille">Remboursement fait</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="titre-faits">
        <h2 id="titre-faits" class="text-xl font-bold">Faits</h2>
        @if ($faits->isEmpty())
            <p class="surface mt-3 p-5 text-cendre">Aucun remboursement fait pour l'instant.</p>
        @else
            <div class="surface mt-3 overflow-x-auto">
                <table class="tableau">
                    <thead><tr><th scope="col">Date</th><th scope="col">Client</th><th scope="col">Motif</th><th scope="col" class="text-right">Montant</th><th scope="col">Par</th></tr></thead>
                    <tbody>
                        @foreach ($faits as $r)
                            <tr>
                                <td class="whitespace-nowrap">{{ $r->effectue_le->translatedFormat('j M Y, H\hi') }}</td>
                                <td>{{ $r->commande?->client_nom }}<span class="block text-sm text-cendre">{{ tel($r->telephone) }}{{ $r->reference ? ', réf. '.$r->reference : '' }}</span></td>
                                <td>{{ $r->libelleMotif() }}<span class="block text-sm text-cendre">{{ $r->commande?->code }}</span></td>
                                <td class="text-right tabular-nums">{{ fcfa($r->montant) }}</td>
                                <td>{{ $r->auteur?->nom_complet }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $faits->links() }}</div>
        @endif
    </section>
</x-layouts.direction>

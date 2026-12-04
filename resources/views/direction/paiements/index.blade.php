@use('App\Models\Paiement')
<x-layouts.direction titre="Paiements Mixx by Yas et Flooz" actif="paiements">
    @if ($simulation)
        <div class="rounded-2xl border-2 border-mais bg-mais-pale p-4">
            <p class="font-semibold">Mode simulation : aucun argent ne circule.</p>
            <p class="mt-1 max-w-prose text-[0.95rem]">Les clients peuvent essayer tout le parcours de paiement ; la validation se fait par un bouton d'essai. Pour encaisser vraiment, branchez votre agrégateur (PayGate Global, FedaPay, CinetPay…) une fois le contrat signé : voir le guide d'installation. Ce mode est refusé sur un serveur en production.</p>
        </div>
    @endif
    @unless ($disponible)
        <p class="mt-3 rounded-2xl bg-voile p-4">Le paiement en ligne est désactivé : les clients paient au retrait. <a class="lien" href="{{ route('direction.parametres') }}#paiement">L'activer dans les paramètres du marché</a>.</p>
    @endunless

    <section class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Chiffres">
        <div class="surface p-4"><p class="text-sm text-cendre">Encaissé ce mois</p><p class="font-titre text-3xl font-bold">{{ fcfa($chiffres['encaisse']) }}</p><p class="text-sm text-cendre">{{ $chiffres['nombre'] }} paiement{{ $chiffres['nombre'] > 1 ? 's' : '' }}</p></div>
        <div class="surface p-4"><p class="text-sm text-cendre">Payé, pas encore remis</p><p class="font-titre text-3xl font-bold">{{ fcfa($chiffres['attente_remise']) }}</p></div>
        <a href="{{ route('direction.reversements.index') }}" class="surface p-4 hover:border-teinture"><p class="text-sm text-cendre">À reverser aux marchands</p><p class="font-titre text-3xl font-bold">{{ fcfa($chiffres['a_reverser']) }}</p><p class="lien text-sm">Reversements</p></a>
        <a href="{{ route('direction.remboursements.index') }}" @class(['surface p-4 hover:border-teinture', 'border-piment' => $chiffres['remboursements'] > 0])><p class="text-sm text-cendre">Remboursements à faire</p><p @class(['font-titre text-3xl font-bold', 'text-piment' => $chiffres['remboursements'] > 0])>{{ $chiffres['remboursements'] }}</p><p class="lien text-sm">Remboursements</p></a>
    </section>

    <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
        <form method="get" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="f-statut" class="etiquette">État</label>
                <select id="f-statut" name="statut" class="champ" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    @foreach ([Paiement::REUSSI => 'Payés', Paiement::EN_ATTENTE => 'En attente', Paiement::ECHOUE => 'Refusés', Paiement::EXPIRE => 'Abandonnés'] as $cle => $libelle)
                        <option value="{{ $cle }}" @selected($statut === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn btn-contour">Filtrer</button></noscript>
        </form>
        <a href="{{ route('direction.paiements.export') }}" class="btn btn-contour"><x-icone nom="export" :taille="20" /> Exporter pour Excel</a>
    </div>

    @if ($paiements->isEmpty())
        <p class="surface mt-3 p-5 text-cendre">Aucun paiement{{ $statut ? ' dans cet état' : '' }} pour l'instant.</p>
    @else
        <div class="surface mt-3 overflow-x-auto">
            <table class="tableau">
                <thead><tr><th scope="col">Date</th><th scope="col">Commande</th><th scope="col">Payeur</th><th scope="col" class="text-right">Montant</th><th scope="col">État</th></tr></thead>
                <tbody>
                    @foreach ($paiements as $paiement)
                        <tr>
                            <td class="whitespace-nowrap">{{ $paiement->created_at->translatedFormat('j M, H\hi') }}</td>
                            <td><a class="lien" href="{{ route('commande.suivi', $paiement->codeObjet()) }}" target="_blank" rel="noopener">{{ $paiement->codeObjet() }}</a>@if ($paiement->panier_id)<span class="text-sm text-cendre"> panier</span>@endif</td>
                            <td class="whitespace-nowrap">{{ $paiement->libelleReseau() }}<span class="block text-sm text-cendre">{{ tel($paiement->telephone) }}</span></td>
                            <td class="text-right tabular-nums">{{ fcfa($paiement->montant) }}</td>
                            <td><span class="badge {{ $paiement->tonStatut() }}">{{ $paiement->libelleStatut() }}</span>@if ($paiement->estSimule())<span class="block text-sm text-cendre">essai</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $paiements->links() }}</div>
    @endif
</x-layouts.direction>

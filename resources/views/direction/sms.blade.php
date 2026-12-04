<x-layouts.direction titre="SMS" actif="sms">
    @if ($pilote === 'journal')
        <div class="rounded-2xl border-2 border-mais bg-mais-pale p-4">
            <p class="font-semibold">Mode journal : les SMS sont préparés, pas envoyés.</p>
            <p class="mt-1 max-w-prose text-[0.95rem]">Chaque SMS que KIYèKOU enverrait apparaît ci-dessous, sans aucun coût. Pour les envoyer vraiment, renseignez l'accès à votre fournisseur de SMS dans le fichier <code>.env</code> du serveur (voir le guide d'installation), puis faites un essai.</p>
        </div>
    @else
        <p class="rounded-2xl bg-feuille-pale p-4 font-semibold text-feuille">Les SMS partent par votre fournisseur. Chaque envoi est noté ci-dessous avec sa réponse.</p>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="grid grid-cols-3 gap-3" aria-label="Ce mois-ci">
            <div class="surface p-4"><p class="text-sm text-cendre">SMS facturés ce mois</p><p class="font-titre text-3xl font-bold">{{ $ceMois['envoyes'] }}</p></div>
            <div class="surface p-4"><p class="text-sm text-cendre">Préparés sans envoi</p><p class="font-titre text-3xl font-bold">{{ $ceMois['simules'] }}</p></div>
            <div class="surface p-4"><p class="text-sm text-cendre">Échecs</p><p @class(['font-titre text-3xl font-bold', 'text-piment' => $ceMois['echecs'] > 0])>{{ $ceMois['echecs'] }}</p></div>
        </section>
        <form method="post" action="{{ route('direction.sms.test') }}" class="surface grid content-start gap-3 p-4">
            @csrf
            <h2 class="font-semibold">Envoyer un SMS de test</h2>
            <div class="flex gap-2">
                <label for="telephone-test" class="sr-only">Numéro</label>
                <input id="telephone-test" name="telephone" type="tel" inputmode="tel" class="champ" placeholder="90 12 34 56" required value="{{ old('telephone') }}">
                <button class="btn btn-contour">Envoyer</button>
            </div>
            @error('telephone')<p class="erreur">{{ $message }}</p>@enderror
        </form>
    </div>

    <form method="get" class="mt-5 flex flex-wrap items-end gap-3">
        <div>
            <label for="f-evenement" class="etiquette">Événement</label>
            <select id="f-evenement" name="evenement" class="champ">
                <option value="">Tous</option>
                @foreach ($evenements as $cle => [$libelle])
                    <option value="{{ $cle }}" @selected(request('evenement') === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-statut" class="etiquette">État</label>
            <select id="f-statut" name="statut" class="champ">
                <option value="">Tous</option>
                <option value="envoye" @selected(request('statut') === 'envoye')>Envoyé</option>
                <option value="simule" @selected(request('statut') === 'simule')>Préparé, non envoyé</option>
                <option value="echec" @selected(request('statut') === 'echec')>Échec</option>
            </select>
        </div>
        <button class="btn btn-primaire">Filtrer</button>
    </form>

    <div class="surface mt-3 overflow-x-auto">
        <table class="tableau">
            <thead><tr><th scope="col">Date</th><th scope="col">Numéro</th><th scope="col">Événement</th><th scope="col">Message</th><th scope="col">État</th></tr></thead>
            <tbody>
                @forelse ($envois as $sms)
                    <tr>
                        <td class="whitespace-nowrap text-sm">{{ $sms->created_at->translatedFormat('j M, H\hi') }}</td>
                        <td class="whitespace-nowrap">{{ tel($sms->telephone) }}</td>
                        <td class="text-sm">{{ $evenements[$sms->evenement][0] ?? $sms->evenement }}</td>
                        <td class="min-w-[22rem] text-sm">
                            {{ $sms->message }}
                            <span class="block text-cendre">{{ $sms->segments }} SMS, {{ mb_strlen($sms->message) }} caractères</span>
                            @if ($sms->statut === 'echec' && $sms->reponse)<span class="block text-piment">{{ $sms->reponse }}</span>@endif
                        </td>
                        <td><span class="badge {{ $sms->tonStatut() }}">{{ $sms->libelleStatut() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-cendre">Aucun SMS pour l'instant.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $envois->links('partials.pagination') }}
</x-layouts.direction>

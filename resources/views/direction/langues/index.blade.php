<x-layouts.direction titre="Langues" actif="langues">
    <div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
        <section aria-labelledby="titre-demarche" class="max-w-prose">
            <h2 id="titre-demarche" class="sr-only">Comment ajouter une langue</h2>
            <p class="text-cendre">Le site public, le compte client et les espaces marchand et livreur peuvent s'afficher dans les langues du marché. Le français reste la langue source : un texte pas encore traduit s'affiche en français.</p>
            <ol class="mt-3 grid gap-1.5 text-[0.95rem]">
                <li><span class="font-semibold">1. Ajoutez la langue</span> avec son code, ici à droite.</li>
                <li><span class="font-semibold">2. Faites traduire les {{ $total }} textes</span> : saisissez-les sur la page « Traduire », ou téléchargez le fichier pour les traducteurs et importez-le une fois rempli.</li>
                <li><span class="font-semibold">3. Relisez sur le site</span> avec « Voir le site dans cette langue », avant de la proposer.</li>
                <li><span class="font-semibold">4. Activez-la</span> : elle apparaît dans le choix de langue, en haut de chaque page.</li>
            </ol>
            <p class="mt-3 text-sm text-cendre">L'espace direction, l'espace agent, les SMS et les fichiers d'export restent en français.</p>
        </section>

        <form method="post" action="{{ route('direction.langues.store') }}" class="surface grid content-start gap-3 p-4" aria-labelledby="titre-ajout">
            @csrf
            <h2 id="titre-ajout" class="font-bold">Ajouter une langue</h2>
            <x-champ nom="nom" libelle="Nom, écrit dans cette langue" requis maxlength="60" placeholder="Kabɩyɛ"
                aide="C'est ce nom que les visiteurs verront dans le choix de langue." />
            <div>
                <label for="code" class="etiquette">Code de la langue</label>
                <input id="code" name="code" value="{{ old('code') }}" required maxlength="6" class="champ font-mono" list="codes-langues" autocomplete="off" placeholder="kbp" aria-describedby="code-aide">
                <datalist id="codes-langues">
                    <option value="ee">Éwé</option>
                    <option value="kbp">Kabiyè</option>
                    <option value="kdh">Tem (kotokoli)</option>
                    <option value="gej">Mina (gen)</option>
                </datalist>
                <p id="code-aide" class="aide mt-1">Code ISO 639 : ee pour l'éwé, kbp pour le kabiyè, kdh pour le tem.</p>
                @error('code')<p class="erreur">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primaire"><x-icone nom="plus" :taille="20" /> Ajouter</button>
        </form>
    </div>

    @if (session('ecarts'))
        <div class="mt-5 rounded-2xl border border-mais bg-mais-pale p-4" role="status">
            <p class="font-semibold">Lignes du fichier écartées, à vérifier :</p>
            <ul class="mt-1 list-disc pl-5 text-sm">
                @foreach (session('ecarts') as $ecart)<li>{{ $ecart }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if ($langues->isEmpty())
        <div class="surface mt-6 p-6">
            <p class="font-semibold">Aucune langue ajoutée pour l'instant.</p>
            <p class="mt-1 text-cendre">Le site s'affiche en français. Ajoutez une langue pour commencer sa traduction : elle ne sera visible des visiteurs qu'une fois activée.</p>
        </div>
    @else
        <ul class="mt-6 grid gap-3">
            @foreach ($langues as $langue)
                @php($p = $langue->progression)
                <li class="surface p-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="text-xl font-bold" lang="{{ $langue->code }}">{{ $langue->nom }}</span>
                                <span class="font-mono text-sm text-cendre">{{ $langue->code }}</span>
                                @if ($langue->actif)
                                    <span class="badge badge-feuille">Proposée aux visiteurs</span>
                                @else
                                    <span class="badge badge-cendre">Pas encore proposée</span>
                                @endif
                            </p>
                            <div class="mt-3 w-72 max-w-full">
                                <div class="flex justify-between text-sm"><span>{{ $p['faits'] }} textes traduits sur {{ $p['total'] }}</span><span class="font-semibold">{{ $p['pourcentage'] }} %</span></div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-trait" role="progressbar" aria-valuenow="{{ $p['pourcentage'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avancement de la traduction">
                                    <div class="h-full rounded-full bg-teinture" style="width: {{ $p['pourcentage'] }}%"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('direction.langues.textes', $langue) }}" class="btn btn-primaire btn-sm"><x-icone nom="modifier" :taille="18" /> Traduire</a>
                            <form method="post" action="{{ route('direction.langues.apercu', $langue) }}" target="_blank">
                                @csrf
                                <button class="btn btn-contour btn-sm"><x-icone nom="langue" :taille="18" /> Voir le site dans cette langue</button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-3 border-t border-trait pt-4 md:grid-cols-3">
                        <div>
                            <p class="text-sm font-semibold">Fichier pour les traducteurs</p>
                            <p class="aide">Une ligne par texte : le français, puis la traduction à écrire.</p>
                            <a href="{{ route('direction.langues.export', $langue) }}" class="btn btn-contour btn-sm mt-2"><x-icone nom="export" :taille="18" /> Télécharger</a>
                        </div>
                        <form method="post" action="{{ route('direction.langues.import', $langue) }}" enctype="multipart/form-data">
                            @csrf
                            <label for="fichier-{{ $langue->id }}" class="text-sm font-semibold">Importer le fichier rempli</label>
                            <p class="aide">Les lignes sans traduction ne changent rien.</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <input id="fichier-{{ $langue->id }}" name="fichier" type="file" accept=".csv,text/csv" required class="champ min-h-0 max-w-[14rem] py-1.5 text-sm">
                                <button class="btn btn-contour btn-sm">Importer</button>
                            </div>
                        </form>
                        <details>
                            <summary class="cursor-pointer text-sm font-semibold">Réglages de la langue</summary>
                            <form method="post" action="{{ route('direction.langues.update', $langue) }}" class="mt-2 grid gap-2">
                                @csrf
                                @method('PUT')
                                <x-champ nom="nom" libelle="Nom" :valeur="$langue->nom" requis maxlength="60" :id="'nom-'.$langue->id" />
                                <x-champ nom="ordre" libelle="Ordre dans le choix de langue" type="number" :valeur="$langue->ordre" min="0" max="999" :id="'ordre-'.$langue->id" />
                                <label class="case text-sm">
                                    <input type="checkbox" name="actif" value="1" @checked($langue->actif)>
                                    <span>Proposer cette langue aux visiteurs @if ($p['pourcentage'] < 80)<span class="block text-cendre">Traduite à {{ $p['pourcentage'] }} % : le reste s'affichera en français.</span>@endif</span>
                                </label>
                                <button class="btn btn-primaire btn-sm">Enregistrer</button>
                            </form>
                            <form method="post" action="{{ route('direction.langues.destroy', $langue) }}" class="mt-3" data-confirmer="Supprimer « {{ $langue->nom }} » et ses {{ $p['faits'] }} traductions ? Elles ne pourront pas être récupérées, sauf depuis un fichier téléchargé.">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm font-semibold text-piment underline underline-offset-2">Supprimer la langue et ses traductions</button>
                            </form>
                        </details>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.direction>

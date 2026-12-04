{{--
    Fiche marchand en quatre étapes, partagée par :
    - l'auto-inscription (mode « inscription ») ;
    - l'inscription et la correction par un agent ou la direction (mode « agent ») ;
    - la modification par le marchand lui-même (mode « fiche »).
--}}
@php
    $etapeDuChamp = [
        'nom' => 1, 'prenoms' => 1, 'sexe' => 1, 'telephone' => 1, 'whatsapp' => 1, 'telephone2' => 1, 'photo' => 1,
        'nom_commercial' => 2, 'categories' => 2, 'installation' => 2, 'secteurs' => 2, 'types_vente' => 2,
        'type_statut' => 2, 'je_vends_aussi' => 2, 'description' => 2, 'jours_presence' => 2, 'horaires' => 2,
        'zone_id' => 3, 'allee' => 3, 'numero_emplacement' => 3, 'repere' => 3, 'latitude' => 3, 'longitude' => 3,
        'precision_gps' => 3, 'photo_emplacement' => 3,
    ];
    $doublons = session('doublons', []);
    $etapeInitiale = $errors->any()
        ? collect($errors->keys())->map(fn ($cle) => $etapeDuChamp[explode('.', $cle)[0]] ?? 4)->min()
        : ($doublons !== [] ? 4 : 1);
    $v = fn (string $cle, $defaut = null) => old($cle, $valeurs[$cle] ?? $defaut);
    $coches = fn (string $cle) => array_map('intval', (array) old($cle, $valeurs[$cle] ?? []));
    $nomsEtapes = [__('Identité'), __('Activité'), __('Emplacement'), $mode === 'inscription' ? __('Compte') : __('Finaliser')];
    // Les textes propres au mode « agent » restent en français : l'espace agent n'est pas traduit.
@endphp

<form method="post" action="{{ $action }}" enctype="multipart/form-data" novalidate
    x-data="etapes({{ $etapeInitiale }}, 4)" @submit="envoyer($event)" class="scroll-mt-4">
    @csrf
    @if (($methode ?? 'POST') === 'PUT')
        @method('PUT')
    @endif

    <ol class="mb-5 grid grid-cols-4 gap-1.5" aria-label="{{ __('Étapes de la fiche') }}">
        @foreach ($nomsEtapes as $i => $nomEtape)
            <li>
                <button type="button" class="w-full text-left" @click="{{ $i + 1 }} < etape ? etape = {{ $i + 1 }} : null"
                    :aria-current="etape === {{ $i + 1 }} ? 'step' : null">
                    <span class="block h-1.5 rounded-full" :class="etape >= {{ $i + 1 }} ? 'bg-teinture' : 'bg-trait'"></span>
                    <span class="mt-1 block text-[0.8rem]" :class="etape === {{ $i + 1 }} ? 'font-semibold text-encre' : 'text-cendre'">{{ $i + 1 }}. {{ $nomEtape }}</span>
                </button>
            </li>
        @endforeach
    </ol>

    {{-- 1. Identité --}}
    <section data-etape="1" x-show="etape === 1" @if ($etapeInitiale !== 1) x-cloak @endif class="grid gap-4">
        <h2 class="text-xl font-bold">{{ $mode === 'fiche' ? __('Vous') : ($mode === 'agent' ? 'Le marchand' : __('Qui êtes-vous ?')) }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-champ nom="nom" :libelle="__('Nom')" :valeur="$valeurs['nom'] ?? null" requis maxlength="60" autocomplete="family-name" />
            <x-champ nom="prenoms" :libelle="__('Prénoms')" :valeur="$valeurs['prenoms'] ?? null" requis maxlength="80" autocomplete="given-name" />
        </div>
        <fieldset data-groupe-requis>
            <legend class="etiquette">{{ __('Vous êtes') }}</legend>
            <div class="grid grid-cols-2 gap-2">
                <label class="case"><input type="radio" name="sexe" value="F" @checked($v('sexe') === 'F')> {{ __('Une revendeuse') }}</label>
                <label class="case"><input type="radio" name="sexe" value="M" @checked($v('sexe') === 'M')> {{ __('Un revendeur') }}</label>
            </div>
            <p data-message hidden class="erreur">{{ __('Choisissez revendeuse ou revendeur.') }}</p>
            @error('sexe')<p class="erreur">{{ $message }}</p>@enderror
        </fieldset>
        <x-champ nom="telephone" :libelle="__('Téléphone')" type="tel" :valeur="isset($valeurs['telephone']) ? tel($valeurs['telephone']) : null" requis inputmode="tel" autocomplete="tel" placeholder="90 12 34 56"
            :aide="$mode === 'agent' ? 'Le marchand se connectera avec ce numéro.' : __('Il sert à vous connecter à KIYèKOU.')" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-champ nom="whatsapp" :libelle="__('Numéro WhatsApp')" type="tel" :valeur="isset($valeurs['whatsapp']) ? tel($valeurs['whatsapp']) : null" inputmode="tel" />
            <x-champ nom="telephone2" :libelle="__('Second numéro')" type="tel" :valeur="isset($valeurs['telephone2']) ? tel($valeurs['telephone2']) : null" inputmode="tel" />
        </div>
        <div>
            <label for="photo" class="etiquette">{{ __('Photo') }} <span class="font-normal text-cendre">{{ __('(facultatif)') }}</span></label>
            <div class="flex items-center gap-3">
                <img id="apercu-photo" src="{{ photo_url($valeurs['photo'] ?? null) }}" alt="" @if (empty($valeurs['photo'])) hidden @endif class="h-16 w-16 rounded-xl object-cover">
                <input id="photo" name="photo" type="file" accept="image/*" capture="user" data-compresser data-apercu="#apercu-photo" class="champ">
            </div>
            @error('photo')<p class="erreur">{{ $message }}</p>@enderror
        </div>
        <button type="button" class="btn btn-primaire mt-2 w-full sm:w-auto" @click="suivante()">{{ __('Continuer') }}</button>
    </section>

    {{-- 2. Activité --}}
    <section data-etape="2" x-show="etape === 2" @if ($etapeInitiale !== 2) x-cloak @endif class="grid gap-5">
        <h2 class="text-xl font-bold">{{ $mode === 'agent' ? 'Ce que le marchand vend' : __('Ce que vous vendez') }}</h2>
        <x-champ nom="nom_commercial" :libelle="__('Nom de la boutique ou de l\'étal')" :valeur="$valeurs['nom_commercial'] ?? null" maxlength="80"
            :aide="$mode === 'agent' ? 'Le nom que voient les clients, par exemple « Étal Ama, céréales ». Sans nom, on affiche celui du marchand.' : __('Le nom que voient les clients, par exemple « Étal Ama, céréales ». Sans nom, on affiche le vôtre.')" />

        <fieldset data-groupe-requis>
            <legend class="etiquette">{{ __('Catégories de marchandises') }}</legend>
            <div class="grid gap-2">
                @foreach ($categories as $categorie)
                    <label class="case"><input type="checkbox" name="categories[]" value="{{ $categorie->id }}" @checked(in_array($categorie->id, $coches('categories'), true))>
                        <span aria-hidden="true">{{ $categorie->pictogramme }}</span> {{ $categorie->nom }}</label>
                    @if ($categorie->enfants->isNotEmpty())
                        <div class="ml-6 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($categorie->enfants as $enfant)
                                <label class="case text-[0.95rem]"><input type="checkbox" name="categories[]" value="{{ $enfant->id }}" @checked(in_array($enfant->id, $coches('categories'), true))> {{ $enfant->nom }}</label>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
            <p data-message hidden class="erreur">{{ __('Choisissez au moins une catégorie.') }}</p>
            @error('categories')<p class="erreur">{{ $message }}</p>@enderror
        </fieldset>

        <fieldset data-groupe-requis>
            <legend class="etiquette">{{ __('Le point de vente') }}</legend>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach ($installations as $installation)
                    <label class="case"><input type="radio" name="installation" value="{{ $installation->value }}" @checked($v('installation') === $installation->value)> {{ $installation->libelle() }}</label>
                @endforeach
            </div>
            <p data-message hidden class="erreur">{{ __('Choisissez le type de point de vente.') }}</p>
            @error('installation')<p class="erreur">{{ $message }}</p>@enderror
        </fieldset>

        <fieldset data-groupe-requis>
            <legend class="etiquette">{{ __('Secteur') }}</legend>
            <div class="grid gap-2">
                @foreach ($secteurs as $secteur)
                    <label class="case"><input type="checkbox" name="secteurs[]" value="{{ $secteur->id }}" @checked(in_array($secteur->id, $coches('secteurs'), true))>
                        <span><span class="font-medium">{{ $secteur->nom }}</span>@if ($secteur->description)<span class="block text-sm text-cendre">{{ $secteur->description }}</span>@endif</span></label>
                @endforeach
            </div>
            <p data-message hidden class="erreur">{{ __('Choisissez au moins un secteur.') }}</p>
            @error('secteurs')<p class="erreur">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid gap-5 sm:grid-cols-2">
            <fieldset data-groupe-requis>
                <legend class="etiquette">{{ __('Mode de vente') }}</legend>
                <div class="grid gap-2">
                    @foreach ($typesVente as $type)
                        <label class="case"><input type="checkbox" name="types_vente[]" value="{{ $type->id }}" @checked(in_array($type->id, $coches('types_vente'), true))> {{ $type->nom }}</label>
                    @endforeach
                </div>
                <p data-message hidden class="erreur">{{ __('Choisissez au moins un mode de vente.') }}</p>
                @error('types_vente')<p class="erreur">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset data-groupe-requis>
                <legend class="etiquette">{{ __('Statut') }}</legend>
                <div class="grid gap-2">
                    @foreach ($typesStatut as $type)
                        <label class="case"><input type="radio" name="type_statut" value="{{ $type->id }}" @checked((int) $v('type_statut') === $type->id)> {{ $type->nom }}</label>
                    @endforeach
                </div>
                <p data-message hidden class="erreur">{{ __('Choisissez le statut.') }}</p>
                @error('type_statut')<p class="erreur">{{ $message }}</p>@enderror
            </fieldset>
        </div>

        <x-champ nom="je_vends_aussi" :libelle="__('Vend aussi, sans l\'afficher')" type="textarea" :valeur="$valeurs['je_vends_aussi'] ?? null" maxlength="500" rows="2"
            :aide="__('Ces mots aident les clients à vous trouver dans la recherche, par exemple « mil, sorgho, fonio ».')" />

        <fieldset>
            <legend class="etiquette">{{ __('Jours de présence au marché') }}</legend>
            <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                @foreach ($jours as $cle => $jour)
                    <label class="case justify-center px-2 text-[0.95rem]"><input type="checkbox" name="jours_presence[]" value="{{ $cle }}" @checked(in_array($cle, (array) $v('jours_presence', []), true))> {{ mb_substr(__($jour), 0, 3) }}</label>
                @endforeach
            </div>
        </fieldset>
        <x-champ nom="horaires" :libelle="__('Horaires')" :valeur="$valeurs['horaires'] ?? null" maxlength="60" placeholder="7 h – 18 h" />

        <div class="flex gap-2">
            <button type="button" class="btn btn-contour" @click="precedente()">{{ __('Retour') }}</button>
            <button type="button" class="btn btn-primaire flex-1 sm:flex-none" @click="suivante()">{{ __('Continuer') }}</button>
        </div>
    </section>

    {{-- 3. Emplacement : zone, repère en clair et position GPS --}}
    <section data-etape="3" x-show="etape === 3" @if ($etapeInitiale !== 3) x-cloak @endif class="grid gap-4">
        <h2 class="text-xl font-bold">{{ __('Où se trouve le point de vente') }}</h2>
        <div>
            <label for="zone_id" class="etiquette">{{ __('Zone du marché') }}</label>
            <select id="zone_id" name="zone_id" class="champ" required>
                <option value="">{{ __('Choisir la zone') }}</option>
                @foreach ($zones as $zone)
                    <option value="{{ $zone->id }}" @selected((int) $v('zone_id') === $zone->id)>{{ $zone->nom }}</option>
                @endforeach
            </select>
            @error('zone_id')<p class="erreur">{{ $message }}</p>@enderror
        </div>

        <div class="surface overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 p-3">
                <button type="button" id="bouton-gps" class="btn btn-mais"><x-icone nom="position" /> {{ $mode === 'agent' ? 'Je suis devant le point de vente' : __('Je suis à mon emplacement') }}</button>
                <p id="etat-gps" class="etat-gps text-sm" aria-live="polite">{{ __('Ou touchez le plan pour placer l\'épingle.') }}</p>
            </div>
            <div data-carte="saisie" data-champ-lat="#latitude" data-champ-lng="#longitude" data-champ-precision="#precision_gps"
                data-etat="#etat-gps" data-bouton="#bouton-gps" data-centre-lat="{{ $marche->latitude }}" data-centre-lng="{{ $marche->longitude }}" data-zoom="{{ $marche->zoom }}"
                class="h-72 w-full bg-voile" role="application" aria-label="{{ __('Plan pour placer l\'emplacement') }}"></div>
            <input type="hidden" id="latitude" name="latitude" value="{{ $v('latitude') }}" data-requis="#message-gps">
            <input type="hidden" id="longitude" name="longitude" value="{{ $v('longitude') }}">
            <input type="hidden" id="precision_gps" name="precision_gps" value="{{ $v('precision_gps') }}">
        </div>
        <p id="message-gps" hidden class="erreur">{{ __('Placez l\'emplacement : appuyez sur le bouton jaune ou touchez le plan.') }}</p>
        @error('latitude')<p class="erreur">{{ $message }}</p>@enderror

        <div class="grid gap-4 sm:grid-cols-2">
            <x-champ nom="allee" :libelle="__('Allée ou rangée')" :valeur="$valeurs['allee'] ?? null" maxlength="60" />
            <x-champ nom="numero_emplacement" :libelle="__('Numéro d\'emplacement')" :valeur="$valeurs['numero_emplacement'] ?? null" maxlength="60" />
        </div>
        <x-champ nom="repere" :libelle="__('Repère')" :valeur="$valeurs['repere'] ?? null" maxlength="200" :placeholder="__('Face au hangar des poissons')"
            :aide="__('Indiquez au moins un repère : l\'allée, le numéro ou une description.')" />
        <div>
            <label for="photo_emplacement" class="etiquette">{{ __('Photo du point de vente') }} <span class="font-normal text-cendre">{{ __('(facultatif)') }}</span></label>
            <div class="flex items-center gap-3">
                <img id="apercu-emplacement" src="{{ photo_url($valeurs['photo_emplacement'] ?? null) }}" alt="" @if (empty($valeurs['photo_emplacement'])) hidden @endif class="h-16 w-16 rounded-xl object-cover">
                <input id="photo_emplacement" name="photo_emplacement" type="file" accept="image/*" capture="environment" data-compresser data-apercu="#apercu-emplacement" class="champ">
            </div>
        </div>

        <div class="flex gap-2">
            <button type="button" class="btn btn-contour" @click="precedente()">{{ __('Retour') }}</button>
            <button type="button" class="btn btn-primaire flex-1 sm:flex-none" @click="suivante()">{{ __('Continuer') }}</button>
        </div>
    </section>

    {{-- 4. Compte ou finalisation --}}
    <section data-etape="4" x-show="etape === 4" @if ($etapeInitiale !== 4) x-cloak @endif class="grid gap-4">
        @if ($mode === 'inscription')
            <h2 class="text-xl font-bold">{{ __('Votre code secret') }}</h2>
            <p class="text-cendre">{{ __('Six chiffres, à garder pour vous. Vous vous connecterez avec votre numéro de téléphone et ce code.') }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-champ nom="code" :libelle="__('Code secret')" type="password" requis inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" />
                <x-champ nom="code_confirmation" :libelle="__('Le même code, encore une fois')" type="password" requis inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" />
            </div>
        @else
            <h2 class="text-xl font-bold">{{ __('Derniers détails') }}</h2>
            @if ($mode === 'agent' && empty($valeurs['nom']))
                <p class="rounded-xl bg-voile p-3">Un code secret à 6 chiffres sera créé à l'enregistrement. Remettez-le au marchand avec son numéro de connexion.</p>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                @if ($mode === 'agent')
                    <x-champ nom="numero_attribue" libelle="Numéro d'emplacement attribué par la direction" :valeur="$valeurs['numero_attribue'] ?? null" maxlength="50" />
                @endif
                <x-champ nom="nif" :libelle="__('NIF (marchands formels)')" :valeur="$valeurs['nif'] ?? null" maxlength="50" />
            </div>
        @endif

        <label class="case">
            <input type="checkbox" name="contact_public" value="1" @checked((bool) $v('contact_public', true))>
            <span>{{ __('Afficher le téléphone et WhatsApp sur la vitrine, pour que les clients puissent appeler') }}</span>
        </label>

        @if ($mode === 'inscription')
            <label class="case">
                <input type="checkbox" name="cgu" value="1" required @checked(old('cgu'))>
                <span>{{ __('J\'accepte que mes informations soient enregistrées par la direction du marché et affichées sur KIYèKOU.') }}</span>
            </label>
            @error('cgu')<p class="erreur">{{ $message }}</p>@enderror
        @endif

        @if ($doublons !== [])
            <div class="rounded-2xl border-2 border-mais bg-mais-pale p-4" role="alert">
                <p class="flex items-center gap-2 font-semibold"><x-icone nom="alerte" :taille="20" /> Ce marchand est peut-être déjà inscrit dans cette zone</p>
                <ul class="mt-2 grid gap-2">
                    @foreach ($doublons as $d)
                        <li class="rounded-xl bg-white p-3 text-[0.95rem]">
                            <span class="block font-semibold">{{ $d['nom_commercial'] }}</span>
                            <span class="block text-cendre">{{ $d['personne'] }}, {{ $d['telephone'] }}@if ($d['emplacement']), {{ $d['emplacement'] }}@endif ({{ mb_strtolower($d['statut']) }})</span>
                            @if (auth()->user()->estDirection())
                                <a href="{{ route('direction.marchands.show', $d['id']) }}" class="lien text-sm" target="_blank">Voir sa fiche</a>
                            @else
                                <a href="{{ route('agent.marchands.edit', $d['id']) }}" class="lien text-sm" target="_blank">Voir sa fiche</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-[0.95rem]">S'il s'agit de la même personne, corrigez plutôt sa fiche. Sinon, confirmez ci-dessous.</p>
                <label class="case mt-2 bg-white">
                    <input type="checkbox" name="doublon_verifie" value="1" required>
                    <span>J'ai vérifié : c'est un autre marchand</span>
                </label>
            </div>
        @endif

        <div class="flex gap-2">
            <button type="button" class="btn btn-contour" @click="precedente()">{{ __('Retour') }}</button>
            <button type="submit" class="btn btn-mais flex-1 sm:flex-none">{{ $libelleEnvoi }}</button>
        </div>
    </section>
</form>

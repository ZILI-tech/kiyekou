<x-layouts.direction titre="Paramètres du marché" actif="parametres">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <form method="post" action="{{ route('direction.parametres.update') }}" enctype="multipart/form-data" class="grid gap-5 lg:grid-cols-2">
        @csrf
        @method('PUT')

        <section class="surface grid content-start gap-4 self-start p-5">
            <h2 class="text-lg font-bold">Présentation</h2>
            <x-champ nom="nom" libelle="Nom du marché" :valeur="$marche->nom" requis maxlength="120" />
            <x-champ nom="ville" libelle="Ville" :valeur="$marche->ville" maxlength="80" />
            <x-champ nom="presentation" libelle="Texte de présentation" type="textarea" :valeur="$marche->presentation" maxlength="2000" rows="5" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-champ nom="jours_ouverture" libelle="Jours d'ouverture" :valeur="$marche->jours_ouverture" maxlength="120" placeholder="Tous les jours, sauf le dimanche" />
                <x-champ nom="horaires" libelle="Horaires" :valeur="$marche->horaires" maxlength="120" placeholder="De 6 h 30 à 18 h 30" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-champ nom="telephone_contact" libelle="Téléphone de la direction" type="tel" :valeur="tel($marche->telephone_contact)" inputmode="tel" />
                <x-champ nom="email_contact" libelle="E-mail de la direction" type="email" :valeur="$marche->email_contact" maxlength="120" />
            </div>
            <div>
                <label for="photo" class="etiquette">Photo du marché <span class="font-normal text-cendre">(facultatif)</span></label>
                <img id="apercu-marche" src="{{ photo_url($marche->photo) }}" alt="" @unless ($marche->photo) hidden @endunless class="mb-2 aspect-[16/7] w-full rounded-xl object-cover">
                <input id="photo" name="photo" type="file" accept="image/*" data-compresser data-apercu="#apercu-marche" class="champ">
            </div>
        </section>

        <div class="grid content-start gap-5">
            <section class="surface overflow-hidden">
                <div class="p-5 pb-3">
                    <h2 class="text-lg font-bold">Position du marché</h2>
                    <p class="text-cendre">Touchez le plan pour placer le centre du marché : les cartes s'ouvrent à cet endroit.</p>
                    <button type="button" id="gps-marche" class="btn btn-contour btn-sm mt-2"><x-icone nom="position" :taille="18" /> Utiliser ma position</button>
                    <p id="etat-marche" class="etat-gps mt-1 text-sm" aria-live="polite"></p>
                </div>
                <div data-carte="saisie" data-champ-lat="#latitude" data-champ-lng="#longitude" data-etat="#etat-marche" data-bouton="#gps-marche"
                    data-centre-lat="{{ $marche->latitude }}" data-centre-lng="{{ $marche->longitude }}" data-zoom="{{ $marche->zoom }}" class="h-72 w-full bg-voile"></div>
                <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude', $marche->latitude) }}">
                <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude', $marche->longitude) }}">
                <div class="p-5 pt-3">
                    <x-champ nom="zoom" libelle="Niveau de zoom des cartes (12 à 19)" type="number" :valeur="$marche->zoom" requis min="12" max="19" class="max-w-xs" />
                </div>
            </section>

            <section class="surface grid gap-4 p-5">
                <h2 class="text-lg font-bold">Règles des commandes</h2>
                <x-champ nom="delai_expiration_heures" libelle="Délai de retrait, en heures" type="number" :valeur="$marche->delai_expiration_heures" requis min="1" max="720"
                    aide="Une commande non retirée dans ce délai passe « Expirée » (48 h proposé)." />
                <x-champ nom="max_commandes_ouvertes" libelle="Commandes en cours par numéro de client" type="number" :valeur="$marche->max_commandes_ouvertes" requis min="1" max="50"
                    aide="Limite les fausses commandes (3 proposé). Un panier chez plusieurs marchands compte pour une." />
                <x-champ nom="alerte_expiration_heures" libelle="Alerte avant l'expiration, en heures" type="number" :valeur="$marche->alerte_expiration_heures" requis min="0" max="72"
                    aide="Le marchand et le client sont prévenus ce nombre d'heures avant l'expiration (6 proposé, 0 pour ne pas prévenir)." />
                <x-champ nom="delai_prix_jours" libelle="Prix « à confirmer » après, en jours" type="number" :valeur="$marche->delai_prix_jours" requis min="1" max="90"
                    aide="Un prix inchangé depuis ce délai s'affiche « à confirmer » et sort de l'assistant budget (14 proposé)." />
            </section>

            <section id="paiement" class="surface grid gap-3 p-5" aria-labelledby="titre-paiement">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="titre-paiement" class="text-lg font-bold">Paiement Mixx by Yas et Flooz</h2>
                    <a href="{{ route('direction.paiements.index') }}" class="lien text-sm">Paiements reçus</a>
                </div>
                <p class="text-sm {{ $pilotePaiement === 'simulation' ? 'rounded-xl bg-mais-pale p-3' : 'text-cendre' }}">
                    @if ($simulationRefusee)
                        Aucun agrégateur n'est branché sur ce serveur : le paiement en ligne reste fermé aux clients tant que ce n'est pas fait (voir le guide d'installation).
                    @elseif ($pilotePaiement === 'simulation')
                        Mode simulation : les clients peuvent essayer le parcours, aucun argent ne circule. L'agrégateur se branche une fois le contrat signé.
                    @else
                        Agrégateur branché : {{ $pilotePaiement }}. L'argent arrive sur le compte du marché ; vous le reversez aux marchands.
                    @endif
                </p>
                <label class="case">
                    <input type="checkbox" name="paiement_en_ligne" value="1" @checked(old('paiement_en_ligne', $marche->paiement_en_ligne))>
                    <span>Proposer le paiement en ligne aux clients <span class="block text-sm text-cendre">Sur le ticket de la commande ou du panier. Le paiement au retrait reste possible.</span></span>
                </label>
                <x-champ nom="commission_paiement" libelle="Frais retenus sur les ventes payées en ligne, en %" type="number" :valeur="saisie($marche->commission_paiement)" requis min="0" max="20" step="0.1"
                    aide="Pour couvrir les frais de l'agrégateur (souvent 2 à 3 %). 0 : le marché les prend à sa charge." />
            </section>

            <section id="livraison" class="surface grid gap-3 p-5" aria-labelledby="titre-livraison">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="titre-livraison" class="text-lg font-bold">Livraison à domicile</h2>
                    <a href="{{ route('direction.listes.index', 'quartiers') }}" class="lien text-sm">Quartiers et frais</a>
                </div>
                <label class="case">
                    <input type="checkbox" name="livraison_active" value="1" @checked(old('livraison_active', $marche->livraison_active))>
                    <span>Proposer la livraison à domicile <span class="block text-sm text-cendre">Le client choisit son quartier ; un livreur du marché récupère les commandes et les lui apporte.</span></span>
                </label>
            </section>

            <section class="surface grid gap-3 p-5" aria-labelledby="titre-sms">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="titre-sms" class="text-lg font-bold">SMS</h2>
                    <a href="{{ route('direction.sms.index') }}" class="lien text-sm">Journal des SMS</a>
                </div>
                <p class="text-sm {{ $pilote === 'journal' ? 'rounded-xl bg-mais-pale p-3' : 'text-cendre' }}">
                    {{ $pilote === 'journal'
                        ? 'Mode journal : aucun fournisseur SMS n\'est configuré. Les SMS sont préparés dans le journal, sans être envoyés ni facturés.'
                        : 'Les SMS partent par le fournisseur configuré sur le serveur. Chaque SMS est facturé.' }}
                </p>
                <fieldset class="grid gap-2">
                    <legend class="etiquette">Envoyer un SMS pour</legend>
                    @foreach ($evenements as $cle => [$libelle, $destinataire])
                        <label class="case items-start py-2.5">
                            <input type="checkbox" name="sms_evenements[]" value="{{ $cle }}" class="mt-0.5" @checked(in_array($cle, old('sms_evenements', $marche->sms_evenements ?? array_keys($evenements)), true))>
                            <span><span class="font-medium">{{ $libelle }}</span> <span class="block text-sm text-cendre">{{ $destinataire }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
            </section>

            <div><button class="btn btn-primaire w-full sm:w-auto">Enregistrer les paramètres</button></div>
        </div>
    </form>
</x-layouts.direction>

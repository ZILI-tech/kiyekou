<?php

namespace App\Services;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Models\Categorie;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\User;
use App\Models\Zone;
use App\Support\Images;
use App\Support\Telephone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Fiche marchand partagée par l'auto-inscription, l'inscription par un agent,
 * les corrections de la direction et la modification par le marchand lui-même.
 */
class MarchandFormulaire
{
    /** Données des listes nécessaires au formulaire. */
    public static function listes(): array
    {
        return [
            'secteurs' => Secteur::actifs()->get(),
            'typesVente' => TypeCommerce::actifs()->deFamille(FamilleType::Vente)->get(),
            'typesStatut' => TypeCommerce::actifs()->deFamille(FamilleType::Statut)->get(),
            'categories' => Categorie::actifs()->racines()->with(['enfants' => fn ($q) => $q->where('actif', true)])->get(),
            'zones' => Zone::actifs()->where('marche_id', Marche::courant()->id)->get(),
            'installations' => Installation::cases(),
            'jours' => Marchand::JOURS,
            'marche' => Marche::courant(),
        ];
    }

    public static function normaliser(Request $request): void
    {
        $request->merge([
            'telephone' => Telephone::normaliser($request->input('telephone')),
            'whatsapp' => Telephone::normaliser($request->input('whatsapp')) ?: null,
            'telephone2' => Telephone::normaliser($request->input('telephone2')) ?: null,
        ]);

        // Beaucoup d'étals n'ont pas d'enseigne : on affiche alors le nom de la personne.
        if (trim((string) $request->input('nom_commercial')) === '') {
            $nom = trim(mb_convert_case(trim((string) $request->input('prenoms')), MB_CASE_TITLE).' '.mb_strtoupper(trim((string) $request->input('nom'))));
            $request->merge(['nom_commercial' => $nom !== '' ? $nom : null]);
        }
    }

    /**
     * @param  bool  $avecCode  le formulaire demande un code secret (auto-inscription)
     */
    public static function regles(?Marchand $marchand = null, bool $avecCode = false): array
    {
        $regles = [
            'nom' => ['required', 'string', 'max:60'],
            'prenoms' => ['required', 'string', 'max:80'],
            'sexe' => ['required', Rule::enum(Sexe::class)],
            'telephone' => ['required', 'digits:8', Rule::unique('users', 'telephone')->ignore($marchand?->user_id)],
            'whatsapp' => ['nullable', 'digits:8'],
            'telephone2' => ['nullable', 'digits:8'],
            'nom_commercial' => ['nullable', 'string', 'max:80'],
            'secteurs' => ['required', 'array', 'min:1'],
            'secteurs.*' => ['integer', Rule::exists('secteurs', 'id')->where('actif', true)],
            'types_vente' => ['required', 'array', 'min:1'],
            'types_vente.*' => ['integer', Rule::exists('types_commerce', 'id')->where('famille', FamilleType::Vente->value)],
            'type_statut' => ['required', 'integer', Rule::exists('types_commerce', 'id')->where('famille', FamilleType::Statut->value)],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', Rule::exists('categories', 'id')->where('actif', true)],
            'installation' => ['required', Rule::enum(Installation::class)],
            'je_vends_aussi' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
            'jours_presence' => ['nullable', 'array'],
            'jours_presence.*' => [Rule::in(array_keys(Marchand::JOURS))],
            'horaires' => ['nullable', 'string', 'max:60'],
            'zone_id' => ['required', 'integer', Rule::exists('zones', 'id')->where('actif', true)],
            'allee' => ['nullable', 'string', 'max:60'],
            'numero_emplacement' => ['nullable', 'string', 'max:60'],
            'repere' => ['nullable', 'string', 'max:200'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'precision_gps' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'contact_public' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'max:8192'],
            'photo_emplacement' => ['nullable', 'image', 'max:8192'],
            'nif' => ['nullable', 'string', 'max:50'],
            'numero_attribue' => ['nullable', 'string', 'max:50'],
        ];

        if ($avecCode) {
            $regles['code'] = ['required', 'digits:6', 'confirmed'];
        }

        return $regles;
    }

    public static function messages(): array
    {
        return [
            'latitude.required' => __("Indiquez l'emplacement : appuyez sur « Je suis à mon emplacement » ou placez l'épingle sur le plan."),
            'longitude.required' => __("Indiquez l'emplacement : appuyez sur « Je suis à mon emplacement » ou placez l'épingle sur le plan."),
            'secteurs.required' => __('Choisissez au moins un secteur.'),
            'types_vente.required' => __('Choisissez au moins un mode de vente : détail, demi-gros ou gros.'),
            'type_statut.required' => __('Choisissez le statut : formel, semi-formel ou informel.'),
            'categories.required' => __('Choisissez au moins une catégorie de marchandises.'),
            'zone_id.required' => __('Choisissez la zone du marché où se trouve le point de vente.'),
            'telephone.unique' => __('Ce numéro de téléphone a déjà un compte. Connectez-vous ou contactez la direction.'),
            'code.digits' => __('Le code secret doit compter exactement 6 chiffres.'),
            'code.confirmed' => __('Les deux codes secrets ne sont pas identiques.'),
        ];
    }

    /** Un repère en clair est exigé en plus de la zone (INS-04). */
    public static function verifierRepere(array $donnees): void
    {
        if (blank($donnees['allee'] ?? null) && blank($donnees['numero_emplacement'] ?? null) && blank($donnees['repere'] ?? null)) {
            throw ValidationException::withMessages([
                'repere' => __("Ajoutez un repère : l'allée, le numéro d'emplacement ou une description (« face au hangar des poissons »)."),
            ]);
        }
    }

    /**
     * Crée ou met à jour l'utilisateur et sa fiche marchand.
     *
     * @param  array<string, mixed>  $attributs  champs imposés par l'appelant (statut, inscrit_par…)
     */
    public static function enregistrer(array $donnees, Request $request, ?Marchand $marchand = null, array $attributs = [], ?string $code = null): Marchand
    {
        return DB::transaction(function () use ($donnees, $request, $marchand, $attributs, $code) {
            $compte = [
                'nom' => $donnees['nom'],
                'prenoms' => $donnees['prenoms'],
                'telephone' => $donnees['telephone'],
            ];
            if ($code !== null) {
                $compte['password'] = $code;
            }

            if ($marchand) {
                $marchand->user->update($compte);
            } else {
                $user = User::create($compte + ['role' => Role::Marchand, 'actif' => true]);
            }

            $champs = collect($donnees)->only([
                'sexe', 'nom_commercial', 'je_vends_aussi', 'description', 'installation', 'zone_id',
                'allee', 'numero_emplacement', 'repere', 'latitude', 'longitude', 'precision_gps',
                'whatsapp', 'telephone2', 'horaires', 'nif', 'numero_attribue',
            ])->all();
            $champs['jours_presence'] = array_values($donnees['jours_presence'] ?? []);
            $champs['contact_public'] = $request->boolean('contact_public');

            foreach (['photo' => 'marchands', 'photo_emplacement' => 'emplacements'] as $champ => $dossier) {
                if ($request->hasFile($champ)) {
                    Images::supprimer($marchand?->{$champ});
                    $champs[$champ] = Images::stocker($request->file($champ), $dossier);
                }
            }

            if ($marchand) {
                $marchand->update($champs + $attributs);
            } else {
                $marchand = Marchand::create($champs + $attributs + [
                    'user_id' => $user->id,
                    'marche_id' => Marche::courant()->id,
                ]);
            }

            $marchand->secteurs()->sync($donnees['secteurs']);
            $marchand->types()->sync([...$donnees['types_vente'], $donnees['type_statut']]);
            $marchand->categories()->sync($donnees['categories']);
            $marchand->majRecherche();

            return $marchand->fresh(['user', 'zone', 'secteurs', 'types', 'categories']);
        });
    }

    /** Valeurs du formulaire pour une fiche existante. */
    public static function valeurs(?Marchand $marchand): array
    {
        if (! $marchand) {
            return ['contact_public' => true, 'jours_presence' => array_keys(Marchand::JOURS)];
        }
        $marchand->loadMissing(['user', 'secteurs', 'types', 'categories']);

        return [
            'nom' => $marchand->user->nom,
            'prenoms' => $marchand->user->prenoms,
            'telephone' => $marchand->user->telephone,
            'sexe' => $marchand->sexe?->value,
            'whatsapp' => $marchand->whatsapp,
            'telephone2' => $marchand->telephone2,
            'nom_commercial' => $marchand->nom_commercial,
            'secteurs' => $marchand->secteurs->pluck('id')->all(),
            'types_vente' => $marchand->typesDeFamille(FamilleType::Vente)->pluck('id')->all(),
            'type_statut' => $marchand->typesDeFamille(FamilleType::Statut)->first()?->id,
            'categories' => $marchand->categories->pluck('id')->all(),
            'installation' => $marchand->installation?->value,
            'je_vends_aussi' => $marchand->je_vends_aussi,
            'description' => $marchand->description,
            'jours_presence' => $marchand->jours_presence ?? [],
            'horaires' => $marchand->horaires,
            'zone_id' => $marchand->zone_id,
            'allee' => $marchand->allee,
            'numero_emplacement' => $marchand->numero_emplacement,
            'repere' => $marchand->repere,
            'latitude' => $marchand->latitude,
            'longitude' => $marchand->longitude,
            'precision_gps' => $marchand->precision_gps,
            'contact_public' => $marchand->contact_public,
            'nif' => $marchand->nif,
            'numero_attribue' => $marchand->numero_attribue,
            'photo' => $marchand->photo,
            'photo_emplacement' => $marchand->photo_emplacement,
        ];
    }

    /** Code secret à 6 chiffres remis par l'agent au marchand inscrit sur place. */
    public static function codeAleatoire(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}

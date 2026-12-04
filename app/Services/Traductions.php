<?php

namespace App\Services;

use App\Models\Langue;
use App\Models\Traduction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Traductions de l'interface en langues locales (lot 3).
 *
 * Le texte français est la clé de chaque traduction (« Mon panier » → « … »). La liste des textes
 * à traduire est extraite du code par « php artisan kiyekou:textes » dans lang/textes.json.
 * Les traductions saisies par la direction sont en base et complètent les fichiers lang/{code}.json.
 */
final class Traductions
{
    public const CATALOGUE = 'textes.json';

    /** @return array<string, string> texte français => traduction */
    public static function lignes(string $code): array
    {
        return Cache::rememberForever("traductions.{$code}", fn () => Traduction::query()
            ->join('langues', 'langues.id', '=', 'traductions.langue_id')
            ->where('langues.code', $code)
            ->pluck('traductions.texte', 'traductions.cle')
            ->all());
    }

    public static function oublier(string $code): void
    {
        Cache::forget("traductions.{$code}");
    }

    /**
     * Textes de l'interface à traduire, avec les fichiers où ils apparaissent.
     *
     * @return array<string, list<string>>
     */
    public static function catalogue(): array
    {
        static $catalogue = null;
        if ($catalogue === null) {
            $chemin = lang_path(self::CATALOGUE);
            $catalogue = is_file($chemin) ? (json_decode(file_get_contents($chemin), true) ?: []) : [];
        }

        return $catalogue;
    }

    /** @return array{faits: int, total: int, pourcentage: int} */
    public static function progression(Langue $langue): array
    {
        $catalogue = self::catalogue();
        $faits = $langue->traductions()->pluck('cle')->filter(fn ($cle) => isset($catalogue[$cle]))->count();
        $total = count($catalogue);

        return ['faits' => $faits, 'total' => $total, 'pourcentage' => $total ? (int) floor($faits * 100 / $total) : 0];
    }

    /**
     * Marqueurs (:prix, :code…) du texte français absents de la traduction : ils seraient perdus à l'affichage.
     *
     * @return list<string>
     */
    public static function marqueursManquants(string $cle, string $texte): array
    {
        preg_match_all('/:([a-zA-Z_]+)/', $cle, $source);
        preg_match_all('/:([a-zA-Z_]+)/', $texte, $cible);

        return array_values(array_diff(array_unique($source[1]), $cible[1]));
    }

    /**
     * Marqueurs de la traduction absents du texte français (faute de frappe, « :nmo ») : ils s'afficheraient tels quels.
     *
     * @return list<string>
     */
    public static function marqueursEnTrop(string $cle, string $texte): array
    {
        preg_match_all('/:([a-zA-Z_]+)/', $cle, $source);
        preg_match_all('/:([a-zA-Z_]+)/', $texte, $cible);

        return array_values(array_diff(array_unique($cible[1]), $source[1]));
    }

    /** Problème de marqueurs d'une traduction, en une phrase ; null si elle est bonne. */
    public static function erreurMarqueurs(string $cle, string $texte): ?string
    {
        $liste = fn (array $marqueurs) => implode(', ', array_map(fn ($m) => ':'.$m, $marqueurs));
        if ($manquants = self::marqueursManquants($cle, $texte)) {
            return 'Gardez '.$liste($manquants).' tel quel dans la traduction : il sera remplacé par la bonne valeur.';
        }
        if ($enTrop = self::marqueursEnTrop($cle, $texte)) {
            return $liste($enTrop).' n\'existe pas dans le texte français : corrigez ou retirez-le.';
        }

        return null;
    }

    /** Une traduction vide efface la traduction : le texte français s'affiche de nouveau. */
    public static function enregistrer(Langue $langue, string $cle, ?string $texte, ?User $par = null): string
    {
        $texte = trim(str_replace("\r\n", "\n", (string) $texte));
        $existante = $langue->traductions()->where('empreinte', sha1($cle))->first();

        if ($texte === '') {
            $existante?->delete();
            $resultat = $existante ? 'efface' : 'inchange';
        } elseif ($existante) {
            $resultat = $existante->texte === $texte ? 'inchange' : 'modifie';
            $existante->update(['texte' => $texte, 'modifie_par' => $par?->id]);
        } else {
            $langue->traductions()->create(['cle' => $cle, 'texte' => $texte, 'modifie_par' => $par?->id]);
            $resultat = 'ajoute';
        }
        self::oublier($langue->code);

        return $resultat;
    }

    /**
     * Fichier pour les traducteurs : une ligne par texte, « texte français ; traduction ».
     *
     * @return \Generator<list<string>>
     */
    public static function lignesCsv(Langue $langue): \Generator
    {
        $traductions = $langue->traductions()->pluck('texte', 'cle');
        yield ['francais', $langue->code];
        foreach (array_keys(self::catalogue()) as $cle) {
            yield [$cle, $traductions[$cle] ?? ''];
        }
    }

    /**
     * Import du fichier rempli par les traducteurs. Les lignes vides ne touchent à rien ; un texte
     * inconnu du catalogue ou qui perd un marqueur est écarté et signalé.
     *
     * @return array{ajoute: int, modifie: int, inchange: int, ecarts: list<string>}
     */
    public static function importer(Langue $langue, UploadedFile $fichier, ?User $par = null): array
    {
        $bilan = ['ajoute' => 0, 'modifie' => 0, 'inchange' => 0, 'ecarts' => []];
        $catalogue = self::catalogue();
        $flux = fopen($fichier->getRealPath(), 'r');
        $premiere = fgets($flux) ?: '';
        $separateur = substr_count($premiere, ';') >= substr_count($premiere, ',') ? ';' : ',';
        rewind($flux);
        if (fread($flux, 3) !== "\xEF\xBB\xBF") {
            rewind($flux);
        }

        DB::transaction(function () use ($flux, $separateur, $catalogue, $langue, $par, &$bilan) {
            $numero = 0;
            while (($ligne = fgetcsv($flux, 0, $separateur, '"', '')) !== false) {
                $numero++;
                [$cle, $texte] = [trim((string) ($ligne[0] ?? '')), trim((string) ($ligne[1] ?? ''))];
                if ($numero === 1 && $cle === 'francais') {
                    continue;
                }
                if ($cle === '' || $texte === '') {
                    continue;
                }
                if (! isset($catalogue[$cle])) {
                    $bilan['ecarts'][] = "Ligne {$numero} : texte inconnu, à vérifier (« ".mb_strimwidth($cle, 0, 60, '…').' »).';

                    continue;
                }
                if ($erreur = self::erreurMarqueurs($cle, $texte)) {
                    $bilan['ecarts'][] = "Ligne {$numero} : {$erreur}";

                    continue;
                }
                $bilan[self::enregistrer($langue, $cle, $texte, $par)]++;
            }
        });
        fclose($flux);

        return $bilan;
    }
}

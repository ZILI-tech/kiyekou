<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Liste des textes de l'interface à traduire (lot 3) : lang/textes.json.
 *
 * Les textes sont repérés dans le code : __('…'), trans_choice('…'), traduire_html('…'),
 * a_traduire('…'), TexteNotification::de('…'), les listes marquées @traduisible, et les messages
 * d'erreur de lang/fr/validation.php. Les espaces direction et agent, qui restent en français,
 * sont écartés. Les textes sont rangés par écran, pour garder le contexte en traduisant.
 * À relancer après chaque changement de texte ; --verifier échoue si le fichier n'est pas à jour.
 */
class ExtraireTextes extends Command
{
    protected $signature = 'kiyekou:textes {--verifier : Échoue si lang/textes.json n\'est pas à jour, sans l\'écrire}';

    protected $description = 'Extrait les textes de l\'interface à traduire dans lang/textes.json';

    /** Dossiers et fichiers propres aux espaces qui restent en français. */
    private const ECARTES = [
        'app/Console/',
        'app/Http/Controllers/Direction/',
        'app/Http/Controllers/Agent/',
        'app/Services/Traductions.php',
        'resources/views/direction/',
        'resources/views/agent/',
        'resources/views/components/layouts/direction.blade.php',
        'resources/views/components/layouts/agent.blade.php',
        'resources/views/components/layouts/terrain.blade.php',
        'resources/views/partials/repartition.blade.php',
    ];

    private const FONCTIONS = '(?:__|trans_choice|@lang|traduire_html|a_traduire|TexteNotification::de)';

    private const CHAINE = '(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")';

    public function handle(): int
    {
        $textes = [];
        $ignores = [];
        $fichiers = collect(File::allFiles(app_path()))->merge(File::allFiles(resource_path('views')))
            ->filter(fn (SplFileInfo $f) => str_ends_with($f->getFilename(), '.php'));

        foreach ($fichiers as $fichier) {
            $chemin = str_replace('\\', '/', substr($fichier->getPathname(), strlen(base_path()) + 1));
            if (collect(self::ECARTES)->contains(fn ($e) => str_starts_with($chemin, $e))) {
                continue;
            }
            $source = $fichier->getContents();
            preg_match_all('/'.self::FONCTIONS.'\(\s*'.self::CHAINE.'/', $source, $appels);
            foreach ($appels[1] as $litteral) {
                $texte = $this->texte($litteral);
                $texte === null ? $ignores[] = "{$chemin} : {$litteral}" : $textes[$texte][] = $chemin;
            }
            // Listes de libellés marquées @traduisible : public const X = [ 'cle' => 'Libellé', … ];
            preg_match_all('/@traduisible.*?const\s+\w+\s*=\s*\[(.*?)\];/s', $source, $listes);
            foreach ($listes[1] as $liste) {
                preg_match_all('/=>\s*'.self::CHAINE.'/', $liste, $valeurs);
                foreach ($valeurs[1] as $litteral) {
                    if (($texte = $this->texte($litteral)) !== null) {
                        $textes[$texte][] = $chemin;
                    }
                }
            }
        }

        // Messages d'erreur des formulaires (lang/fr/validation.php) : traduits ligne à ligne.
        $lignes = require lang_path('fr/validation.php');
        array_walk_recursive($lignes, function ($ligne) use (&$textes) {
            if (is_string($ligne) && $ligne !== '') {
                $textes[$ligne][] = 'lang/fr/validation.php';
            }
        });

        // Rangés par écran (premier fichier), puis par ordre alphabétique : le traducteur garde le contexte.
        $textes = array_map(fn ($chemins) => array_values(array_unique($chemins)), $textes);
        uksort($textes, fn ($a, $b) => [$textes[$a][0], mb_strtolower($a)] <=> [$textes[$b][0], mb_strtolower($b)]);

        foreach ($ignores as $ignore) {
            $this->warn("Texte avec une variable, non extrait : {$ignore}");
        }
        $manquants = $this->textesJavascriptManquants();
        foreach ($manquants as $manquant) {
            $this->error("Texte du JavaScript absent de partials/textes-js.blade.php : {$manquant}");
        }

        $chemin = lang_path('textes.json');
        $json = json_encode($textes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

        if ($this->option('verifier')) {
            $actuel = is_file($chemin) ? (json_decode(file_get_contents($chemin), true) ?: []) : [];
            $ajoutes = array_diff_key($textes, $actuel);
            $retires = array_diff_key($actuel, $textes);
            foreach (array_keys($ajoutes) as $texte) {
                $this->line("+ {$texte}");
            }
            foreach (array_keys($retires) as $texte) {
                $this->line("- {$texte}");
            }
            if ($ajoutes || $retires || $manquants) {
                $this->error('lang/textes.json n\'est pas à jour : lancez php artisan kiyekou:textes.');

                return self::FAILURE;
            }
            $this->info(count($textes).' textes, lang/textes.json est à jour.');

            return self::SUCCESS;
        }

        file_put_contents($chemin, $json);
        $this->info(count($textes).' textes à traduire écrits dans lang/textes.json.');

        return $manquants ? self::FAILURE : self::SUCCESS;
    }

    /** Valeur d'une chaîne PHP littérale ; null si elle contient une variable. */
    private function texte(string $litteral): ?string
    {
        $corps = substr($litteral, 1, -1);
        if ($litteral[0] === "'") {
            return strtr($corps, ['\\\\' => '\\', "\\'" => "'"]);
        }
        if (preg_match('/(?<!\\\\)\$/', $corps)) {
            return null;
        }

        return stripcslashes(str_replace('\\$', '$', $corps));
    }

    /** @return list<string> textes passés à t('…') dans resources/js sans traduction dans le partiel */
    private function textesJavascriptManquants(): array
    {
        $partiel = file_get_contents(resource_path('views/partials/textes-js.blade.php'));
        $manquants = [];
        foreach (File::files(resource_path('js')) as $fichier) {
            preg_match_all('/\bt\(\s*'.self::CHAINE.'/', $fichier->getContents(), $appels);
            foreach ($appels[1] as $litteral) {
                $texte = substr($litteral, 1, -1);
                $texte = $litteral[0] === "'" ? str_replace("\\'", "'", $texte) : str_replace('\\"', '"', $texte);
                if (! str_contains($partiel, "'".str_replace("'", "\\'", $texte)."'") && ! str_contains($partiel, '"'.$texte.'"')) {
                    $manquants[] = $texte;
                }
            }
        }

        return array_values(array_unique($manquants));
    }
}

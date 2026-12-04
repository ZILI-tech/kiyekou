<?php

namespace App\Translation;

use App\Models\Langue;
use App\Services\Traductions;
use Illuminate\Contracts\Translation\Loader;
use Throwable;

/**
 * Ajoute aux fichiers de traduction de Laravel les traductions saisies par la direction (lot 3).
 *
 * - Textes de l'interface (clés JSON) : lang/{code}.json, complété et remplacé par la base.
 * - Fichiers par groupe (validation, pagination…) : une langue locale reprend les fichiers français,
 *   ligne à ligne traduits par la base, au lieu de tomber sur l'anglais du framework.
 */
final class ChargeurTraductions implements Loader
{
    public function __construct(private readonly Loader $fichiers) {}

    public function load($locale, $group, $namespace = null)
    {
        if ($locale === Langue::SOURCE) {
            return $this->fichiers->load($locale, $group, $namespace);
        }
        if ($group === '*' && $namespace === '*') {
            return array_merge($this->fichiers->load($locale, $group, $namespace), $this->depuisLaBase($locale));
        }
        if ($namespace === null || $namespace === '*') {
            // Chaque ligne française traduite par la direction est remplacée par sa traduction.
            $lignes = $this->fichiers->load(Langue::SOURCE, $group, $namespace);
            if ($traductions = $this->depuisLaBase($locale)) {
                array_walk_recursive($lignes, function (&$ligne) use ($traductions) {
                    if (is_string($ligne) && isset($traductions[$ligne])) {
                        $ligne = $traductions[$ligne];
                    }
                });
            }

            return array_replace_recursive($lignes, $this->fichiers->load($locale, $group, $namespace));
        }

        return $this->fichiers->load($locale, $group, $namespace);
    }

    public function addNamespace($namespace, $hint)
    {
        $this->fichiers->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->fichiers->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->fichiers->namespaces();
    }

    /** @return array<string, string> */
    private function depuisLaBase(string $locale): array
    {
        try {
            return Traductions::lignes($locale);
        } catch (Throwable) {
            // Base pas encore migrée (installation) : les fichiers suffisent.
            return [];
        }
    }
}

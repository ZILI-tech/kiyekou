<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV lisible directement par Excel en français :
 * encodage UTF-8 avec BOM et point-virgule comme séparateur.
 */
class Csv
{
    /**
     * @param  list<string>  $entetes
     * @param  iterable<array<int, mixed>>  $lignes
     */
    public static function telecharger(string $nomFichier, array $entetes, iterable $lignes): StreamedResponse
    {
        return response()->streamDownload(function () use ($entetes, $lignes) {
            $flux = fopen('php://output', 'w');
            fwrite($flux, "\xEF\xBB\xBF");
            fputcsv($flux, $entetes, ';', '"', '\\');
            foreach ($lignes as $ligne) {
                fputcsv($flux, array_map(fn ($v) => is_bool($v) ? ($v ? 'oui' : 'non') : $v, $ligne), ';', '"', '\\');
            }
            fclose($flux);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Enregistre les photos en les réduisant (1024 px, JPEG qualité 75) pour rester
 * légères sur les connexions lentes (VIT-07). Les téléphones réduisent déjà
 * l'image avant l'envoi ; ce traitement sert de garde-fou côté serveur.
 */
class Images
{
    public static function stocker(UploadedFile $fichier, string $dossier, int $cote = 1024): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return $fichier->store($dossier, 'public');
        }

        $source = @imagecreatefromstring((string) file_get_contents($fichier->getRealPath()));
        if ($source === false) {
            return $fichier->store($dossier, 'public');
        }

        $source = self::redresser($source, $fichier);
        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $ratio = min(1, $cote / max($largeur, $hauteur));
        $l = max(1, (int) round($largeur * $ratio));
        $h = max(1, (int) round($hauteur * $ratio));

        $image = imagecreatetruecolor($l, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $l, $h, $largeur, $hauteur);

        ob_start();
        imagejpeg($image, null, 75);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);
        imagedestroy($source);

        $chemin = trim($dossier, '/').'/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($chemin, $jpeg);

        return $chemin;
    }

    public static function supprimer(?string $chemin): void
    {
        if ($chemin) {
            Storage::disk('public')->delete($chemin);
        }
    }

    /** Applique l'orientation EXIF des photos prises au téléphone. */
    private static function redresser(\GdImage $image, UploadedFile $fichier): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($fichier->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }
        $exif = @exif_read_data($fichier->getRealPath());
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }
        $tournee = imagerotate($image, $angle, 0);

        return $tournee === false ? $image : $tournee;
    }
}

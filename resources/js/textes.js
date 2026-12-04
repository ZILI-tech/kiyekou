/*
 * Textes écrits par le JavaScript : traduits côté serveur dans la langue choisie
 * (resources/views/partials/textes-js.blade.php) ; en français, le texte lui-même.
 * « :nom » est remplacé par la valeur donnée, comme dans les traductions de Laravel.
 */
export const t = (texte, valeurs = {}) =>
    Object.entries(valeurs).reduce((ligne, [cle, valeur]) => ligne.replaceAll(`:${cle}`, valeur), window.KIYEKOU_TEXTES?.[texte] ?? texte);

<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Langue;
use App\Services\Traductions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Langues locales (lot 3) : la direction ajoute une langue, la traduit texte par texte ou par
 * fichier, la relit sur le site puis l'active. Le français reste la langue source.
 */
class LangueController extends Controller
{
    private const PAR_PAGE = 40;

    public function index(): View
    {
        $langues = Langue::orderBy('ordre')->orderBy('nom')->get()
            ->each(fn (Langue $langue) => $langue->setAttribute('progression', Traductions::progression($langue)));

        return view('direction.langues.index', [
            'langues' => $langues,
            'total' => count(Traductions::catalogue()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'code' => ['required', 'string', 'regex:/^[a-z]{2,3}(-[A-Z]{2})?$/', Rule::notIn([Langue::SOURCE]), Rule::unique('langues', 'code')],
            'nom' => ['required', 'string', 'max:60'],
        ], [
            'code.regex' => 'Le code se compose de 2 ou 3 lettres minuscules, par exemple « ee » pour l\'éwé ou « kbp » pour le kabiyè.',
            'code.not_in' => 'Le français est la langue source : il n\'a pas besoin d\'être ajouté.',
            'code.unique' => 'Cette langue existe déjà.',
        ]);

        $langue = Langue::create($donnees + ['actif' => false, 'ordre' => (int) Langue::max('ordre') + 1]);
        Journal::ecrire('langue', $langue, "Langue « {$langue->nom} » ajoutée ({$langue->code}).");

        return redirect()->route('direction.langues.textes', $langue)
            ->with('succes', "Langue « {$langue->nom} » ajoutée. Saisissez ses traductions ici, ou importez le fichier rempli par les traducteurs.");
    }

    public function update(Request $request, Langue $langue): RedirectResponse
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:999'],
            'actif' => ['nullable', 'boolean'],
        ]);

        $langue->update(['nom' => $donnees['nom'], 'ordre' => $donnees['ordre'] ?? $langue->ordre, 'actif' => $request->boolean('actif')]);
        if ($langue->wasChanged('actif')) {
            Journal::ecrire('langue', $langue, 'Langue « '.$langue->nom.' » '.($langue->actif ? 'proposée aux visiteurs.' : 'retirée du choix de langue.'));
        }

        return back()->with('succes', $langue->actif
            ? "« {$langue->nom} » est proposée dans le choix de langue du site."
            : "« {$langue->nom} » n'est pas proposée aux visiteurs.");
    }

    public function destroy(Langue $langue): RedirectResponse
    {
        $nom = $langue->nom;
        Traductions::oublier($langue->code);
        $langue->delete();
        Journal::ecrire('langue', null, "Langue « {$nom} » supprimée avec ses traductions.");

        return redirect()->route('direction.langues.index')->with('succes', "Langue « {$nom} » supprimée avec ses traductions.");
    }

    /** Liste des textes à traduire, 40 par page, avec recherche et filtre. */
    public function textes(Request $request, Langue $langue): View
    {
        $filtre = in_array($request->query('filtre'), ['a-traduire', 'traduits', 'tous'], true) ? $request->query('filtre') : 'a-traduire';
        $recherche = trim((string) $request->query('q', ''));
        $traductions = $langue->traductions()->pluck('texte', 'cle');

        $lignes = collect(Traductions::catalogue())
            ->map(fn ($fichiers, $cle) => ['cle' => (string) $cle, 'traduction' => $traductions[$cle] ?? null, 'fichiers' => $fichiers])
            ->filter(fn ($l) => match ($filtre) {
                'a-traduire' => $l['traduction'] === null,
                'traduits' => $l['traduction'] !== null,
                default => true,
            })
            ->filter(fn ($l) => $recherche === '' || Str::contains($l['cle'].' '.$l['traduction'], $recherche, ignoreCase: true))
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $pagination = new LengthAwarePaginator($lignes->forPage($page, self::PAR_PAGE)->values(), $lignes->count(), self::PAR_PAGE, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('direction.langues.textes', [
            'langue' => $langue,
            'lignes' => $pagination,
            'filtre' => $filtre,
            'recherche' => $recherche,
            'progression' => Traductions::progression($langue),
        ]);
    }

    /** Enregistre la page de traductions : un champ par texte, repéré par l'empreinte du texte français. */
    public function enregistrer(Request $request, Langue $langue): RedirectResponse
    {
        $request->validate(['traductions' => ['required', 'array'], 'traductions.*' => ['nullable', 'string', 'max:2000']]);

        $parEmpreinte = collect(Traductions::catalogue())->keys()->mapWithKeys(fn ($cle) => [sha1((string) $cle) => (string) $cle]);
        $bilan = ['ajoute' => 0, 'modifie' => 0, 'efface' => 0, 'inchange' => 0];
        $erreurs = [];

        foreach ($request->input('traductions') as $empreinte => $texte) {
            $cle = $parEmpreinte[$empreinte] ?? null;
            if ($cle === null) {
                continue;
            }
            if (trim((string) $texte) !== '' && ($erreur = Traductions::erreurMarqueurs($cle, (string) $texte))) {
                $erreurs['traductions.'.$empreinte] = $erreur;

                continue;
            }
            $bilan[Traductions::enregistrer($langue, $cle, $texte, $request->user())]++;
        }

        $message = collect(['ajoute' => 'ajoutée(s)', 'modifie' => 'modifiée(s)', 'efface' => 'effacée(s)'])
            ->filter(fn ($libelle, $cle) => $bilan[$cle] > 0)
            ->map(fn ($libelle, $cle) => $bilan[$cle].' '.$libelle)
            ->implode(', ');

        $retour = back()->with('succes', $message !== '' ? "Traductions enregistrées : {$message}." : 'Aucune traduction changée.');

        return $erreurs ? $retour->withErrors($erreurs)->withInput() : $retour;
    }

    public function export(Langue $langue): StreamedResponse
    {
        $nom = 'kiyekou-traductions-'.$langue->code.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($langue) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            foreach (Traductions::lignesCsv($langue) as $ligne) {
                fputcsv($sortie, $ligne, ';', '"', '');
            }
            fclose($sortie);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, Langue $langue): RedirectResponse
    {
        $request->validate(['fichier' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [
            'fichier.required' => 'Choisissez le fichier rempli par les traducteurs.',
            'fichier.mimes' => 'Le fichier doit être au format CSV, comme celui téléchargé ici.',
        ]);

        $bilan = Traductions::importer($langue, $request->file('fichier'), $request->user());
        Journal::ecrire('langue', $langue, "Traductions « {$langue->nom} » importées : {$bilan['ajoute']} ajoutée(s), {$bilan['modifie']} modifiée(s).");

        $retour = back()->with('succes', "Fichier importé : {$bilan['ajoute']} traduction(s) ajoutée(s), {$bilan['modifie']} modifiée(s), {$bilan['inchange']} déjà à jour.");

        return $bilan['ecarts'] !== [] ? $retour->with('ecarts', array_slice($bilan['ecarts'], 0, 30)) : $retour;
    }

    /** La direction voit le site public dans cette langue, même pas encore activée, pour la relire. */
    public function apercu(Request $request, Langue $langue): RedirectResponse
    {
        $request->session()->put('langue', $langue->code);

        return redirect()->route('accueil');
    }
}

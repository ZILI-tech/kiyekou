<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Journal extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'journal';

    protected $fillable = ['user_id', 'action', 'objet_type', 'objet_id', 'description', 'avant', 'apres'];

    protected function casts(): array
    {
        return ['avant' => 'array', 'apres' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Inscrit une action au journal (RG-20). */
    public static function ecrire(
        string $action,
        ?Model $objet,
        string $description,
        ?array $avant = null,
        ?array $apres = null,
        ?User $auteur = null,
    ): self {
        return static::create([
            'user_id' => $auteur?->id ?? auth()->id(),
            'action' => $action,
            'objet_type' => $objet ? class_basename($objet) : null,
            'objet_id' => $objet?->getKey(),
            'description' => mb_substr($description, 0, 250),
            'avant' => $avant,
            'apres' => $apres,
        ]);
    }

    public function libelleAction(): string
    {
        return match ($this->action) {
            'inscription' => 'Inscription',
            'creation' => 'Création',
            'modification' => 'Modification',
            'validation' => 'Validation',
            'refus' => 'Refus',
            'suspension' => 'Suspension',
            'reactivation' => 'Réactivation',
            'emplacement' => 'Emplacement',
            'code' => 'Code secret',
            'liste' => 'Listes',
            'compte' => 'Comptes',
            'parametres' => 'Paramètres',
            'plat' => 'Fiches plats',
            'synonyme' => 'Synonymes',
            'blocage' => 'Blocage',
            'deblocage' => 'Déblocage',
            'signalement' => 'Signalement',
            'sms' => 'SMS',
            'annonce' => 'Annonces',
            'prix' => 'Suivi des prix',
            'paiement' => 'Paiements',
            'reversement' => 'Reversement',
            'remboursement' => 'Remboursement',
            'livraison' => 'Livraisons',
            'langue' => 'Langues',
            default => ucfirst($this->action),
        };
    }
}

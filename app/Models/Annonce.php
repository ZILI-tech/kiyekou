<?php

namespace App\Models;

use App\Notifications\AnnoncePubliee;
use App\Services\MessagesSms;
use App\Services\Sms;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Notification;

/** Annonce de la direction aux marchands : fermeture, réunion, information (DIR-13). */
class Annonce extends Model
{
    /** @traduisible Libellés montrés dans l'interface, traduits à l'affichage avec __(). */
    public const TYPES = [
        'information' => 'Information',
        'reunion' => 'Réunion',
        'fermeture' => 'Fermeture du marché',
        'urgent' => 'Urgent',
    ];

    protected $fillable = ['marche_id', 'type', 'titre', 'texte', 'debut_le', 'fin_le', 'zone_id', 'publique', 'par_sms', 'cree_par', 'diffusee_le'];

    protected function casts(): array
    {
        return [
            'debut_le' => 'date',
            'fin_le' => 'date',
            'publique' => 'boolean',
            'par_sms' => 'boolean',
            'diffusee_le' => 'datetime',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(AnnonceLecture::class);
    }

    /** Annonces visibles aujourd'hui : commencées, et pas encore terminées. */
    public function scopeEnCours(Builder $query): Builder
    {
        $aujourdhui = today()->toDateString();

        return $query->whereDate('debut_le', '<=', $aujourdhui)
            ->where(fn (Builder $q) => $q->whereNull('fin_le')->orWhereDate('fin_le', '>=', $aujourdhui));
    }

    /** Annonces qui concernent ce marchand : tout le marché, ou sa zone. */
    public function scopePour(Builder $query, Marchand $marchand): Builder
    {
        return $query->where('marche_id', $marchand->marche_id)
            ->where(fn (Builder $q) => $q->whereNull('zone_id')->orWhere('zone_id', $marchand->zone_id));
    }

    public function scopeNonLuesPar(Builder $query, User $user): Builder
    {
        return $query->whereDoesntHave('lectures', fn (Builder $q) => $q->where('user_id', $user->id));
    }

    public function libelleType(): string
    {
        return __(self::TYPES[$this->type] ?? self::TYPES['information']);
    }

    public function ton(): string
    {
        return match ($this->type) {
            'fermeture', 'urgent' => 'badge-piment',
            'reunion' => 'badge-teinture',
            default => 'badge-mais',
        };
    }

    public function estEnCours(): bool
    {
        return $this->debut_le->lte(today()) && ($this->fin_le === null || $this->fin_le->gte(today()));
    }

    /**
     * Notification dans l'espace des marchands visés, et SMS si la direction l'a demandé,
     * une seule fois, le jour où l'annonce commence. Renvoie le nombre de marchands prévenus.
     */
    public function diffuser(): int
    {
        if ($this->diffusee_le !== null || $this->debut_le->isFuture()) {
            return 0;
        }
        $marchands = $this->marchandsVises()->with('user')->get();
        Notification::send($marchands->pluck('user')->filter(), new AnnoncePubliee($this));
        if ($this->par_sms) {
            $marchands->each(fn (Marchand $m) => Sms::envoyer($m->user?->telephone, MessagesSms::annonce($this), 'annonce'));
        }
        $this->forceFill(['diffusee_le' => now()])->save();

        return $marchands->count();
    }

    /** Marchands concernés : actifs, de tout le marché ou de la zone visée. */
    public function marchandsVises(): Builder
    {
        return Marchand::actifs()->where('marche_id', $this->marche_id)
            ->when($this->zone_id, fn (Builder $q) => $q->where('zone_id', $this->zone_id));
    }
}

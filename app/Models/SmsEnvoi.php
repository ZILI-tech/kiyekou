<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un SMS préparé ou envoyé, gardé pour suivre les envois et leur coût. */
class SmsEnvoi extends Model
{
    public const SIMULE = 'simule';

    public const ENVOYE = 'envoye';

    public const ECHEC = 'echec';

    protected $table = 'sms';

    protected $fillable = ['telephone', 'message', 'evenement', 'statut', 'segments', 'pilote', 'reponse'];

    protected function casts(): array
    {
        return ['segments' => 'integer'];
    }

    public function libelleStatut(): string
    {
        return match ($this->statut) {
            self::ENVOYE => 'Envoyé',
            self::ECHEC => 'Échec',
            default => 'Préparé, non envoyé',
        };
    }

    public function tonStatut(): string
    {
        return match ($this->statut) {
            self::ENVOYE => 'badge-feuille',
            self::ECHEC => 'badge-piment',
            default => 'badge-cendre',
        };
    }
}

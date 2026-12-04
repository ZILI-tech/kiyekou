<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Vues de la vitrine et apparitions dans la recherche, par marchand et par jour (MAR-06). */
class VisiteMarchand extends Model
{
    public const VUES = 'vues';

    public const APPARITIONS = 'apparitions';

    public $timestamps = false;

    /** Le jour est enregistré sans heure, comme dans les compteurs écrits par compter(). */
    protected $dateFormat = 'Y-m-d';

    protected $table = 'visites_marchands';

    protected $fillable = ['marchand_id', 'jour', 'vues', 'apparitions'];

    protected function casts(): array
    {
        return [
            'jour' => 'date',
            'vues' => 'integer',
            'apparitions' => 'integer',
        ];
    }

    /** @param  iterable<int>  $marchandIds */
    public static function compter(iterable $marchandIds, string $colonne): void
    {
        $ids = collect($marchandIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty() || ! in_array($colonne, [self::VUES, self::APPARITIONS], true)) {
            return;
        }
        $jour = now()->toDateString();

        DB::table('visites_marchands')->insertOrIgnore(
            $ids->map(fn ($id) => ['marchand_id' => $id, 'jour' => $jour, 'vues' => 0, 'apparitions' => 0])->all()
        );
        DB::table('visites_marchands')->whereIn('marchand_id', $ids)->where('jour', $jour)->increment($colonne);
    }
}

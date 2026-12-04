<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Langue de l'interface (lot 3). Le français est la langue source : il n'a pas de ligne ici.
 * Une langue n'apparaît dans le choix de langue qu'une fois activée par la direction.
 */
class Langue extends Model
{
    public const SOURCE = 'fr';

    protected $fillable = ['code', 'nom', 'actif', 'ordre'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    protected static function booted(): void
    {
        $oublier = fn () => Cache::forget('langues.actives');
        static::saved($oublier);
        static::deleted($oublier);
    }

    public function traductions(): HasMany
    {
        return $this->hasMany(Traduction::class);
    }

    /**
     * Langues proposées aux visiteurs, dans l'ordre choisi par la direction. Le cache garde un simple
     * tableau : Laravel refuse d'y relire des objets (cache.serializable_classes à false).
     */
    public static function actives(): Collection
    {
        try {
            $lignes = Cache::rememberForever('langues.actives', fn () => Schema::hasTable('langues')
                ? static::where('actif', true)->orderBy('ordre')->orderBy('nom')->get(['id', 'code', 'nom'])->toArray()
                : []);

            return static::hydrate(is_array($lignes) ? $lignes : []);
        } catch (Throwable) {
            return new Collection;
        }
    }

    /** @return list<string> */
    public static function codesActifs(): array
    {
        return static::actives()->pluck('code')->all();
    }
}

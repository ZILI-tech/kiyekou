<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['nom', 'prenoms', 'telephone', 'email', 'password', 'role', 'actif'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
        ];
    }

    public function marchand(): HasOne
    {
        return $this->hasOne(Marchand::class);
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'client_id');
    }

    public function getNomCompletAttribute(): string
    {
        return trim(($this->prenoms ?? '').' '.$this->nom);
    }

    public function estDirection(): bool
    {
        return $this->role === Role::Direction;
    }

    public function estAgent(): bool
    {
        return $this->role === Role::Agent;
    }

    public function estMarchand(): bool
    {
        return $this->role === Role::Marchand;
    }

    /** Page d'arrivée après la connexion, selon le rôle. */
    public function routeAccueil(): string
    {
        return match ($this->role) {
            Role::Direction => route('direction.tableau'),
            Role::Agent => route('agent.index'),
            Role::Marchand => route('marchand.tableau'),
            Role::Client => route('client.compte'),
            Role::Livreur => route('livreur.index'),
        };
    }
}

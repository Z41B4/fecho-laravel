<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens;
    use Notifiable;

    protected $attributes = ['papel' => 'freelancer'];

    public function freelancer(): bool
    {
        return $this->papel === 'freelancer';
    }

    public function empresa(): bool
    {
        return $this->papel === 'empresa';
    }

    public function admin(): bool
    {
        return $this->papel === 'admin';
    }

    public function anuncios()
    {
        return $this->hasMany(Anuncio::class);
    }

    public function favoritos()
    {
        return $this->belongsToMany(Anuncio::class, 'favoritos');
    }

    public function avaliacoes()
    {
        return $this->hasMany(Avaliacao::class, 'destino_id');
    }

    public function scopeReputacao($q)
    {
        return $q->withAvg('avaliacoes', 'nota')->withCount('avaliacoes');
    }

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class);
    }

    public function propostas(): HasManyThrough
    {
        return $this->hasManyThrough(Proposta::class, Cliente::class);
    }
}

<?php

namespace App\Models;

use App\Services\Orcamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Anuncio extends Model
{
    protected $guarded = ['id'];

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function negocios()
    {
        return $this->hasMany(Negocio::class);
    }

    public function servico(): bool
    {
        return $this->tipo === 'servico';
    }

    public function preco(): string
    {
        return Orcamento::reais($this->valor);
    }

    public function scopeVisiveis(Builder $q): void
    {
        $q->where('estado', 'aberto')->whereHas('autor', fn ($a) => $a->where('suspenso', false));
    }

    public function scopeCatalogo(Builder $q): void
    {
        $q->visiveis()->with(['categoria', 'autor' => fn ($a) => $a->reputacao()])
            ->withCount(['negocios' => fn ($n) => $n->where('estado', 'negociando')]);
    }
}

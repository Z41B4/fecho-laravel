<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['titulo', 'itens', 'validade', 'desconto', 'total', 'observacoes'])]
#[Hidden(['token'])]
class Proposta extends Model
{
    public const ROTULOS = [
        'aguardando' => 'Aguardando',
        'aprovada' => 'Aprovada',
        'rascunho' => 'Rascunho',
        'recusada' => 'Recusada',
        'expirada' => 'Expirada',
    ];

    protected function casts(): array
    {
        return ['itens' => 'array', 'validade' => 'date', 'publicada_em' => 'datetime', 'respondida_em' => 'datetime'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function codigo(): string
    {
        return sprintf('PR-%04d', $this->id);
    }

    public function situacao(): string
    {
        return $this->estado === 'aguardando' && $this->validade->lt(today()) ? 'expirada' : $this->estado;
    }

    public function scopeSituacaoAtual(Builder $query, string $situacao): Builder
    {
        return match ($situacao) {
            'expirada' => $query->where('estado', 'aguardando')->whereDate('validade', '<', today()),
            'aguardando' => $query->where('estado', 'aguardando')->whereDate('validade', '>=', today()),
            default => $query->where('estado', $situacao),
        };
    }
}

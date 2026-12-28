<?php

namespace App\Models;

use App\Services\Orcamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Negocio extends Model
{
    public const ESTADOS = [
        'conversa' => 'Conversa', 'negociando' => 'Em negociação', 'contratado' => 'Contratado',
        'andamento' => 'Em andamento', 'entregue' => 'Aguardando aprovação', 'ajustes' => 'Ajustes pedidos',
        'finalizado' => 'Finalizado', 'recusado' => 'Recusado', 'encerrado' => 'Encerrado',
    ];

    public const ABERTOS = ['conversa', 'negociando'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aceito_em' => 'datetime', 'pago_em' => 'datetime', 'contrato' => 'array'];
    }

    public function anuncio()
    {
        return $this->belongsTo(Anuncio::class);
    }

    public function freelancer()
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function empresa()
    {
        return $this->belongsTo(User::class, 'empresa_id');
    }

    public function registros()
    {
        return $this->hasMany(Registro::class);
    }

    public function avaliacoes()
    {
        return $this->hasMany(Avaliacao::class);
    }

    public function status(): string
    {
        return self::ESTADOS[$this->estado];
    }

    public function preco(): string
    {
        return Orcamento::reais($this->valor);
    }

    public function outro(User $u): User
    {
        return $u->id === $this->empresa_id ? $this->freelancer : $this->empresa;
    }

    public function minhaVez(User $u): bool
    {
        return match ($this->estado) {
            'negociando' => $this->autor_id !== $u->id,
            'contratado','andamento','ajustes' => $this->freelancer_id === $u->id,
            'entregue' => $this->empresa_id === $u->id,
            default => false
        };
    }

    public function scopeDoUsuario(Builder $q, User $u): void
    {
        $q->where(fn ($b) => $b->where('empresa_id', $u->id)->orWhere('freelancer_id', $u->id));
    }
}

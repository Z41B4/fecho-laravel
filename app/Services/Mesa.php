<?php

namespace App\Services;

use App\Events\Atualizacao;
use App\Models\Anuncio;
use App\Models\Negocio;
use App\Models\User;
use App\Notifications\Movimento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Mesa
{
    private function termos(Negocio $n, User $u, array $dados): void
    {
        $valor = Orcamento::centavos($dados['valor']);
        if (! $valor || (! $n->anuncio->servico() && $valor > $n->anuncio->valor)) {
            throw ValidationException::withMessages(['valor' => 'Informe um preço positivo dentro do orçamento.']);
        }
        $n->valor = $valor;
        $n->dias = $dados['dias'];
        $n->autor_id = $u->id;
        $n->estado = 'negociando';
    }

    private function registrar(Negocio $n, User $u, string $acao, array $dados = [], bool $termos = false): void
    {
        if ($acao !== 'Mensagem') {
            $n->versao++;
        }
        $n->updated_at = now();
        $n->save();
        $n->registros()->create([
            'user_id' => $u->id, 'acao' => $acao, 'texto' => $dados['texto'] ?? null,
            'valor' => $termos ? $n->valor : null, 'dias' => $termos ? $n->dias : null,
            'arquivo' => $dados['arquivo'] ?? null,
        ]);
        $n->outro($u)->notify(new Movimento($n->id, $n->anuncio->titulo, $acao));
        if (config('broadcasting.default') === 'reverb') {
            event(new Atualizacao($n->id));
        }
    }

    private function contratar(Negocio $n, User $u): void
    {
        $a = $n->anuncio;
        $n->aceito_em = now();
        $n->estado = 'contratado';
        $n->contrato = [
            'empresa' => $n->empresa->name, 'freelancer' => $n->freelancer->name,
            'titulo' => $a->titulo, 'escopo' => $a->descricao, 'valor' => $n->valor, 'dias' => $n->dias,
            'vencimento' => today()->addDays($n->dias)->format('d/m/Y'),
            'ofertante' => $n->autor_id, 'aceite' => $u->id,
            'condicoes' => $n->registros()->whereIn('acao', ['Proposta', 'Contraproposta'])->latest('id')->value('texto'),
        ];
        if (! $a->servico()) {
            $a->update(['estado' => 'preenchido']);
            $this->encerrarOutros($a, $n->id);
        }
    }

    public function encerrarOutros(Anuncio $a, ?int $exceto = null): void
    {
        $outros = $a->negocios()->whereIn('estado', Negocio::ABERTOS)
            ->when($exceto, fn ($q) => $q->where('id', '!=', $exceto))->lockForUpdate()->get();
        foreach ($outros as $outro) {
            $outro->estado = 'encerrado';
            $this->registrar($outro, $a->autor, 'Anúncio encerrado');
        }
    }

    // Sempre bloqueia o anúncio antes da negociação, inclusive no aceite de propostas concorrentes.
    public function abrir(Anuncio $anuncio, User $u, array $dados): Negocio
    {
        return DB::transaction(function () use ($anuncio, $u, $dados) {
            $a = Anuncio::visiveis()->lockForUpdate()->findOrFail($anuncio->id);
            abort_unless($a->user_id !== $u->id && ($a->servico() ? $u->empresa() : $u->freelancer()), 403);
            $anterior = $a->negocios()->doUsuario($u)->whereNotIn('estado', ['recusado', 'encerrado', 'finalizado'])->first();
            if ($anterior) {
                return $anterior;
            }
            $n = $a->negocios()->make([
                'empresa_id' => $a->servico() ? $u->id : $a->user_id,
                'freelancer_id' => $a->servico() ? $a->user_id : $u->id,
                'dias' => $a->dias, 'valor' => $a->valor, 'versao' => 0, 'estado' => 'conversa',
            ]);
            $n->setRelation('anuncio', $a);
            $n->save();
            $this->iniciar($n, $u, $dados);

            return $n;
        }, 3);
    }

    private function iniciar(Negocio $n, User $u, array $dados): void
    {
        $a = $n->anuncio;
        abort_if($u->id === $a->user_id || $a->estado !== 'aberto', 403);
        if ($dados['acao'] === 'contratar') {
            abort_unless($a->servico() && $u->empresa(), 403);
            $n->autor_id = $a->user_id;
            $this->contratar($n, $u);
            $this->registrar($n, $u, 'Contratação direta', [], true);
        } elseif ($dados['acao'] === 'ofertar') {
            $this->termos($n, $u, $dados);
            $this->registrar($n, $u, $a->servico() ? 'Contraproposta' : 'Proposta', $dados, true);
        } else {
            $this->registrar($n, $u, 'Mensagem', $dados);
        }
    }

    public function responder(Negocio $negocio, User $u, array $dados): void
    {
        DB::transaction(function () use ($negocio, $u, $dados) {
            $a = Anuncio::lockForUpdate()->findOrFail($negocio->anuncio_id);
            $n = Negocio::doUsuario($u)->lockForUpdate()->findOrFail($negocio->id);
            $n->setRelation('anuncio', $a);
            abort_if($n->outro($u)->suspenso, 403);
            $acao = $dados['acao'];
            if ($acao === 'mensagem') {
                abort_if(in_array($n->estado, ['encerrado', 'recusado']), 409);
                $this->registrar($n, $u, 'Mensagem', $dados);

                return;
            }
            abort_if($n->versao !== (int) $dados['versao'], 409, 'Atualize a negociação antes de continuar.');
            if (in_array($n->estado, Negocio::ABERTOS)) {
                abort_unless($a->estado === 'aberto', 409);
                if ($acao === 'retirar' && ($n->autor_id === $u->id || $n->estado === 'conversa')) {
                    $n->estado = 'encerrado';
                    $this->registrar($n, $u, 'Negociação encerrada');

                    return;
                }
                if ($n->estado === 'conversa') {
                    abort_unless(in_array($acao, ['ofertar', 'contratar']), 409);
                    $this->iniciar($n, $u, $dados);

                    return;
                }
                abort_unless($n->minhaVez($u), 403);
                switch ($acao) {
                    case 'aceitar':
                        $this->contratar($n, $u);
                        $this->registrar($n, $u, 'Proposta aceita', [], true);
                        break;
                    case 'recusar':
                        $n->estado = 'recusado';
                        $this->registrar($n, $u, 'Proposta recusada', $dados);
                        break;
                    case 'ofertar':
                        $this->termos($n, $u, $dados);
                        $this->registrar($n, $u, 'Contraproposta', $dados, true);
                        break;
                    default: abort(409);
                }

                return;
            }
            [$estado,$rotulo] = match ([$n->estado, $u->papel, $acao]) {
                ['contratado', 'freelancer', 'iniciar'] => ['andamento', 'Trabalho iniciado'],
                ['andamento', 'freelancer', 'entregar'],['ajustes', 'freelancer', 'entregar'] => ['entregue', 'Entrega enviada'],
                ['entregue', 'empresa', 'ajustes'] => ['ajustes', 'Ajustes solicitados'],
                ['entregue', 'empresa', 'aprovar'] => ['finalizado', 'Entrega aprovada'],
                default => abort(409,'Ação indisponível nesta etapa.'),
            };
            $n->estado = $estado;
            if ($estado === 'finalizado') {
                $n->pago_em = now(); // Lançamento puramente simulado.
            }
            $this->registrar($n,$u,$rotulo,$dados);
        }, 3);
    }
}

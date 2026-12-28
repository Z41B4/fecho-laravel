<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Exemplos
{
    public function carregar(User $user): void
    {
        DB::transaction(function () use ($user) {
            abort_if($user->clientes()->exists(), 409);
            $clientes = [];
            foreach (['Estúdio Maré', 'Café Botânico', 'Casa Nuvem', 'Papel & Ponto', 'Lume Arquitetura', 'Orla Filmes'] as $i => $nome) {
                $clientes[] = $user->clientes()->create(['nome' => $nome, 'email' => "contato{$i}@example.com"]);
            }
            $exemplos = [
                [0, 'Identidade visual', 4200, 'aprovada', 3],
                [1, 'Loja virtual', 6800, 'aguardando', 7],
                [2, 'Catálogo de produtos', 2150, 'rascunho', 12],
                [3, 'Design de embalagens', 3450, 'aprovada', 5],
                [4, 'Site institucional', 5200, 'aguardando', 4],
                [5, 'Edição de vídeos', 1800, 'recusada', 9],
                [2, 'Landing page', 2800, 'aprovada', -2],
                [0, 'Campanha de lançamento', 3900, 'aguardando', 10],
                [5, 'Animação de marca', 1650, 'aguardando', -3],
                [1, 'Cardápio digital', 1400, 'aprovada', -1],
                [4, 'Apresentação comercial', 1750, 'rascunho', 14],
                [3, 'Manual de marca', 2600, 'aprovada', -3],
            ];
            foreach (array_reverse($exemplos, true) as $i => [$indice,$titulo,$valor,$estado,$dias]) {
                $p = $clientes[$indice]->propostas()->make([
                    'titulo' => $titulo, 'validade' => today()->addDays($dias), 'desconto' => 0, 'total' => $valor * 100,
                    'observacoes' => 'Inclui duas rodadas de ajustes. Prazo de execução de 15 dias úteis após aprovação.',
                    'itens' => [
                        ['descricao' => 'Planejamento e pesquisa', 'quantidade' => 1, 'preco' => $valor * 20],
                        ['descricao' => $titulo, 'quantidade' => 1, 'preco' => $valor * 70],
                        ['descricao' => 'Revisão e entrega dos arquivos', 'quantidade' => 1, 'preco' => $valor * 10],
                    ],
                ]);
                $p->estado = $estado;
                $p->created_at = now()->subDays(15 + $i);
                $p->updated_at = now()->subDays($i);
                if ($estado !== 'rascunho') {
                    $p->token = Str::random(48);
                    $p->publicada_em = $p->created_at->addDay();
                }
                if (in_array($estado, ['aprovada', 'recusada'])) {
                    $p->respondida_em = $p->updated_at;
                }
                $p->save();
            }
        });
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Proposta;
use App\Services\Orcamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PropostaController extends Controller
{
    public function listar(Request $request)
    {
        $busca = mb_substr(trim($request->string('q')->toString()), 0, 80);
        $estado = $request->string('estado')->toString();
        $consulta = $request->user()->propostas()->with('cliente');
        if (isset(Proposta::ROTULOS[$estado])) {
            $consulta->situacaoAtual($estado);
        }
        if ($busca !== '') {
            $consulta->where(function ($query) use ($busca) {
                $query->where('titulo', 'like', "%{$busca}%")
                    ->orWhere('clientes.nome', 'like', "%{$busca}%");
                if (preg_match('/^(?:PR-)?0*(\d+)$/iD', $busca, $m)) {
                    $query->orWhere('propostas.id', (int) $m[1]);
                }
            });
        }
        $lista = $consulta->orderByDesc('propostas.id')->paginate(10)->withQueryString();

        return view('propostas.lista', compact('lista', 'busca', 'estado'));
    }

    public function formulario(Request $request, ?int $id = null)
    {
        $user = $request->user();
        $p = $id === null ? new Proposta : $user->propostas()->findOrFail($id);
        abort_if($p->exists && $p->estado !== 'rascunho', 409);
        $clientes = $user->clientes()->orderBy('nome')->get();

        return view('propostas.form', compact('clientes', 'p'));
    }

    public function salvar(Request $request, Orcamento $orcamento, ?int $id = null)
    {
        $user = $request->user();
        $dados = $request->validate([
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->where('user_id', $user->id)],
            'titulo' => 'required|string|min:2|max:90',
            'validade' => 'required|date_format:Y-m-d|after_or_equal:today',
            'observacoes' => 'nullable|string|max:1500',
            'itens' => 'required|array|min:1|max:25',
            'itens.*' => 'array:descricao,quantidade,preco',
            'itens.*.descricao' => 'required|string|max:100',
            'itens.*.quantidade' => 'required|integer|min:1|max:999',
            'itens.*.preco' => 'required|string|max:10',
            'desconto' => 'nullable|string|max:10',
        ], [
            'required' => 'Preencha todos os campos obrigatórios.',
            'cliente_id.exists' => 'Escolha um cliente da sua conta.',
            'validade.after_or_equal' => 'A validade precisa ser hoje ou uma data futura.',
            'itens.*.quantidade.*' => 'Use uma quantidade inteira entre 1 e 999.',
            'itens.max' => 'Inclua no máximo 25 serviços.',
            'titulo.min' => 'Dê um nome à proposta.',
            'max' => 'Um dos campos excede o tamanho permitido.',
        ]);
        $valores = $orcamento->calcular($dados['itens'], $dados['desconto'] ?? '0');
        $p = DB::transaction(function () use ($user, $id, $dados, $valores) {
            $p = $id === null ? new Proposta : $user->propostas()->findOrFail($id);
            abort_if($p->exists && $p->estado !== 'rascunho', 409);
            $p->cliente_id = $dados['cliente_id'];
            $p->fill($valores + ['titulo' => $dados['titulo'], 'validade' => $dados['validade'], 'observacoes' => $dados['observacoes'] ?? null]);
            $p->save();

            return $p;
        });

        return to_route('propostas.ver', $p->id)->with('aviso', 'Rascunho salvo. Confira os valores antes de gerar o link.');
    }

    public function ver(Request $request, int $id)
    {
        $p = $request->user()->propostas()->with('cliente.user')->findOrFail($id);

        return view('propostas.ver', compact('p'));
    }

    public function publicar(Request $request, int $id)
    {
        $p = $request->user()->propostas()->findOrFail($id);
        $ok = Proposta::whereKey($p->id)->where('estado', 'rascunho')->whereDate('validade', '>=', today())
            ->update(['estado' => 'aguardando', 'token' => Str::random(48), 'publicada_em' => now()]);
        if (! $ok) {
            return back()->withErrors(['estado' => 'Confira se a proposta ainda é um rascunho dentro da validade.']);
        }

        return to_route('propostas.ver', $id)->with('aviso', 'Link gerado. Copie e envie para o cliente.');
    }

    public function revogar(Request $request, int $id)
    {
        $p = $request->user()->propostas()->findOrFail($id);
        $ok = Proposta::whereKey($p->id)->where('estado', 'aguardando')
            ->update(['estado' => 'rascunho', 'token' => null, 'publicada_em' => null]);
        abort_unless($ok, 409);

        return to_route('propostas.ver', $id)->with('aviso', 'Link cancelado. O rascunho pode ser editado novamente.');
    }
}

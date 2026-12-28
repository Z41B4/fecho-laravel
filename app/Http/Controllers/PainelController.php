<?php

namespace App\Http\Controllers;

use App\Models\Proposta;
use App\Services\Exemplos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PainelController extends Controller
{
    public function inicio(Request $request)
    {
        $user = $request->user();
        $totais = [];
        foreach (Proposta::ROTULOS as $estado => $label) {
            $totais[$estado] = $user->propostas()->situacaoAtual($estado)->count();
        }
        $valor = $user->propostas()->situacaoAtual('aprovada')->sum('total');
        $pendente = $user->propostas()->situacaoAtual('aguardando')->sum('total');
        $lista = $user->propostas()->with('cliente')->orderByDesc('propostas.updated_at')->orderByDesc('propostas.id')->limit(6)->get();
        $vazio = ! $user->clientes()->exists();

        return view('inicio', compact('lista', 'totais', 'valor', 'pendente', 'vazio'));
    }

    public function exemplos(Request $request, Exemplos $exemplos)
    {
        $exemplos->carregar($request->user());

        return to_route('orcamentos')->with('aviso', 'Dados fictícios adicionados para explorar o painel.');
    }

    public function clientes(Request $request)
    {
        $lista = $request->user()->clientes()->orderBy('nome')->paginate(15);

        return view('clientes', compact('lista'));
    }

    public function adicionar(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => mb_strtolower((string) $request->string('email'))]);
        $dados = $request->validate([
            'nome' => 'required|string|min:2|max:90',
            'email' => ['required', 'email', 'max:150', Rule::unique('clientes')->where('user_id', $user->id)],
        ], [
            'email.unique' => 'Já existe um cliente com esse e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'nome.min' => 'Informe o nome do cliente.',
            'required' => 'Preencha os dois campos.',
        ]);
        $cliente = $user->clientes()->create($dados);
        if ($request->boolean('nova')) {
            return to_route('propostas.nova', ['cliente' => $cliente->id]);
        }

        return to_route('clientes')->with('aviso', 'Cliente cadastrado.');
    }
}

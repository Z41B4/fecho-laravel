<?php

namespace App\Http\Controllers;

use App\Models\Proposta;
use Illuminate\Http\Request;

class RespostaController extends Controller
{
    public function ver(string $token)
    {
        $p = Proposta::with('cliente.user')->where('token', $token)->first();
        if (! $p) {
            return response()->view('indisponivel', [], 404);
        }

        return response()->view('publica', compact('p'))->withHeaders([
            'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function responder(Request $request, string $token)
    {
        $dados = $request->validate([
            'estado' => 'required|in:aprovada,recusada',
            'comentario' => 'nullable|string|max:500',
        ], ['comentario.max' => 'Escreva até 500 caracteres.', 'estado.in' => 'Selecione uma resposta válida.']);

        // A condição faz parte da escrita. Duas abas não podem substituir a primeira decisão.
        $alteradas = Proposta::where('token', $token)->where('estado', 'aguardando')
            ->whereDate('validade', '>=', today())->update([
                'estado' => $dados['estado'], 'comentario' => $dados['comentario'] ?? null, 'respondida_em' => now(),
            ]);
        if (! $alteradas) {
            return response()->view('indisponivel', [], 409);
        }

        return to_route('publica', $token)->with('aviso', 'Resposta registrada. Obrigado!');
    }
}

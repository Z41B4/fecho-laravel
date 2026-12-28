<?php

namespace App\Http\Controllers;

use App\Models\Anuncio;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Negocio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GestaoController extends Controller
{
    public function painel()
    {
        return view('mercado.gestao', [
            'lista' => User::where('papel', '!=', 'admin')->latest('id')->paginate(20),
            'categorias' => Categoria::all(),
            'chamados' => Chamado::with('autor', 'anuncio')->whereNull('resposta')->latest('id')->get(),
            'total' => Negocio::whereNotNull('aceito_em')->count(),
            'volume' => Negocio::whereNotNull('pago_em')->sum('valor'),
        ]);
    }

    public function categoria(Request $r)
    {
        Categoria::create($r->validate(['nome' => 'required|string|min:2|max:50|unique:categorias,nome']));

        return back();
    }

    public function alternar(Categoria $categoria)
    {
        $categoria->update(['ativa' => ! $categoria->ativa]);

        return back();
    }

    public function conta(User $user)
    {
        abort_if($user->admin(), 403);
        $user->suspenso = ! $user->suspenso;
        $user->save();
        if ($user->suspenso) {
            $user->tokens()->delete();
        }

        return back();
    }

    public function chamado(Request $r, Anuncio $anuncio)
    {
        $dados = $r->validate(['motivo' => 'required|string|max:1000', 'negocio_id' => 'nullable|integer']);
        if (! empty($dados['negocio_id'])) {
            Gate::authorize('view', $anuncio->negocios()->findOrFail($dados['negocio_id']));
        } else {
            abort_if($anuncio->user_id === $r->user()->id, 403);
        }
        Chamado::create($dados + ['user_id' => $r->user()->id, 'anuncio_id' => $anuncio->id]);

        return back()->with('aviso', 'A equipe recebeu seu relato. Acompanhe em Avisos.');
    }

    public function resolver(Request $r, Chamado $chamado)
    {
        $chamado->update($r->validate(['resposta' => 'required|string|max:1000']));

        return back();
    }

    public function avisos(Request $r)
    {
        $u = $r->user();
        $lista = $u->notifications()->paginate(20);
        $u->unreadNotifications()->whereIn('id', $lista->pluck('id'))->update(['read_at' => now()]);
        $chamados = Chamado::whereUserId($u->id)->latest('id')->get();

        return view('mercado.avisos', compact('lista', 'chamados'));
    }
}

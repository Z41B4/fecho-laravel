<?php

namespace App\Http\Controllers;

use App\Models\Anuncio;
use App\Models\Negocio;
use App\Models\Registro;
use App\Services\Mesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class NegocioController extends Controller
{
    public function listar(Request $r)
    {
        $modo = $r->route()->getName();
        $q = Negocio::doUsuario($r->user())->with(['anuncio', 'empresa', 'freelancer']);
        if ($modo === 'contratos') {
            $q->whereNotNull('aceito_em');
        }
        if ($modo === 'negociacoes') {
            $q->whereNull('aceito_em');
        }
        $lista = $q->latest('updated_at')->latest('id')->paginate(15);

        return view('mercado.negocios', compact('lista', 'modo'));
    }

    public function ver(Negocio $negocio)
    {
        Gate::authorize('view', $negocio);
        $negocio->load('anuncio', 'empresa', 'freelancer', 'avaliacoes.autor');
        $registros = $negocio->registros()->with('autor')->orderBy('id')->get();

        return view('mercado.mesa', compact('negocio', 'registros'));
    }

    public function contrato(Negocio $negocio)
    {
        Gate::authorize('view', $negocio);
        abort_unless($negocio->contrato, 404);

        return view('mercado.contrato', ['n' => $negocio, 'c' => $negocio->contrato]);
    }

    public function historico(Request $r, Negocio $negocio)
    {
        Gate::authorize('view', $negocio);
        $desde = $r->integer('desde');
        $registros = $negocio->registros()->where('id', '>', $desde)->with('autor')->orderBy('id')->get();

        return response()->json(['versao' => $negocio->versao, 'html' => view('mercado.eventos', compact('registros'))->render()]);
    }

    public function arquivo(Registro $registro)
    {
        Gate::authorize('view', $registro->negocio);
        abort_unless($registro->arquivo, 404);

        return Storage::disk('local')->download($registro->arquivo, 'entrega-'.$registro->id.'.'.pathinfo($registro->arquivo, PATHINFO_EXTENSION));
    }

    private function validar(Request $r, bool $novo): array
    {
        return $r->validate([
            'acao' => $novo ? 'required|in:ofertar,contratar,mensagem' : 'required|in:ofertar,contratar,mensagem,recusar,retirar,aceitar,iniciar,entregar,ajustes,aprovar',
            'versao' => $novo ? 'exclude' : 'required_unless:acao,mensagem|integer|min:0',
            'texto' => 'required_if:acao,mensagem,entregar,ajustes|nullable|string|max:2000',
            'valor' => 'exclude_unless:acao,ofertar|required|string|max:10',
            'dias' => 'exclude_unless:acao,ofertar|required|integer|between:1,365',
            'arquivo' => 'exclude_unless:acao,entregar|nullable|file|mimes:pdf,png,jpg,webp|max:1800',
        ], ['texto.required_if' => 'Escreva uma mensagem para continuar.', 'arquivo.mimes' => 'Envie PDF, PNG, JPEG ou WebP.']);
    }

    public function abrir(Request $r, Anuncio $anuncio, Mesa $mesa)
    {
        $n = $mesa->abrir($anuncio, $r->user(), $this->validar($r, true));

        return redirect('/mesa/'.$n->id);
    }

    public function agir(Request $r, Negocio $negocio, Mesa $mesa)
    {
        Gate::authorize('view', $negocio);
        $dados = $this->validar($r, false);
        if (isset($dados['arquivo'])) {
            $dados['arquivo'] = $dados['arquivo']->store('entregas', 'local');
            abort_unless($dados['arquivo'], 500);
        }
        try {
            $mesa->responder($negocio, $r->user(), $dados);
        } catch (\Throwable $e) {
            if (! empty($dados['arquivo']) && ! Registro::whereArquivo($dados['arquivo'])->exists()) {
                Storage::disk('local')->delete($dados['arquivo']);
            }
            throw $e;
        }

        return $r->expectsJson() ? response()->noContent() : redirect('/mesa/'.$negocio->id);
    }

    public function avaliar(Request $r, Negocio $negocio)
    {
        Gate::authorize('view', $negocio);
        abort_unless($negocio->estado === 'finalizado', 409);
        $dados = $r->validate(['nota' => 'required|integer|between:1,5', 'texto' => 'required|string|max:800']);
        $negocio->avaliacoes()->firstOrCreate(['user_id' => $r->user()->id], $dados + ['destino_id' => $negocio->outro($r->user())->id]);

        return back()->with('aviso','Avaliação registrada.');
    }
}

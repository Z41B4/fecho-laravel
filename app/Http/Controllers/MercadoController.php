<?php

namespace App\Http\Controllers;

use App\Models\Anuncio;
use App\Models\Categoria;
use App\Models\Negocio;
use App\Models\User;
use App\Services\Mesa;
use App\Services\Orcamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MercadoController extends Controller
{
    public function inicio(Request $r)
    {
        $u = $r->user();
        if (! $u) {
            $servicos = Anuncio::catalogo()->whereTipo('servico')->latest('id')->limit(3)->get();
            $vagas = Anuncio::catalogo()->whereTipo('oportunidade')->latest('id')->limit(3)->get();

            return view('mercado.capa', compact('servicos', 'vagas'));
        }
        if ($u->admin()) {
            return redirect('/gestao');
        }
        $base = Negocio::doUsuario($u);
        $contratos = (clone $base)->whereNotNull('aceito_em');
        $total = (clone $contratos)->sum('valor');
        $pago = (clone $contratos)->whereNotNull('pago_em')->sum('valor');
        $ativos = (clone $contratos)->whereNull('pago_em')->count();
        $pendentes = (clone $base)->whereEstado('negociando')->where('autor_id', '!=', $u->id)->count();
        $negocios = $base->with(['empresa', 'freelancer', 'anuncio'])->latest('updated_at')->latest('id')->limit(4)->get();
        $meus = $u->anuncios()->with('categoria')->latest('id')->limit(3)->get();
        $sugestoes = Anuncio::catalogo()->whereTipo($u->empresa() ? 'servico' : 'oportunidade')->latest('id')->limit(3)->get();

        return view('mercado.painel', compact('total', 'pago', 'ativos', 'pendentes', 'negocios', 'meus', 'sugestoes'));
    }

    private function filtros(Request $r): array
    {
        $f = $r->validate(['q' => 'nullable|string|max:100', 'categoria' => 'nullable|integer', 'ate' => 'nullable|string|max:10', 'nota' => 'nullable|integer|between:1,5']);
        $teto = isset($f['ate']) ? Orcamento::centavos($f['ate']) : null;

        return [$f['q'] ?? '', $f['categoria'] ?? null, $teto, $f['nota'] ?? null];
    }

    public function catalogo(Request $r)
    {
        [$busca,$cat,$teto,$nota] = $this->filtros($r);
        $modo = $r->route()->getName();
        $categorias = Categoria::orderBy('nome')->get();
        $q = match ($modo) {
            'meus' => $r->user()->anuncios()->with(['categoria', 'autor'])->withCount(['negocios' => fn ($n) => $n->whereEstado('negociando')]),
            'salvos' => Anuncio::catalogo()->whereIn('id', $r->user()->favoritos()->select('anuncios.id')),
            default => Anuncio::catalogo()->whereTipo($modo === 'servicos' ? 'servico' : 'oportunidade'),
        };
        $lista = $q->when($busca, fn ($b) => $b->where(fn ($s) => $s->where('titulo', 'like', "%$busca%")
            ->orWhere('descricao', 'like', "%$busca%")->orWhereHas('autor', fn ($a) => $a->where('name', 'like', "%$busca%"))))
            ->when($cat, fn ($b) => $b->whereCategoriaId($cat))
            ->when($teto !== null, fn ($b) => $b->where('valor', '<=', $teto))
            ->when($nota, fn ($b) => $b->whereHas('autor', fn ($u) => $u->whereRaw('(select avg(nota) from avaliacoes where destino_id = users.id) >= ?', [(int) $nota])))
            ->latest('id')->paginate(12)->withQueryString();

        return view('mercado.catalogo', compact('lista', 'categorias', 'modo'));
    }

    public function profissionais(Request $r)
    {
        [$busca,$cat,$teto,$nota] = $this->filtros($r);
        $categorias = Categoria::orderBy('nome')->get();
        $lista = User::reputacao()->wherePapel('freelancer')->whereSuspenso(false)
            ->where(fn ($q) => $q->where('name', 'like', "%$busca%")->orWhere('habilidades', 'like', "%$busca%"))
            ->when($cat || $teto !== null, fn ($q) => $q->whereHas('anuncios', fn ($a) => $a->visiveis()
                ->when($cat, fn ($b) => $b->whereCategoriaId($cat))->when($teto !== null, fn ($b) => $b->where('valor', '<=', $teto))))
            ->when($nota, fn ($q) => $q->whereRaw('(select avg(nota) from avaliacoes where destino_id = users.id) >= ?', [(int) $nota]))
            ->withMin(['anuncios' => fn ($a) => $a->visiveis()], 'valor')->orderByDesc('avaliacoes_avg_nota')->orderBy('name')
            ->paginate(12)->withQueryString();

        return view('mercado.catalogo', ['modo' => 'profissionais'] + compact('lista', 'categorias'));
    }

    public function novo()
    {
        return view('mercado.novo', ['categorias' => Categoria::whereAtiva(true)->orderBy('nome')->get()]);
    }

    public function publicar(Request $r)
    {
        $dados = $r->validate([
            'titulo' => 'required|string|min:4|max:100', 'descricao' => 'required|string|min:10|max:4000',
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')->where('ativa', true)],
            'valor' => 'required|string|max:10', 'dias' => 'required|integer|between:1,365',
        ], ['descricao.min' => 'Descreva o serviço em pelo menos 10 caracteres.']);
        $dados['valor'] = Orcamento::centavos($dados['valor']);
        if (! $dados['valor']) {
            return back()->withInput()->withErrors(['valor' => 'Informe um valor maior que zero.']);
        }
        $dados['tipo'] = $r->user()->empresa() ? 'oportunidade' : 'servico';
        $a = $r->user()->anuncios()->create($dados);

        return redirect('/anuncios/'.$a->id)->with('aviso', 'Publicado! Seu anúncio já aparece na busca.');
    }

    public function ver(Request $r, Anuncio $anuncio)
    {
        $u = $r->user();
        $dono = $anuncio->user_id === $u?->id;
        abort_unless($dono || $u?->admin() || ($anuncio->estado === 'aberto' && ! $anuncio->autor->suspenso), 404);
        $anuncio->load(['categoria', 'autor' => fn ($a) => $a->reputacao()]);
        $negocios = $u ? $anuncio->negocios()->doUsuario($u)->with(['empresa', 'freelancer', 'anuncio'])->latest('id')->get() : collect();
        $atual = $negocios->whereNotIn('estado', ['recusado', 'encerrado', 'finalizado'])->first();
        $salvo = $u?->favoritos()->whereKey($anuncio->id)->exists();

        return view('mercado.anuncio', compact('anuncio', 'dono', 'negocios', 'atual', 'salvo'));
    }

    public function encerrar(Request $r, Anuncio $anuncio, Mesa $mesa)
    {
        DB::transaction(function () use ($r, $anuncio, $mesa) {
            $a = Anuncio::lockForUpdate()->findOrFail($anuncio->id);
            abort_unless($a->user_id === $r->user()->id || $r->user()->admin(), 403);
            abort_unless($a->estado === 'aberto', 409);
            $a->update(['estado' => 'encerrado']);
            $mesa->encerrarOutros($a);
        });

        return back()->with('aviso', 'Anúncio encerrado. Os contratos existentes continuam válidos.');
    }

    public function salvar(Request $r, Anuncio $anuncio)
    {
        abort_unless($anuncio->estado === 'aberto' && $anuncio->user_id !== $r->user()->id, 403);
        $r->user()->favoritos()->toggle($anuncio->id);

        return back();
    }

    public function perfil(User $user)
    {
        abort_if($user->suspenso || $user->admin(), 404);
        $user->loadAvg('avaliacoes', 'nota')->loadCount('avaliacoes');
        $anuncios = Anuncio::catalogo()->whereUserId($user->id)->latest('id')->get();
        $lista = $user->avaliacoes()->with('autor')->latest('id')->paginate(8);

        return view('mercado.perfil', compact('user', 'lista', 'anuncios'));
    }

    public function atualizar(Request $r)
    {
        $dados = $r->validate(['name' => 'required|string|min:2|max:60', 'bio' => 'nullable|string|max:1000',
            'habilidades' => 'nullable|string|max:180', 'portfolio' => 'nullable|url:http,https|max:500',
            'foto' => 'nullable|file|mimes:jpeg,png,webp|max:1800|dimensions:max_width=3500,max_height=3500']);
        $u = $r->user();
        $antiga = $u->foto;
        if ($r->hasFile('foto')) {
            $dados['foto'] = $r->file('foto')->store('fotos', 'local');
            abort_unless($dados['foto'], 500);
        } else {
            unset($dados['foto']);
        }
        $u->forceFill($dados)->save();
        if (isset($dados['foto']) && $antiga) {
            Storage::disk('local')->delete($antiga);
        }

        return redirect('/perfis/'.$u->id)->with('aviso','Perfil atualizado.');
    }

    public function foto(User $user)
    {
        abort_unless($user->foto && ! $user->suspenso,404);

        return Storage::disk('local')->response($user->foto,null,['X-Content-Type-Options' => 'nosniff']);
    }
}

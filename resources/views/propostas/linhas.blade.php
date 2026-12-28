<div class="linha cab"><span>Proposta</span><span>Cliente</span><span>Validade</span><span>Valor</span><span>Situação</span></div>
@forelse($lista as $p)
<a class="linha registro" href="{{ route('propostas.ver',$p->id) }}">
<div><b>{{ $p->titulo }}</b><small>{{ $p->codigo() }}</small></div>
<span>{{ $p->cliente->nome }}</span>
<span>{{ $p->validade->format('d/m/Y') }}</span>
<b>{{ \App\Services\Orcamento::reais($p->total) }}</b>
<span><em class="tag {{ $p->situacao() }}">{{ \App\Models\Proposta::ROTULOS[$p->situacao()] }}</em></span>
<x-icon name="next" size="15"/>
</a>
@empty
<div class="vazia">Nenhuma proposta encontrada.</div>
@endforelse

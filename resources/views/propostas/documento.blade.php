@php($reais = fn($n)=>\App\Services\Orcamento::reais($n))
<section class="card documento">
<div class="entre">
<strong class="codigo micro"><img src="/fecho.svg" width="23" alt=""> PROPOSTA &nbsp; / &nbsp; {{ $p->codigo() }}</strong>
<em class="tag {{ $p->situacao() }}">{{ \App\Models\Proposta::ROTULOS[$p->situacao()] }}</em>
</div>
<h1>{{ $p->titulo }}</h1>
<div class="partes">
<div><small>De</small><b>{{ $p->cliente->user->name }}</b></div>
<div><small>Para</small><b>{{ $p->cliente->nome }}</b></div>
<div><small>Válida até</small><b>{{ $p->validade->format('d/m/Y') }}</b></div>
</div>
<div class="servicos">
@foreach($p->itens as $item)
<div class="entre">
<div>{{ $item['descricao'] }}<small>{{ $item['quantidade'] }} × {{ $reais($item['preco']) }}</small></div>
<b>{{ $reais($item['quantidade']*$item['preco']) }}</b>
</div>
@endforeach
</div>
@if($p->desconto)
<div class="entre"><span>Desconto</span><span>− {{ $reais($p->desconto) }}</span></div>
@endif
<div class="entre total"><b>Valor total</b><strong>{{ $reais($p->total) }}</strong></div>
@if($p->observacoes)
<h3>Condições e observações</h3><p class="texto">{{ $p->observacoes }}</p>
@endif
@if($p->respondida_em)
<div class="resposta"><b>{{ \App\Models\Proposta::ROTULOS[$p->estado] }} em {{ $p->respondida_em->format('d/m/Y \à\s H:i') }}</b>
@if($p->comentario)<p class="texto">{{ $p->comentario }}</p>@endif</div>
@elseif($p->situacao()==='expirada')
<div class="resposta">O prazo para responder terminou.</div>
@endif
</section>

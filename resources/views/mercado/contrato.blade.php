@extends('base')
@section('titulo','Contrato')
@section('conteudo')
<div class="entre secao noprint"><a href="/mesa/{{ $n->id }}" class="link">← Conversa</a><button class="btn" onclick="window.print()">Imprimir / PDF</button></div>
<article class="folha acordo campos">
    <span class="micro">Fecho · Contrato #{{ $n->id }} · {{ $n->aceito_em->format('d/m/Y H:i') }}</span>
    <h1>{{ $c['titulo'] }}</h1>
    <div class="dupla"><div>Empresa<h3>{{ $c['empresa'] }}</h3></div><div>Freelancer<h3>{{ $c['freelancer'] }}</h3></div></div>
    <div><h3>Escopo acordado</h3><p class="texto">{{ $c['escopo'] }}</p></div>
    @if($c['condicoes'])<div><h3>Condições da oferta aceita</h3><p class="texto">{{ $c['condicoes'] }}</p></div>@endif
    <div class="dupla"><div>Valor<h2>@brl($c['valor'])</h2></div><div>Entrega<h3>{{ $c['vencimento'] }} · {{ $c['dias'] }} dia(s)</h3></div></div>
    <small>Oferta de {{ $c['ofertante']===$n->empresa_id?$c['empresa']:$c['freelancer'] }}, aceita por {{ $c['aceite']===$n->empresa_id?$c['empresa']:$c['freelancer'] }}. Registro de demonstração sem assinatura digital ou pagamento real.</small>
</article>
@endsection

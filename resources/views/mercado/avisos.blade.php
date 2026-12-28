@extends('base')
@section('titulo','Avisos')
@section('conteudo')
<header><h1>Avisos<span>.</span></h1></header>
@foreach($chamados as $c)<div class="folha">Chamado #{{ $c->id }} · {{ $c->motivo }}<p>{{ $c->resposta?:'Aguardando análise' }}</p></div>@endforeach
@forelse($lista as $av)
<a href="/mesa/{{ $av->data['negocio'] }}" class="linha"><div><b>{{ $av->data['acao'] }} · {{ $av->data['titulo'] }}</b><small>{{ $av->created_at->format('d/m/Y · H:i') }}</small></div><x-icon name="diagonal"/></a>
@empty<p>Nenhuma atualização por enquanto.</p>@endforelse
@include('paginacao')
@endsection

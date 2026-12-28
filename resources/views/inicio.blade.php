@extends('base')
@section('titulo','Visão geral')
@section('conteudo')
<header>
<div><h1>Visão geral</h1><p>Resumo das suas propostas comerciais</p></div>
<a class="btn" href="{{ route('propostas.nova') }}"><x-icon name="plus" size="18"/>Nova proposta</a>
</header>
@if($vazio)
<form class="card boas" action="{{ route('exemplos') }}" method="post">@csrf
<div><h2>Comece por aqui</h2><p>Cadastre seu primeiro cliente ou explore o painel com dados fictícios.</p></div>
<div class="botoes"><button class="btn claro">Carregar exemplos</button><a class="btn" href="{{ route('clientes') }}">Cadastrar cliente</a></div>
</form>
@else
<div class="resumo">
<section class="hero">
<span>Valor aprovado</span>
<strong>{{ \App\Services\Orcamento::reais($valor) }}</strong>
<div>{{ $totais['aprovada'] }} {{ $totais['aprovada']===1?'proposta aprovada':'propostas aprovadas' }}</div>
<a href="{{ route('propostas.lista',['estado'=>'aguardando']) }}">{{ \App\Services\Orcamento::reais($pendente) }} em aberto <x-icon name="arrow" size="16"/></a>
</section>
<section class="card status">
<div class="entre"><h2>Por situação</h2><b>{{ array_sum($totais) }} no total</b></div>
<div class="barra" aria-hidden="true">
@foreach($totais as $key=>$qtd)
@if($qtd)<span class="{{ $key }}" style="flex:{{ $qtd }}"></span>@endif
@endforeach
</div>
<div class="legenda">
@foreach(\App\Models\Proposta::ROTULOS as $key=>$nome)
<a class="{{ $key }}" href="{{ route('propostas.lista',['estado'=>$key]) }}">{{ $nome }} <b>{{ $totais[$key] }}</b></a>
@endforeach
</div>
</section>
</div>
<section class="card tabela">
<div class="entre"><h2>Propostas recentes</h2><a class="link" href="{{ route('propostas.lista') }}">Ver todas <x-icon name="arrow" size="16"/></a></div>
@include('propostas.linhas')
</section>
@endif
@endsection

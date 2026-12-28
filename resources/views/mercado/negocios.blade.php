@extends('base')
@section('titulo','Projetos')
@section('conteudo')
<header><h1>{{ ['contratos'=>'Contratos','negociacoes'=>'Negociações','mensagens'=>'Mensagens'][$modo] }}<span>.</span></h1>
<div class="botoes">
@foreach(['mensagens'=>'Todas as conversas','negociacoes'=>'Negociações','contratos'=>'Contratos'] as $url=>$nome)
<a href="/{{ $url }}" class="btn {{ $modo===$url?'':'claro' }}">{{ $nome }}</a>
@endforeach
</div></header>
@include('mercado.linhas',['itens'=>$lista])
@include('paginacao')
@endsection

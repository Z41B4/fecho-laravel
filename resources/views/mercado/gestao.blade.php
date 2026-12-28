@extends('base')
@section('titulo','Administração')
@section('conteudo')
<header><h1>Administração<span>.</span></h1></header>
<div class="numeros">
<div><small>Usuários</small><b>{{ $lista->total() }}</b></div><div><small>Contratos</small><b>{{ $total }}</b></div>
<div><small>Volume simulado</small><b>@brl($volume)</b></div><div><small>Chamados abertos</small><b>{{ $chamados->count() }}</b></div>
</div>
<h2 class="secao">Denúncias e mediações</h2>
@forelse($chamados as $c)
<section class="folha">
<a class="link" href="/anuncios/{{ $c->anuncio_id }}">{{ $c->anuncio->titulo }} <x-icon name="diagonal" size="14"/></a>
<p>{{ $c->autor->name }} · {{ $c->negocio_id?'Negociação #'.$c->negocio_id:'Anúncio' }}</p><p>{{ $c->motivo }}</p>
<form class="filtros" action="/gestao/chamados/{{ $c->id }}" method="post">@csrf<input required name="resposta" placeholder="Resposta ao solicitante" maxlength="1000"><button class="btn">Responder e fechar</button></form>
</section>
@empty<p>Nenhum chamado aberto.</p>@endforelse
<h2 class="secao">Categorias</h2>
<div class="botoes">@foreach($categorias as $c)
<form action="/gestao/categorias/{{ $c->id }}" method="post">@csrf<button class="btn {{ $c->ativa?'claro':'' }}">{{ $c->nome }} · {{ $c->ativa?'Pausar':'Ativar' }}</button></form>
@endforeach</div>
<form class="filtros" action="/gestao/categorias" method="post">@csrf<input required name="nome" maxlength="50" placeholder="Nova categoria"><button class="btn">Adicionar</button></form>
<h2 class="secao">Contas</h2>
@foreach($lista as $user)<form action="/gestao/usuarios/{{ $user->id }}" method="post" class="linha">@csrf<div><b>{{ $user->name }}</b><small>{{ $user->email }} · {{ $user->papel }}</small></div>
<button class="btn claro" data-confirmar="Alterar o acesso desta conta?">{{ $user->suspenso?'Reativar':'Suspender' }}</button></form>@endforeach
@include('paginacao')
@endsection

@extends('base')
@section('titulo','Painel')
@section('conteudo')
@php($empresa=$eu->empresa())
<section class="bemvindo">
    <div>
        <span class="micro"><img src="/fecho.svg" width="14" alt=""> {{ $empresa?'Empresa':'Freelancer' }}</span>
        <h1>Olá, <i>{{ $eu->name }}</i><span>.</span></h1>
        <div class="botoes">
            <a class="btn" href="/publicar"><x-icon name="plus" size="16"/> {{ $empresa?'Publicar oportunidade':'Publicar serviço' }}</a>
            <a class="btn claro" href="{{ $empresa?'/servicos':'/oportunidades' }}">{{ $empresa?'Encontrar serviços':'Buscar trabalhos' }}</a>
        </div>
    </div>
    <img src="/mascote.svg" alt="">
</section>
<div id="financeiro" class="numeros">
    <a href="/negociacoes"><small>Sua vez de responder</small><b>{{ $pendentes }}</b></a>
    <a href="/contratos"><small>Contratos em curso</small><b>{{ $ativos }}</b></a>
    <a href="/contratos"><small>Valor contratado</small><b>@brl($total)</b></a>
    <a href="/contratos"><small>{{ $empresa?'Pago':'Recebido' }} · simulação</small><b>@brl($pago)</b></a>
</div>
<div class="dois">
    <section>
        <div class="entre secao"><h2>Últimas conversas</h2><a class="link" href="/mensagens">Todas <x-icon name="diagonal" size="14"/></a></div>
        @include('mercado.linhas',['itens'=>$negocios])
    </section>
    <section>
        <div class="entre secao"><h2>{{ $empresa?'Minhas oportunidades':'Meus serviços' }}</h2><a class="link" href="/meus">Ver mais <x-icon name="diagonal" size="14"/></a></div>
        @forelse($meus as $a)
        <a class="mini" data-cor="{{ ($a->categoria_id-1)%6 }}" href="/anuncios/{{ $a->id }}"><x-icon name="folder"/><div><b>{{ $a->titulo }}</b><small>{{ ucfirst($a->estado) }} · {{ $a->preco() }}</small></div><x-icon name="diagonal" size="17"/></a>
        @empty
        <a class="mini" data-cor="3" href="/publicar"><x-icon name="folder"/><div><b>{{ $empresa?'Conte o que precisa':'O que você faz de melhor?' }}</b><small>{{ $empresa?'Publique uma vaga e receba propostas.':'Cadastre seu primeiro serviço.' }}</small></div><x-icon name="plus"/></a>
        @endforelse
        <div class="atalhos"><a href="/salvos">♡ Salvos</a><a href="/perfil">Editar perfil</a>@if(!$empresa)<a href="/orcamentos">Orçamentos por link <x-icon name="diagonal" size="14"/></a>@endif</div>
    </section>
</div>
<div class="entre secao"><h2>{{ $empresa?'Serviços recentes':'Novas oportunidades' }}</h2><a class="link" href="{{ $empresa?'/servicos':'/oportunidades' }}">Explorar <x-icon name="diagonal" size="14"/></a></div>
@include('mercado.cards',['itens'=>$sugestoes])
@endsection

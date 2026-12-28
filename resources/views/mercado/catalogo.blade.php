@extends('base')
@section('titulo','Explorar')
@section('conteudo')
@php($nomes=['servicos'=>'Serviços','profissionais'=>'Profissionais','oportunidades'=>'Oportunidades','meus'=>$eu?->empresa()?'Minhas oportunidades':'Meus serviços','salvos'=>'Salvos'])
<header><h1>{{ $nomes[$modo] }}<span>.</span></h1>
@can('participar')
    @if($modo==='meus' || ($modo==='servicos' && $eu->freelancer()) || ($modo==='oportunidades' && $eu->empresa()))
    <a href="/publicar" class="btn"><x-icon name="plus" size="16"/>{{ $eu->empresa()?'Publicar oportunidade':'Publicar serviço' }}</a>
    @else<a class="link" href="/salvos"><x-icon name="heart" size="17"/> Salvos</a>@endif
@endcan
</header>
<form class="filtros">
    <input name="q" type="search" placeholder="{{ $modo==='profissionais'?'Nome ou habilidade':'Buscar no mural' }}" aria-label="Buscar" value="{{ request('q') }}">
    <select name="categoria" aria-label="Categoria"><option value="">Todas as categorias</option>
    @foreach($categorias as $c)<option value="{{ $c->id }}" @selected(request('categoria')==$c->id)>{{ $c->nome }}</option>@endforeach</select>
    <input name="ate" inputmode="decimal" aria-label="Valor máximo" placeholder="Até R$" value="{{ request('ate') }}">
    @if(in_array($modo,['servicos','profissionais']))
    <select name="nota" aria-label="Nota mínima"><option value="">Avaliação</option>@foreach([5,4,3] as $i)<option value="{{ $i }}" @selected(request('nota')==$i)>{{ $i }} ★ ou mais</option>@endforeach</select>
    @endif
    <button class="btn"><x-icon name="search" size="16"/>Filtrar</button>
</form>
<div class="entre resultados"><span>{{ $lista->total() }} {{ $lista->total()===1?'resultado':'resultados' }}</span>@if(request()->query())<a class="link" href="{{ url()->current() }}">Limpar filtros</a>@endif</div>
@if($modo==='profissionais')
<div class="grade">
@forelse($lista as $pessoa)
    <a href="/perfis/{{ $pessoa->id }}" class="folha pessoa">
        @include('mercado.identidade')
        <h3>{{ $pessoa->habilidades?:'Freelancer' }}</h3><p>{{ Str::limit($pessoa->bio,140) }}</p>
        <div class="rodape">@if($pessoa->anuncios_min_valor)<b>A partir de @brl($pessoa->anuncios_min_valor)</b>@else Ver perfil @endif <x-icon name="diagonal"/></div>
    </a>
@empty<div class="vazia">Nenhum profissional encontrado.</div>@endforelse
</div>
@else
@include('mercado.cards',['itens'=>$lista,'vazio'=>'Nenhum anúncio encontrado.'])
@endif
@include('paginacao')
@endsection

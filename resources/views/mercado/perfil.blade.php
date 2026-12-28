@extends('base')
@section('titulo',$user->name)
@section('conteudo')
<header><h1>{{ $user->name }}<span>.</span></h1>@if($eu?->id===$user->id)<a class="btn" href="/perfil">Editar perfil</a>@endif</header>
<section class="folha pessoa">
@include('mercado.identidade',['pessoa'=>$user])
<h3>{{ ucfirst($user->papel) }} · {{ $user->habilidades }}</h3><p class="texto">{{ $user->bio }}</p>
@if($user->portfolio)<a href="{{ $user->portfolio }}" target="_blank" rel="noopener noreferrer nofollow" class="link">Site / Portfólio <x-icon name="diagonal" size="14"/></a>@endif
</section>
<h2 class="secao">{{ $user->empresa()?'Oportunidades':'Serviços' }}</h2>
@include('mercado.cards',['itens'=>$anuncios])
<h2 class="secao">Avaliações</h2>
@forelse($lista as $a)<div class="folha"><b>{{ $a->autor->name }} · {{ $a->nota }} ★</b><p>{{ $a->texto }}</p></div>@empty<p>Ainda sem avaliações.</p>@endforelse
@include('paginacao')
@endsection

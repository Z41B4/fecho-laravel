@extends('base')
@section('titulo',$anuncio->titulo)
@section('conteudo')
@php($a=$anuncio)
@php($destino='/anuncios/'.$a->id.'/negociar')
<div class="entre secao"><a class="link" href="{{ $dono?'/meus':($a->servico()?'/servicos':'/oportunidades') }}">← {{ $dono?'Meus anúncios':($a->servico()?'Serviços':'Oportunidades') }}</a>
@if(!$dono && $eu && !$eu->admin() && $a->estado==='aberto')
<form method="post" action="/anuncios/{{ $a->id }}/salvar">@csrf<button class="link">{{ $salvo?'♥ Remover dos salvos':'♡ Salvar anúncio' }}</button></form>
@endif</div>
<div class="divisao">
    <section>
        <div class="banner" data-cor="{{ ($a->categoria_id-1)%6 }}">
            <div><span class="micro">{{ $a->servico()?'Serviço':'Oportunidade' }} · {{ $a->categoria->nome }}</span><h1>{{ $a->titulo }}</h1></div>
            <img src="/artes/{{ ($a->categoria_id-1)%6 }}.svg" alt="">
        </div>
        <a class="autor" href="/perfis/{{ $a->user_id }}">@include('mercado.identidade',['pessoa'=>$a->autor]) <span>Ver perfil <x-icon name="diagonal" size="14"/></span></a>
        <h2>Sobre o projeto</h2><p class="texto">{{ $a->descricao }}</p>
        @if($dono || $negocios->isNotEmpty())
        <h2 class="secao">{{ $dono?'Conversas e propostas':'Suas conversas' }}</h2>
        @include('mercado.linhas',['itens'=>$negocios])
        @endif
    </section>
    <aside class="folha ferramentas-mesa">
        <div><small>{{ $a->servico()?'Preço do serviço':'Orçamento máximo' }}</small><h2>{{ $a->preco() }}</h2>
        <p><x-icon name="clock" size="16"/> Entrega em {{ $a->dias }} dia(s)</p></div>
        @if($a->estado!=='aberto')<b>Anúncio {{ $a->estado }}</b>
        @elseif($dono || $eu?->admin())
            <p>Encerrar remove o anúncio do mural e fecha as negociações sem contrato.</p>
            <form action="/anuncios/{{ $a->id }}/encerrar" method="post">@csrf<button class="btn claro" data-confirmar="Encerrar este anúncio?">Encerrar anúncio</button></form>
        @elseif(!$eu)
            <a class="btn" href="/entrar">Entrar para negociar</a>
            <a class="btn claro" href="/cadastro?papel={{ $a->servico()?'empresa':'freelancer' }}">Criar conta</a>
        @elseif($atual)
            <a class="btn" href="/mesa/{{ $atual->id }}">Continuar conversa <x-icon name="diagonal" size="14"/></a>
        @elseif($eu->empresa()===$a->servico())
            @include('mercado.oferta',['direta'=>$a->servico(),'contra'=>$a->servico(),'versao'=>0,'valor'=>$a->valor,'dias'=>$a->dias])
            <details><summary class="btn claro">Conversar</summary><form action="{{ $destino }}" method="post" class="campos">@csrf
                <label>Sua mensagem<textarea name="texto" maxlength="2000" required></textarea></label><button class="btn" name="acao" value="mensagem">Iniciar conversa</button>
            </form></details>
            <small>Pagamentos simulados. Nenhuma cobrança real.</small>
        @else
            <p>{{ $a->servico()?'Apenas empresas contratam serviços.':'Apenas freelancers podem se candidatar.' }}</p>
        @endif
        @if($eu && !$dono && !$eu->admin())@include('mercado.chamado')@endif
    </aside>
</div>
@endsection

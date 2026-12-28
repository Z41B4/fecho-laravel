@extends('base')
@section('titulo',$negocio->anuncio->titulo)
@section('conteudo')
@php
    $n=$negocio;
    $anuncio=$n->anuncio;
    $destino='/mesa/'.$n->id;
    $outro=$n->outro($eu);
    $fechado=in_array($n->estado,['recusado','encerrado']);
@endphp
<div class="entre secao"><a class="link" href="/mensagens">← Conversas</a><span class="situacao vez">{{ $n->status() }}</span></div>
<h1 class="titulomesa">{{ $anuncio->titulo }}<span>.</span></h1>
<div class="divisao">
    <section class="folha batepapo" data-chat="{{ $n->id }}" data-versao="{{ $n->versao }}" @if(config('broadcasting.default')==='reverb') data-chave="{{ config('broadcasting.connections.reverb.key') }}" data-porta="{{ config('broadcasting.connections.reverb.options.port') }}" @endif>
        <a class="identidade" href="/perfis/{{ $outro->id }}">@include('mercado.avatar',['pessoa'=>$outro]) <b>{{ $outro->name }}</b> <small>{{ ucfirst($outro->papel) }} <x-icon name="diagonal" size="14"/></small></a>
        <div class="historico" aria-live="polite">@include('mercado.eventos')</div>
        <a href="{{ $destino }}" class="alerta link" hidden data-atualizar>A negociação mudou. Atualizar condições <x-icon name="diagonal" size="14"/></a>
        @unless($fechado)
        <form class="escrever" action="{{ $destino }}" method="post">@csrf<input type="hidden" name="acao" value="mensagem">
            <textarea required name="texto" rows="2" aria-label="Mensagem" maxlength="2000" placeholder="Escreva uma mensagem…"></textarea><button class="btn" aria-label="Enviar mensagem"><x-icon name="send" size="19"/></button>
        </form>
        @endunless
    </section>
    <aside class="folha ferramentas-mesa">
        <div>
            <small>{{ $n->contrato?'Valor contratado':($n->estado==='conversa'?'Valor anunciado':'Última oferta') }}</small>
            <h2>{{ $n->preco() }}</h2><p>Prazo de {{ $n->dias }} dia(s)</p>
            @if($n->contrato)
                <p>Entrega até {{ $n->contrato['vencimento'] }}</p>
                <a class="link" href="/contratos/{{ $n->id }}">Ver contrato <x-icon name="diagonal" size="14"/></a>
            @elseif($anuncio->estado==='aberto')<a class="link" href="/anuncios/{{ $anuncio->id }}">Ver anúncio <x-icon name="diagonal" size="14"/></a>@endif
        </div>
        @if($n->estado==='negociando' && $n->minhaVez($eu))
            <b>É a sua vez de responder</b>
            <form method="post" action="{{ $destino }}">@csrf<input type="hidden" name="versao" value="{{ $n->versao }}"><button class="btn" name="acao" value="aceitar" data-confirmar="Aceitar a última oferta e gerar o contrato?">Aceitar proposta</button></form>
            @include('mercado.oferta',['direta'=>false,'contra'=>true,'versao'=>$n->versao,'valor'=>$n->valor,'dias'=>$n->dias])
            <form method="post" action="{{ $destino }}">@csrf<input type="hidden" name="versao" value="{{ $n->versao }}"><button class="btn claro" name="acao" value="recusar" data-confirmar="Recusar esta proposta?">Recusar proposta</button></form>
        @elseif(in_array($n->estado,['conversa','negociando']))
            @if($n->estado==='conversa' && $anuncio->user_id!==$eu->id)
            @include('mercado.oferta',['direta'=>$anuncio->servico(),'contra'=>$anuncio->servico(),'versao'=>$n->versao,'valor'=>$n->valor,'dias'=>$n->dias])
            @else<p>Aguardando {{ $outro->name }}.</p>@endif
            <form method="post" action="{{ $destino }}">@csrf<input type="hidden" name="versao" value="{{ $n->versao }}"><button class="btn claro" name="acao" value="retirar" data-confirmar="Encerrar esta negociação?">Encerrar negociação</button></form>
        @elseif($n->minhaVez($eu))
            <form method="post" action="{{ $destino }}" class="campos" enctype="multipart/form-data">@csrf<input type="hidden" name="versao" value="{{ $n->versao }}">
            @if($n->estado==='contratado')
                <button class="btn" name="acao" value="iniciar">Iniciar trabalho</button>
            @elseif($n->estado==='entregue')
                <button class="btn" name="acao" value="aprovar" data-confirmar="Aprovar a entrega e concluir o contrato?">Aprovar entrega</button>
            @else
                <label>Detalhes ou link da entrega<textarea required name="texto" maxlength="2000"></textarea></label>
                <label>Arquivo opcional<input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.webp,.png"></label><small>PDF ou imagem de até 1,8 MB</small>
                <button class="btn" name="acao" value="entregar">Enviar entrega</button>
            @endif
            </form>
            @if($n->estado==='entregue')
            <details><summary class="btn claro">Pedir ajustes</summary>
            <form method="post" action="{{ $destino }}" class="campos">@csrf<input type="hidden" name="versao" value="{{ $n->versao }}">
                <label>O que precisa mudar?<textarea required name="texto" maxlength="2000"></textarea></label>
                <button class="btn" name="acao" value="ajustes">Solicitar ajustes</button>
            </form></details>
            @endif
        @elseif($n->estado==='finalizado')
            <b>✓ Pagamento simulado registrado</b>
            @foreach($n->avaliacoes as $av)<p>{{ $av->autor->name }} · {{ $av->nota }} ★<br>{{ $av->texto }}</p>@endforeach
            @unless($n->avaliacoes->contains('user_id',$eu->id))
            <form method="post" action="{{ $destino }}/avaliar" class="campos">@csrf
                <label>Nota para {{ $outro->name }}<select name="nota">@foreach([5,4,3,2,1] as $nota)<option value="{{ $nota }}">{{ $nota }} ★</option>@endforeach</select></label>
                <label>Sua avaliação pública<textarea name="texto" required maxlength="800"></textarea></label><button class="btn">Publicar avaliação</button>
            </form>
            @endunless
        @elseif(!$fechado)<p>Aguardando {{ $outro->name }}.</p>
        @endif
        <small>Simulação de contratação, sem transferência de dinheiro.</small>
        @include('mercado.chamado')
    </aside>
</div>
@endsection

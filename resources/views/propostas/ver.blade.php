@extends('base')
@section('titulo',$p->titulo)
@section('conteudo')
<div class="leitura">
<header>
<a class="link" href="{{ route('propostas.lista') }}"><x-icon name="back" size="16"/>Propostas</a>
<div class="botoes">
<button class="btn claro imprimir"><x-icon name="print" size="16"/>Imprimir / PDF</button>
@if($p->estado==='rascunho')
<a class="btn claro" href="{{ route('propostas.editar',$p->id) }}">Editar</a>
<form method="post" action="{{ route('propostas.publicar',$p->id) }}">@csrf
<button class="btn"><x-icon name="link" size="16"/>Gerar link</button></form>
@endif
</div>
</header>
@if($p->token)
<div class="card compartilhar">
@if($p->situacao()!=='expirada')
<div class="entre"><b>Link do cliente</b><a target="_blank" rel="noreferrer" class="link" href="{{ route('publica',$p->token) }}">Abrir proposta ↗</a></div>
<div class="busca"><input aria-label="Link da proposta" id="url" readonly value="{{ route('publica',$p->token) }}"><button type="button" class="btn claro" id="copiar"><x-icon name="copy" size="16"/>Copiar</button></div>
@endif
@if($p->estado==='aguardando')
<div class="entre"><p>{{ $p->situacao()==='expirada'?'Cancele o link para alterar a validade.':'Qualquer pessoa com o link pode responder uma vez.' }}</p>
<form method="post" action="{{ route('propostas.revogar',$p->id) }}">@csrf
<button class="link">Cancelar link</button></form></div>
@endif
</div>
@endif
@include('propostas.documento')
</div>
@endsection

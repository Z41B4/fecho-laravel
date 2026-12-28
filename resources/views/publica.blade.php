@extends('base')
@section('modo','externo')
@section('titulo',$p->titulo)
@section('conteudo')
<header><div class="marca"><img src="/fecho.svg" alt="">Fecho</div><button class="btn claro imprimir"><x-icon name="print" size="16"/>Imprimir / PDF</button></header>
@include('propostas.documento')
@if($p->situacao()==='aguardando')
<form class="card campos decidir" method="post" action="{{ route('responder',$p->token) }}">@csrf
<h2>Sua resposta</h2>
<p>Confira os valores antes de confirmar. Só é possível responder uma vez.</p>
<label>Comentário opcional<textarea rows="2" maxlength="500" name="comentario">{{ old('comentario') }}</textarea></label>
<div class="botoes"><button class="btn" name="estado" value="aprovada"><x-icon name="check" size="17"/>Aprovar proposta</button>
<button class="btn claro" name="estado" value="recusada">Recusar proposta</button></div>
</form>
@endif
@endsection

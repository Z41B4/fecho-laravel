@extends('base')
@section('titulo','Publicar')
@section('conteudo')
@php($empresa=$eu->empresa())
<header><h1>{{ $empresa?'Nova oportunidade':'Novo serviço' }}<span>.</span></h1></header>
<form method="post" class="campos folha editor">@csrf
<label>{{ $empresa?'O que você precisa?':'Qual serviço você oferece?' }}<input required name="titulo" minlength="4" maxlength="100" value="{{ old('titulo') }}" placeholder="{{ $empresa?'Loja virtual para uma cafeteria':'Desenvolvimento de loja virtual' }}"></label>
<label>Categoria<select name="categoria_id" required><option value="">Escolha uma área</option>@foreach($categorias as $c)<option value="{{ $c->id }}" @selected(old('categoria_id')==$c->id)>{{ $c->nome }}</option>@endforeach</select></label>
<label>Descrição<textarea name="descricao" rows="6" required minlength="10" maxlength="4000" placeholder="Detalhe o escopo, as entregas e quantas revisões estão incluídas.">{{ old('descricao') }}</textarea></label>
<div class="dupla">
<label>{{ $empresa?'Orçamento máximo':'Preço' }} (R$)<input name="valor" inputmode="decimal" required placeholder="2500,00" maxlength="10" value="{{ old('valor') }}"></label>
<label>Prazo em dias<input type="number" name="dias" required min="1" max="365" value="{{ old('dias',10) }}"></label>
</div>
<p>O anúncio é público. Confira os dados antes de publicar. Para mudar o escopo, encerre o anúncio e crie outro.</p>
<div class="botoes"><button class="btn">{{ $empresa?'Publicar oportunidade':'Publicar serviço' }} <x-icon name="arrow"/></button><a href="/" class="btn claro">Cancelar</a></div>
</form>
@endsection

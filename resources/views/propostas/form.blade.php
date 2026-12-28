@extends('base')
@section('titulo',$p->exists?'Editar proposta':'Nova proposta')
@section('conteudo')
<header><h1>@yield('titulo')<span>.</span></h1>
<a class="link" href="{{ route('propostas.lista') }}"><x-icon name="back" size="16"/>Propostas</a></header>
@if($clientes->isEmpty())
<section class="card vazia"><h2>Para quem é a proposta?</h2><p>Primeiro, adicione um cliente à sua conta.</p>
<a class="btn" href="{{ route('clientes') }}">Cadastrar cliente</a></section>
@else
@php
    $moeda = fn ($valor) => number_format($valor/100,2,',','');
    $linhas = old('itens', $p->exists ? array_map(fn($i) => array_replace($i,['preco'=>$moeda($i['preco'])]), $p->itens)
        : [['descricao'=>'','quantidade'=>1,'preco'=>'']]);
@endphp
<form method="post" action="{{ $p->exists ? route('propostas.atualizar',$p->id) : route('propostas.salvar') }}" id="orcamento">
@csrf
@if($p->exists) @method('PUT') @endif
<section class="card campos">
<h2><span class="numero">01</span>Dados da proposta</h2>
<label>Título do projeto<input required minlength="2" maxlength="90" placeholder="Ex. Identidade visual" name="titulo" value="{{ old('titulo',$p->titulo) }}"></label>
<div class="dupla">
<label>Cliente<select name="cliente_id" required>
<option value="">Escolha um cliente</option>
@foreach($clientes as $c)
<option value="{{ $c->id }}" @selected((int)old('cliente_id',$p->cliente_id ?? request('cliente'))===$c->id)>{{ $c->nome }}</option>
@endforeach
</select></label>
<label>Válida até<input type="date" name="validade" required min="{{ today()->toDateString() }}" value="{{ old('validade',($p->validade ?? today()->addDays(15))->toDateString()) }}"></label>
</div>
</section>
<section class="card campos">
<h2><span aria-hidden="true" class="numero">02</span>Serviços</h2>
<div id="linhas">
@foreach(array_values($linhas) as $i=>$item)
<div class="item">
<label>Descrição<input data-campo="descricao" name="itens[{{ $i }}][descricao]" required maxlength="100" placeholder="Nome do serviço" value="{{ $item['descricao'] ?? '' }}"></label>
<label>Qtd.<input type="number" min="1" max="999" data-campo="quantidade" name="itens[{{ $i }}][quantidade]" required value="{{ $item['quantidade'] ?? 1 }}"></label>
<label>Preço unitário (R$)<input data-campo="preco" name="itens[{{ $i }}][preco]" required inputmode="decimal" maxlength="10" pattern="[0-9]{1,7}([,.][0-9]{1,2})?" placeholder="0,00" value="{{ $item['preco'] ?? '' }}"></label>
<button type="button" aria-label="Remover serviço" class="remover"><x-icon name="close" size="17"/></button>
</div>
@endforeach
</div>
<button class="link" id="adicionar" type="button"><x-icon name="plus" size="16"/>Adicionar serviço</button>
</section><section class="card campos"><h2><span class="numero">03</span>Condições</h2><div class="dupla final">
<label>Condições e observações<textarea rows="5" name="observacoes" maxlength="1500" placeholder="Prazo de execução, pagamento e revisões">{{ old('observacoes',$p->observacoes) }}</textarea></label>
<div class="soma">
<label>Desconto (R$)<input id="desconto" name="desconto" maxlength="10" inputmode="decimal" pattern="[0-9]{1,7}([,.][0-9]{1,2})?" placeholder="0,00" value="{{ old('desconto',$p->exists?$moeda($p->desconto):'') }}"></label>
<div class="entre"><b>Total</b><output id="total"></output></div>
</div>
</div>
</section>
<div class="acoes"><button class="btn">Salvar rascunho <x-icon name="arrow" size="17"/></button></div>
</form>
@endif
@endsection

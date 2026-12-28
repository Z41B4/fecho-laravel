@extends('base')
@section('titulo','Clientes')
@section('conteudo')
<header><div><h1>Clientes</h1><p>Seus contatos em um só lugar.</p></div></header>
<div class="colunas">
<form class="card campos" action="{{ route('clientes.salvar') }}" method="post">@csrf
<h2>Novo cliente</h2>
<label>Nome ou empresa<input required minlength="2" maxlength="90" name="nome" value="{{ old('nome') }}"></label>
<label>E-mail<input required type="email" name="email" maxlength="150" value="{{ old('email') }}"></label>
<button class="btn" name="nova" value="1">Salvar e criar proposta</button>
<button class="btn claro">Só cadastrar</button>
</form>
<section class="card tabela">
<div class="entre"><h2>Meus clientes</h2><span>{{ $lista->total() }} no total</span></div>
@forelse($lista as $cliente)
<div class="cliente">
<span class="avatar">{{ mb_strtoupper(mb_substr($cliente->nome,0,1)) }}</span>
<div><b>{{ $cliente->nome }}</b><small>{{ $cliente->email }}</small></div>
<a class="link" href="{{ route('propostas.nova',['cliente'=>$cliente->id]) }}" aria-label="Criar proposta para {{ $cliente->nome }}"><x-icon name="plus" size="16"/>Proposta</a>
</div>
@empty
<div class="vazia">Use o formulário para cadastrar seu primeiro cliente.</div>
@endforelse
@include('paginacao')
</section>
</div>
@endsection

@extends('base')
@section('titulo','Propostas')
@section('conteudo')
<header><div><h1>Propostas</h1><p>Consulte os valores e as respostas dos clientes.</p></div>
<a class="btn" href="{{ route('propostas.nova') }}"><x-icon name="plus" size="18"/>Nova proposta</a></header>
<section class="card tabela">
<form class="busca" method="get">
<input type="search" name="q" maxlength="80" aria-label="Buscar proposta" value="{{ $busca }}" placeholder="Projeto, cliente ou código">
<select name="estado" aria-label="Situação"><option value="">Todas as situações</option>
@foreach(\App\Models\Proposta::ROTULOS as $key=>$nome)
<option value="{{ $key }}" @selected($key===$estado)>{{ $nome }}</option>
@endforeach
</select>
<button class="btn claro"><x-icon name="search" size="16"/>Buscar</button>
</form>
@include('propostas.linhas')
@include('paginacao')
</section>
@endsection

@extends('base')
@section('titulo','Propostas')
@section('conteudo')
<header>
    <h1>Propostas<span>.</span></h1>
    <a class="btn" href="{{ route('propostas.nova') }}"><x-icon name="plus" size="18"/>Nova proposta</a>
</header>
<section class="arquivo">
    <div class="ferramentas">
        <form class="busca" method="get">
            <input type="search" name="q" maxlength="80" aria-label="Buscar proposta" value="{{ $busca }}" placeholder="Projeto, cliente ou código">
            <select name="estado" aria-label="Situação">
                <option value="">Todas as situações</option>
                @foreach(\App\Models\Proposta::ROTULOS as $key=>$nome)
                    <option value="{{ $key }}" @selected($key===$estado)>{{ $nome }}</option>
                @endforeach
            </select>
            <button class="btn claro"><x-icon name="search" size="16"/>Buscar</button>
        </form>
        @include('propostas.visualizacao')
    </div>
    @include('propostas.linhas')
    @include('paginacao')
</section>
@endsection

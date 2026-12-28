@extends('base')
@section('titulo','Visão geral')
@section('conteudo')
<section class="saudacao">
    <div>
        <time class="micro" datetime="{{ today()->toDateString() }}"><x-icon name="calendar" size="15"/>{{ today()->locale('pt_BR')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}</time>
        <h1>Olá, <i>{{ auth()->user()->name }}</i><span>.</span></h1>
        <a class="btn" href="{{ route('propostas.nova') }}"><x-icon name="plus" size="18"/>Nova proposta</a>
    </div>
    <img class="mascote" src="/mascote.svg" alt="" width="500" height="270">
</section>
@if($vazio)
    <form class="boas" action="{{ route('exemplos') }}" method="post">@csrf
        <div><h2>Seu primeiro projeto</h2><p>Adicione um cliente ou explore o Fecho com propostas fictícias.</p></div>
        <div class="botoes"><button class="btn claro">Carregar exemplos</button><a class="btn" href="{{ route('clientes') }}">Cadastrar cliente</a></div>
    </form>
@else
    @php
        $quantidade = array_sum($totais);
        $inicio = 0;
    @endphp
    <section class="resumo" aria-label="Resumo das propostas">
        <a class="metrica hero" href="{{ route('propostas.lista',['estado'=>'aprovada']) }}">
            <span><x-icon name="check" size="16"/> Valor aprovado</span>
            <strong>{{ \App\Services\Orcamento::reais($valor) }}</strong>
        </a>
        <a class="metrica pendente" href="{{ route('propostas.lista',['estado'=>'aguardando']) }}">
            <span><x-icon name="clock" size="16"/> Em aberto</span>
            <strong>{{ \App\Services\Orcamento::reais($pendente) }}</strong>
        </a>
        <div class="panorama">
            <a href="{{ route('propostas.lista') }}" class="anel" aria-label="{{ $quantidade }} propostas no total">
                <svg viewBox="0 0 100 100" aria-hidden="true">
                    <circle cx="50" cy="50" r="44" stroke="#e1ded7"/>
                    @foreach($totais as $estado=>$qtd)
                        @if($qtd)
                            @php($tamanho = $qtd*100/$quantidade)
                            <circle class="{{ $estado }}" cx="50" cy="50" r="44" pathLength="100"
                                stroke-dasharray="{{ $tamanho }} 100" stroke-dashoffset="{{ -$inicio }}"/>
                            @php($inicio += $tamanho)
                        @endif
                    @endforeach
                </svg>
                <b>{{ $quantidade }}</b>
            </a>
            <div class="legenda">
                @foreach(\App\Models\Proposta::ROTULOS as $key=>$nome)
                    <a class="{{ $key }}" href="{{ route('propostas.lista',['estado'=>$key]) }}">{{ $nome }} <b>{{ $totais[$key] }}</b></a>
                @endforeach
            </div>
        </div>
    </section>
    <section class="arquivo">
        <div class="entre secao"><h2>Propostas recentes</h2>
            <div class="botoes">
                @include('propostas.visualizacao')
                <a class="link" href="{{ route('propostas.lista') }}">Ver todas <x-icon name="arrow" size="16"/></a>
            </div>
        </div>
        @include('propostas.linhas')
    </section>
@endif
@endsection

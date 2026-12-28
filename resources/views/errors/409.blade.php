@extends('base')
@section('titulo','Atualize a página')
@section('modo','conflito')
@section('conteudo')
<header><a class="marca" href="/"><img src="/fecho.svg" alt="">Fecho</a></header>
<article class="folha campos editor">
    <h1>Algo mudou<span>.</span></h1>
    <p>Essa ação já foi realizada ou não está mais disponível. Confira a versão mais recente antes de continuar.</p>
    <div class="botoes">
    @if(request()->route('negocio') instanceof \App\Models\Negocio)
        <a class="btn" href="/mesa/{{ request()->route('negocio')->id }}">Atualizar negociação</a>
    @endif
    <a class="btn claro" href="/">Voltar ao início</a>
    </div>
</article>
@endsection

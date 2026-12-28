@extends('base')
@section('titulo','Encontre serviços e oportunidades')
@section('conteudo')
<section class="vitrine">
    <div>
        <h1>Grandes projetos<br>começam com um <i>Fecho.</i></h1>
        <p>Encontre um freelancer ou o seu próximo trabalho. Combine o preço, negocie o prazo e acompanhe a entrega.</p>
        <div class="botoes">
            <a class="btn" href="/cadastro?papel=empresa">Quero contratar <x-icon name="arrow" size="18"/></a>
            <a class="btn claro" href="/cadastro?papel=freelancer">Quero trabalhar</a>
        </div>
    </div>
    <img src="/mascote.svg" alt="">
</section>
@foreach([['Serviços em destaque','servicos',$servicos],['Oportunidades recentes','oportunidades',$vagas]] as [$titulo,$path,$colecao])
<div class="entre secao"><h2>{{ $titulo }}</h2><a class="link" href="/{{ $path }}">Explorar <x-icon name="arrow" size="17"/></a></div>
@include('mercado.cards',['itens'=>$colecao,'vazio'=>$path==='servicos'?'Publique o primeiro serviço como freelancer.':'Crie uma conta de empresa e publique a primeira oportunidade.'])
@endforeach
@endsection

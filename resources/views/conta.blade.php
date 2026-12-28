@extends('base')
@section('modo','conta')
@section('titulo',$cadastro?'Criar conta':'Entrar')
@section('conteudo')
<section class="capa">
    <a href="/" class="marca"><img src="/fecho.svg" alt="">Fecho</a>
    <h2>Da proposta<br>ao <i>sim.</i></h2>
    <img src="/mascote.svg" width="500" height="270" alt="">
</section>
<form class="login" method="post" action="{{ route($cadastro?'cadastro':'login') }}">
    @csrf
    <h1>{{ $cadastro?'Criar conta':'Boas-vindas' }}<span>.</span></h1>
    <p>{{ $cadastro?'Escolha como quer usar o Fecho.':'Entre para acompanhar suas propostas.' }}</p>
    @if($cadastro)
    <div class="escolha">
    @foreach(['freelancer'=>'Sou freelancer','empresa'=>'Sou empresa'] as $papel=>$nome)
        <label><input type="radio" name="papel" value="{{ $papel }}" @checked(old('papel', request('papel','freelancer'))===$papel) required>{{ $nome }}</label>
    @endforeach
    </div>
    <label>Seu nome ou empresa<input required maxlength="60" name="name" autocomplete="name" value="{{ old('name') }}"></label>@endif
    <label>E-mail<input required type="email" name="email" autocomplete="email" value="{{ old('email') }}"></label>
    <label>Senha<input required name="password" type="password" autocomplete="{{ $cadastro?'new-password':'current-password' }}" @if($cadastro) minlength="8" placeholder="Pelo menos 8 caracteres" @endif></label>
    @if($cadastro)<label>Confirmar senha<input required name="password_confirmation" type="password" autocomplete="new-password"></label>@endif
    <button class="btn">{{ $cadastro?'Criar minha conta':'Entrar' }} <x-icon name="arrow" size="17"/></button>
    <a class="link" href="{{ route($cadastro?'login':'cadastro') }}">{{ $cadastro?'Já tenho conta':'Criar conta' }}</a>
</form>
@endsection

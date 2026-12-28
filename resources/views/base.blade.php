<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('titulo') · Fecho</title>
    <link rel="icon" href="/fecho.svg">
    <link rel="preload" href="/fonts/dm-sans.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/estilo.css">
    <script src="/fecho.js" defer></script>
</head>
<body class="@yield('modo','interno')">
@unless(View::hasSection('modo'))
    <div class="topo">
        <a class="marca" href="{{ route('inicio') }}"><img src="/fecho.svg" alt="">Fecho</a>
        <nav aria-label="Principal">
            @foreach(['inicio'=>'Visão geral','propostas.lista'=>'Propostas','clientes'=>'Clientes'] as $rota=>$nome)
                <a href="{{ route($rota) }}" @if(request()->routeIs(explode('.',$rota)[0].'*') || request()->routeIs($rota)) aria-current="page" @endif>{{ $nome }}</a>
            @endforeach
        </nav>
        <form class="perfil" action="{{ route('sair') }}" method="post">
            @csrf
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
            <b>{{ auth()->user()->name }}</b>
            <button title="Sair" aria-label="Sair"><x-icon name="exit" size="18"/></button>
        </form>
    </div>
@endunless
<main>
    @if(session('aviso'))<div class="alerta" role="status">{{ session('aviso') }}</div>@endif
    @if($errors->any())<div class="alerta erro" role="alert">{{ $errors->first() }}</div>@endif
    @yield('conteudo')
</main>
</body>
</html>

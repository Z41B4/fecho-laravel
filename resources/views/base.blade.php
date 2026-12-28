<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('titulo') · Fecho</title>
    <link rel="icon" href="/fecho.svg">
    <link rel="preload" href="/fonts/dm-sans.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/estilo.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="/mercado.css">
    <script defer src="/mercado.js"></script>
    <script src="/fecho.js" defer></script>
</head>
<body class="@yield('modo','interno')">
@unless(View::hasSection('modo'))
    @include('mercado.topo')
@endunless
<main>
    @if(session('aviso'))<div class="alerta" role="status">{{ session('aviso') }}</div>@endif
    @if($errors->any())<div class="alerta erro" role="alert">{{ $errors->first() }}</div>@endif
    @yield('conteudo')
</main>
</body>
</html>

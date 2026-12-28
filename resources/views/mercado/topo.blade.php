@php
    $legado=request()->is('orcamentos','propostas*','clientes');
    $links = match(true) {
        !$eu=>['servicos'=>'Serviços','oportunidades'=>'Oportunidades','profissionais'=>'Profissionais'],
        $eu->admin()=>['gestao'=>'Gestão','servicos'=>'Serviços','oportunidades'=>'Oportunidades'],
        $legado=>['orcamentos'=>'Visão geral','propostas'=>'Propostas','clientes'=>'Clientes',''=>'Voltar ao painel'],
        default=>[''=>'Painel',...($eu->empresa()?['servicos'=>'Serviços','profissionais'=>'Profissionais']:['oportunidades'=>'Oportunidades']),'negociacoes'=>'Negociações','contratos'=>'Contratos']
    };
@endphp
<div class="topo mercado">
    <a class="marca" href="/"><img src="/fecho.svg" alt="">Fecho</a>
    <nav aria-label="Principal">
        @foreach($links as $path=>$nome)
        <a href="/{{ $path }}" @if(request()->is($path?:'/') || ($path==='negociacoes' && request()->is('mesa/*'))) aria-current="page" @endif>{{ $nome }}</a>
        @endforeach
    </nav>
    <div class="usuario">
    @guest
        <a href="/entrar" class="link">Entrar</a><a href="/cadastro" class="btn">Criar conta <x-icon name="arrow" size="16"/></a>
    @else
        @unless($eu->admin())
            <a href="/mensagens" aria-label="Mensagens" title="Mensagens"><x-icon name="chat"/></a>
            <a href="/avisos" class="sino" aria-label="Avisos" title="Avisos"><x-icon name="bell"/>@if($eu->unreadNotifications()->exists())<i></i>@endif</a>
        @endunless
        <details class="menu"><summary aria-label="Menu da conta">@include('mercado.avatar',['pessoa'=>$eu]) <span>⌄</span></summary>
            <div><b>{{ $eu->name }}</b><small>{{ ucfirst($eu->papel) }}</small>
            @unless($eu->admin())
                <a href="/perfis/{{ $eu->id }}">Meu perfil</a>
                <a href="/perfil">Editar perfil</a>
                <a href="/meus">{{ $eu->empresa()?'Minhas oportunidades':'Meus serviços' }}</a>
                <a href="/salvos">Salvos</a>
                <a href="/#financeiro">Financeiro</a>
                @if($eu->freelancer())<a href="/orcamentos">Orçamentos por link</a>@endif
            @endunless
            <form method="post" action="/sair">@csrf<button>Sair <x-icon name="exit" size="16"/></button></form></div>
        </details>
    @endguest
    </div>
</div>

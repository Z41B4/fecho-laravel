<div class="grade">
@forelse($itens as $a)
<a href="/anuncios/{{ $a->id }}" class="cartao {{ $a->servico()?'oficina':'vaga' }}" data-cor="{{ ($a->categoria_id-1)%6 }}">
    <div class="arte">
        <span class="etiqueta">{{ $a->categoria->nome }}</span>
        @if($a->servico())<img alt="" src="/artes/{{ ($a->categoria_id-1)%6 }}.svg">@endif
        <x-icon name="diagonal"/>
    </div>
    <div class="conteudo">
        @include('mercado.identidade',['pessoa'=>$a->autor])
        <h3>{{ $a->titulo }}</h3>
        @unless($a->servico())<p>{{ Str::limit($a->descricao,110) }}</p>@endunless
        <div class="rodape">
            <strong>{{ $a->servico()?'':'Até ' }}{{ $a->preco() }}</strong>
            <span><x-icon name="clock" size="15"/> {{ $a->dias }} {{ $a->dias===1?'dia':'dias' }}</span>
        </div>
        @if($a->estado!=='aberto')<small>{{ ucfirst($a->estado) }}</small>
        @elseif(!$a->servico())<small>{{ $a->negocios_count }} em negociação</small>@endif
    </div>
</a>
@empty
    <div class="vazia">{{ $vazio??'Nenhum anúncio por aqui ainda.' }}</div>
@endforelse
</div>

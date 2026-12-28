@forelse($itens as $n)
<a href="/mesa/{{ $n->id }}" class="linha">
    @include('mercado.avatar',['pessoa'=>$n->outro($eu)])
    <div><b>{{ $n->anuncio->titulo }}</b><small>{{ $n->outro($eu)->name }} · {{ $n->preco() }}</small></div>
    <span class="situacao {{ $n->minhaVez($eu)?'vez':'' }}">{{ $n->minhaVez($eu)?'Sua vez · ':'' }}{{ $n->status() }}</span>
</a>
@empty
    <div class="vazia">Nada por aqui ainda. <a class="link" href="{{ $eu->empresa()?'/servicos':'/oportunidades' }}">Explorar o mural <x-icon name="diagonal" size="14"/></a></div>
@endforelse

<div class="colecao" data-modo="pastas">
    @foreach($lista as $p)
        <a class="registro" href="{{ route('propostas.ver',$p->id) }}" data-cor="{{ ($p->cliente_id-1)%6 }}">
            <span class="aba micro"><x-icon name="docs" size="14"/>{{ $p->codigo() }}</span>
            <span class="ficha">
                <span class="rotulo">{{ $p->cliente->nome }}</span>
                <b class="projeto">{{ $p->titulo }}</b>
                <span class="valor">{{ \App\Services\Orcamento::reais($p->total) }}</span>
                <span class="prazo"><x-icon name="calendar" size="14"/>{{ $p->validade->format('d/m/Y') }}</span>
                <em class="tag {{ $p->situacao() }}">{{ \App\Models\Proposta::ROTULOS[$p->situacao()] }}</em>
                <x-icon name="diagonal" size="18"/>
            </span>
        </a>
    @endforeach
</div>
@if($lista->isEmpty())<div class="vazia">Nenhuma proposta encontrada.</div>@endif
